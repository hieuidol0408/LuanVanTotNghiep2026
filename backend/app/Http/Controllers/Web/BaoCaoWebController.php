<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BaoCao;
use App\Models\DonVi;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Models\TaiLieu;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Controller Quản lý Báo cáo & Theo dõi Tiến độ Nhiệm vụ (Routes `/task-reports/*`, `/reports`).
 *
 * Công dụng:
 * - Cho phép đơn vị thực hiện (`EXECUTING_UNIT`) nộp báo cáo tiến độ (0-100%) kèm khó khăn và file minh chứng.
 * - Thư ký/Chủ tịch/Admin kiểm tra phê duyệt (`review`): nếu duyệt báo cáo đạt 100%, hệ thống tự động hoàn tất nhiệm vụ.
 */
class BaoCaoWebController extends Controller
{
    /**
     * Danh sách báo cáo tiến độ nhiệm vụ kèm tìm kiếm mã #BC-/#NV- và phân quyền theo đơn vị (GET /task-reports).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'task-reports')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Báo cáo tiến độ.');
        }
        $user = Auth::user();
        $isExecutingUnit = $user && $user->role === 'EXECUTING_UNIT';

        $query = BaoCao::with([
            'phanCongNhiemVu.nhiemVu.nghiQuyet',
            'phanCongNhiemVu.donVi',
            'nguoiDung',
            'taiLieu',
        ]);

        // Phân quyền RBAC: Đơn vị chỉ thấy báo cáo thuộc đơn vị mình
        if ($isExecutingUnit && $user->MaDonVi) {
            $query->whereHas('phanCongNhiemVu', function ($q) use ($user) {
                $q->where('MaDonVi', $user->MaDonVi);
            });
        }

        // Tìm kiếm theo mã báo cáo (#BC-..., #1, 1), nhiệm vụ, đơn vị, người báo cáo hoặc nội dung
        if ($search = trim((string) $request->input('search'))) {
            $reportId = SearchCodeHelper::extractNumericId($search, ['bc']);
            $taskId = SearchCodeHelper::extractNumericId($search, ['nv']);

            $query->where(function ($q) use ($search, $reportId, $taskId) {
                $q->where('NoiDung', 'like', "%{$search}%")
                    ->orWhere('NoiDungTienDo', 'like', "%{$search}%")
                    ->orWhere('NoiDungKhoKhan', 'like', "%{$search}%")
                    ->orWhere('GhiChu', 'like', "%{$search}%")
                    ->orWhereHas('nguoiDung', function ($uq) use ($search) {
                        $uq->where('HoTen', 'like', "%{$search}%");
                    })
                    ->orWhereHas('phanCongNhiemVu', function ($aq) use ($search, $taskId) {
                        $aq->whereHas('donVi', function ($dq) use ($search) {
                            $dq->where('TenDonVi', 'like', "%{$search}%");
                        })->orWhereHas('nhiemVu', function ($tq) use ($search, $taskId) {
                            $tq->where('TenNhiemVu', 'like', "%{$search}%")
                                ->orWhereHas('nghiQuyet', function ($nq) use ($search) {
                                    $nq->where('SoNghiQuyet', 'like', "%{$search}%");
                                });

                            if ($taskId !== null) {
                                $tq->orWhere('MaNhiemVu', $taskId);
                            }
                        });
                    });

                if ($reportId !== null) {
                    $q->orWhere('MaBaoCao', $reportId);
                }
            });
        }

        // Lọc theo trạng thái kiểm tra/phê duyệt
        if ($request->filled('status')) {
            $query->where('TrangThaiXacNhan', $request->status);
        }

        // Lọc theo nhiệm vụ
        if ($request->filled('task_id')) {
            $query->whereHas('phanCongNhiemVu', function ($q) use ($request) {
                $q->where('MaNhiemVu', $request->task_id);
            });
        }

        // Lọc theo đơn vị thực hiện
        if ($request->filled('department_id')) {
            $query->whereHas('phanCongNhiemVu', function ($q) use ($request) {
                $q->where('MaDonVi', $request->department_id);
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $reports = $query->orderBy('MaBaoCao', 'asc')->paginate($perPage)->withQueryString();
        $departments = DonVi::orderBy('TenDonVi')->get(['MaDonVi', 'TenDonVi']);
        $assignmentsQuery = PhanCongNhiemVu::with(['nhiemVu.nghiQuyet', 'donVi'])
            ->whereHas('nhiemVu', function ($q) {
                $q->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES);
            });
        if ($isExecutingUnit && $user->MaDonVi) {
            $assignmentsQuery->where('MaDonVi', $user->MaDonVi);
        }
        $assignments = $assignmentsQuery->get();

        return view('pages.baocao.danhsach', compact('reports', 'departments', 'assignments'));
    }

    /**
     * Form nộp báo cáo tiến độ
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check() && RolePermissions::currentRole() !== 'EXECUTING_UNIT') {
            return redirect()->route('task-reports.index')
                ->with('error', 'Chỉ Đơn vị thực hiện (Đơn vị chủ trì) mới có quyền nộp báo cáo tiến độ. Chủ tịch và Thư ký HĐT chỉ kiểm tra, phê duyệt.');
        }
        $user = Auth::user();
        $isExecutingUnit = $user && $user->role === 'EXECUTING_UNIT';

        $assignmentsQuery = PhanCongNhiemVu::with(['nhiemVu.nghiQuyet', 'donVi'])
            ->whereHas('nhiemVu', function ($q) {
                $q->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES);
            });

        // Nếu là Đơn vị thực hiện, chỉ cho phép chọn nhiệm vụ đơn vị mình được giao
        if ($isExecutingUnit && $user->MaDonVi) {
            $assignmentsQuery->where('MaDonVi', $user->MaDonVi);
        }

        $assignments = $assignmentsQuery->get();

        if ($assignments->isEmpty()) {
            return redirect()->route('tasks.index')->with('warning', 'Hiện tại không có nhiệm vụ đang thực hiện nào cần nộp báo cáo.');
        }

        $selectedTaskId = $request->query('task_id');
        $selectedAssignmentId = null;
        if ($selectedTaskId) {
            $match = $assignments->firstWhere('MaNhiemVu', $selectedTaskId);
            if ($match) {
                $selectedAssignmentId = $match->MaPhanCong;
            }
        }

        return view('pages.baocao.taomoi', compact('assignments', 'selectedAssignmentId'));
    }

    /**
     * Lưu báo cáo tiến độ (BR-10: Tiến độ 0-100%, ghi nhận khó khăn, file đính kèm)
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        // [Phân quyền cốt lõi - Phản biện] Chỉ Đơn vị thực hiện (EXECUTING_UNIT) mới được nộp báo cáo cập nhật tiến độ;
        // Chủ tịch, Thư ký, VP Hiệu trưởng hay Admin tuyệt đối không tự nộp thay báo cáo của đơn vị.
        if (! $user || RolePermissions::currentRole() !== 'EXECUTING_UNIT') {
            return redirect()->route('task-reports.index')
                ->with('error', 'Chỉ Đơn vị thực hiện (Đơn vị chủ trì) mới có quyền nộp báo cáo tiến độ. Chủ tịch và Thư ký HĐT chỉ kiểm tra, phê duyệt.');
        }

        // Chuẩn hóa tên trường giữa các phiên bản biểu mẫu (modal & form)
        if (!$request->has('NoiDung') && $request->has('NoiDungBaoCao')) {
            $request->merge(['NoiDung' => $request->input('NoiDungBaoCao')]);
        }
        if (!$request->has('NoiDungKhoKhan') && $request->has('KhoKhanVuongMac')) {
            $request->merge(['NoiDungKhoKhan' => $request->input('KhoKhanVuongMac')]);
        }
        if (!$request->hasFile('file_minh_chung') && $request->hasFile('file')) {
            $request->files->set('file_minh_chung', $request->file('file'));
        }

        $request->validate([
            'MaPhanCong' => 'required|exists:phan_cong_nhiem_vu,MaPhanCong',
            'TienDo' => 'required|integer|min:0|max:100',
            'NoiDung' => 'required|string',
            'NoiDungKhoKhan' => 'nullable|string',
            'file_minh_chung' => 'nullable|file|max:20480|extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,png,jpg,jpeg',
        ], [
            'MaPhanCong.required' => 'Vui lòng chọn nhiệm vụ cần báo cáo.',
            'TienDo.required' => 'Vui lòng nhập tỷ lệ tiến độ thực hiện.',
            'TienDo.min' => 'Tiến độ không thể nhỏ hơn 0%.',
            'TienDo.max' => 'Tiến độ tối đa là 100%.',
            'NoiDung.required' => 'Vui lòng nhập nội dung chi tiết tiến độ công việc.',
            'file_minh_chung.max' => 'Dung lượng tệp đính kèm không vượt quá 20MB.',
            'file_minh_chung.extensions' => 'Chỉ chấp nhận tệp minh chứng định dạng PDF, Word, Excel, PowerPoint, ảnh hoặc nén (.zip, .rar).',
        ]);

        $assignment = PhanCongNhiemVu::with('nhiemVu')->findOrFail($request->MaPhanCong);

        // [Chống nộp chéo đơn vị] Tài khoản của đơn vị nào chỉ được nộp báo cáo cho phân công thuộc đơn vị đó
        if ($user && $user->role === 'EXECUTING_UNIT' && $user->MaDonVi) {
            if ($assignment->MaDonVi != $user->MaDonVi) {
                return back()->withInput()->with('error', 'Bạn không có quyền nộp báo cáo cho đơn vị khác.');
            }
        }

        // [Đúng vai trò Chủ trì] Nếu nhiệm vụ đã có Đơn vị CHỦ TRÌ thì chỉ đơn vị Chủ trì mới được cập nhật tiến độ chính thức
        if (! in_array(mb_strtoupper(trim((string) $assignment->VaiTroThucHien), 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true)) {
            $hasLead = PhanCongNhiemVu::where('MaNhiemVu', $assignment->MaNhiemVu)
                ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
                ->exists();
            if ($hasLead) {
                return back()->withInput()->with('error', 'Chỉ Đơn vị chủ trì thực hiện nhiệm vụ mới được phép cập nhật báo cáo tiến độ.');
            }
        }

        DB::beginTransaction();
        try {
            $report = BaoCao::create([
                'MaPhanCong' => $assignment->MaPhanCong,
                'MaNguoiDung' => $user ? $user->MaNguoiDung : null,
                'NgayBaoCao' => now()->toDateString(),
                'TienDo' => $request->TienDo,
                'NoiDung' => $request->NoiDung,
                'NoiDungTienDo' => $request->NoiDung,
                'NoiDungKhoKhan' => $request->NoiDungKhoKhan,
                'TrangThaiXacNhan' => 'Chờ kiểm tra',
            ]);

            // Xử lý tệp minh chứng đính kèm nếu có
            if ($request->hasFile('file_minh_chung')) {
                $file = $request->file('file_minh_chung');
                $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $file->getClientOriginalName());
                $filename = time() . '_' . $safeName;
                $path = $file->storeAs('reports', $filename, 'public');

                $taiLieu = TaiLieu::create([
                    'TenTaiLieu' => $file->getClientOriginalName(),
                    'LoaiTaiLieu' => 'Minh chứng báo cáo',
                    'DuongDan' => '/storage/' . $path,
                    'DinhDang' => $file->getClientOriginalExtension(),
                    'DungLuong' => $file->getSize(),
                    'NgayTaiLen' => now(),
                    'MaNguoiDung' => $user ? $user->MaNguoiDung : null,
                ]);

                DB::table('tai_lieu_bao_cao')->insert([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaBaoCao' => $report->MaBaoCao,
                ]);
            }

            // Chuyển trạng thái phân công & nhiệm vụ sang Đang thực hiện
            if (in_array($assignment->TrangThaiThucHien, ['Chưa thực hiện', 'ASSIGNED'], true)) {
                $assignment->update(['TrangThaiThucHien' => 'Đang thực hiện']);
            }

            if ($assignment->nhiemVu && ! $assignment->nhiemVu->isCompleted()) {
                $assignment->nhiemVu->update(['TrangThai' => 'IN_PROGRESS']);
            }

            DB::commit();

            return redirect()->route('tasks.show', $assignment->MaNhiemVu)
                ->with('success', 'Nộp báo cáo tiến độ thành công! Vui lòng chờ Thư ký hoặc Chủ tịch Hội đồng phê duyệt.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Lỗi khi lưu báo cáo: ' . $e->getMessage());
        }
    }

    /**
     * Xem chi tiết một báo cáo tiến độ
     */
    public function show(int $id): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'task-reports')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Báo cáo tiến độ.');
        }
        $report = BaoCao::with([
            'phanCongNhiemVu.nhiemVu.nghiQuyet',
            'phanCongNhiemVu.donVi',
            'nguoiDung',
            'taiLieu',
        ])->findOrFail($id);

        $user = Auth::user();
        if ($user && $user->role === 'EXECUTING_UNIT' && $user->MaDonVi) {
            if ($report->phanCongNhiemVu->MaDonVi != $user->MaDonVi) {
                return redirect()->route('task-reports.index')->with('error', 'Bạn không có quyền truy cập báo cáo này.');
            }
        }

        return view('pages.baocao.chitiet', compact('report'));
    }

    /**
     * Thư ký / Chủ tịch kiểm tra và phê duyệt báo cáo tiến độ (POST /task-reports/{id}/review - BR-10).
     * Công dụng: Cập nhật trạng thái xác nhận (`APPROVED` / `REJECTED`).
     * Đặc biệt: Nếu báo cáo được duyệt và đạt `TienDo >= 100%`, hệ thống tự động chuyển phân công sang `'Hoàn tất'`
     * và chốt nhiệm vụ cha sang `'COMPLETED'` trong cùng DB Transaction.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        if ($user && !in_array($user->role, ['SECRETARY', 'CHAIR', 'VICE_CHAIR', 'ADMIN'])) {
            return redirect()->route('task-reports.show', $id)
                ->with('error', 'Chỉ Thư ký hoặc Chủ tịch Hội đồng mới có quyền phê duyệt báo cáo tiến độ.');
        }

        $request->validate([
            'action' => 'required|in:approve,reject',
            'GhiChu' => 'nullable|string|max:1000',
        ]);

        $report = BaoCao::with(['phanCongNhiemVu.nhiemVu'])->findOrFail($id);

        DB::beginTransaction();
        try {
            $isApproved = $request->action === 'approve';
            $report->update([
                'TrangThaiXacNhan' => $isApproved ? 'APPROVED' : 'REJECTED',
                'NgayXacNhan' => now()->toDateString(),
                'GhiChu' => $request->GhiChu,
            ]);

            // Nếu báo cáo được duyệt và tiến độ đạt 100% (BR-10)
            $assignment = $report->phanCongNhiemVu;
            $task = $assignment?->nhiemVu;

            if ($isApproved && $report->TienDo >= 100) {
                $assignment?->update(['TrangThaiThucHien' => 'Hoàn tất']);

                if ($task) {
                    $task->update([
                        'TrangThai' => 'COMPLETED',
                        'NgayXacNhanHoanThanh' => now()->toDateString(),
                    ]);
                    $task->phanCongNhiemVu()->update(['TrangThaiThucHien' => 'Hoàn tất']);
                }
            } elseif ($isApproved && $report->TienDo > 0) {
                if ($assignment && in_array($assignment->TrangThaiThucHien, ['Chưa thực hiện', 'ASSIGNED'], true)) {
                    $assignment->update(['TrangThaiThucHien' => 'Đang thực hiện']);
                }
                if ($task && ! $task->isCompleted() && in_array($task->normalizedStatusKey(), ['ASSIGNED'], true)) {
                    $task->update(['TrangThai' => 'IN_PROGRESS']);
                }
            }

            DB::commit();

            $statusText = $isApproved ? 'Đã phê duyệt báo cáo tiến độ' : 'Đã yêu cầu đơn vị điều chỉnh/bổ sung báo cáo';
            return redirect()->route('tasks.show', $report->phanCongNhiemVu->MaNhiemVu)
                ->with('success', $statusText . ' thành công!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Lỗi khi phê duyệt báo cáo: ' . $e->getMessage());
        }
    }

    /**
     * Ẩn báo cáo tiến độ (Soft Delete - bảo toàn dữ liệu trong CSDL)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (!in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'EXECUTING_UNIT'])) {
            return back()->with('error', 'Bạn không có thẩm quyền thực hiện thao tác này.');
        }

        $report = BaoCao::findOrFail($id);
        $report->update(['TrangThaiXacNhan' => 'Đã ẩn']);
        $report->delete();

        return redirect()->route('task-reports.index')
            ->with('success', "Đã ẩn báo cáo tiến độ #BC-{$id} khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }
}