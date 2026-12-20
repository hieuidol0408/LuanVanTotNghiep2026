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
        $isExecutingUnit = $user && RolePermissions::isTaskScopedUnitRole($user->role);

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
        $assignments = RolePermissions::getSubmittableAssignments($user);
        $canSubmitReport = RolePermissions::canShowSubmitReportButton($user);

        return view('pages.baocao.danhsach', compact('reports', 'departments', 'assignments', 'canSubmitReport'));
    }

    /**
     * Form nộp báo cáo tiến độ
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $role = RolePermissions::currentRole();
        if (! $user || ! RolePermissions::isProgressSubmitterRole($role)) {
            return redirect()->route('task-reports.index')
                ->with('error', 'Chỉ đơn vị được phân công thực hiện nhiệm vụ (Chủ trì hoặc Phối hợp) mới có quyền nộp báo cáo. Chủ tịch và Thư ký HĐT chỉ kiểm tra, phê duyệt.');
        }

        $assignments = RolePermissions::getSubmittableAssignments($user);

        if ($assignments->isEmpty()) {
            if ($role !== 'EXECUTING_UNIT') {
                return redirect()->route('task-reports.index')
                    ->with('error', 'Đơn vị của bạn chưa được phân công nhiệm vụ nào đang thực hiện để nộp báo cáo.');
            }

            return redirect()->route('tasks.index')->with('warning', 'Hiện tại không có nhiệm vụ đang thực hiện nào cần nộp báo cáo.');
        }

        $selectedTaskId = (int) $request->query('task_id');
        $selectedAssignmentId = $request->query('assignment_id') ? (int) $request->query('assignment_id') : null;
        if (! $selectedAssignmentId && $selectedTaskId) {
            $match = $assignments->firstWhere('MaNhiemVu', $selectedTaskId);
            if ($match) {
                $selectedAssignmentId = $match->MaPhanCong;
            } elseif ($role !== 'EXECUTING_UNIT') {
                return redirect()->route('task-reports.index')
                    ->with('error', 'Đơn vị của bạn chưa được phân công thực hiện nhiệm vụ này.');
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
        // [Phân quyền động theo Đơn vị chủ trì] Cho phép tài khoản đơn vị (EXECUTING_UNIT / RECTOR_OFFICE / UNIT_REP)
        // nộp báo cáo khi đúng đơn vị mình đang được phân công CHỦ TRÌ; chặn tuyệt đối Chủ tịch, Thư ký, Thành viên HĐT, Admin.
        if (! $user || ! RolePermissions::isProgressSubmitterRole(RolePermissions::currentRole())) {
            return redirect()->route('task-reports.index')
                ->with('error', 'Chỉ Đơn vị chủ trì thực hiện nhiệm vụ mới có quyền nộp báo cáo tiến độ. Chủ tịch và Thư ký HĐT chỉ kiểm tra, phê duyệt.');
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

        $assignmentId = $request->input('MaPhanCong');
        $assignment = $assignmentId
            ? PhanCongNhiemVu::with('nhiemVu')->find($assignmentId)
            : null;
        $isLeadAssignment = RolePermissions::isLeadAssignment($assignment);
        $hasLead = $assignment
            ? PhanCongNhiemVu::where('MaNhiemVu', $assignment->MaNhiemVu)
                ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Chủ trì', 'chủ trì', 'Đơn vị chủ trì', 'ĐƠN VỊ CHỦ TRÌ'])
                ->exists()
            : false;
        $isSupportReport = $assignment !== null && ! $isLeadAssignment && $hasLead;

        $rules = [
            'MaPhanCong' => 'required|exists:phan_cong_nhiem_vu,MaPhanCong',
            'NoiDung' => 'required|string',
            'NoiDungKhoKhan' => 'nullable|string',
            'file_minh_chung' => 'nullable|file|max:20480|extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar',
        ];
        if (! $isSupportReport) {
            $rules['TienDo'] = 'required|integer|min:0|max:100';
        } else {
            $rules['TienDo'] = 'nullable|integer|min:0|max:100';
        }

        $request->validate($rules, [
            'MaPhanCong.required' => 'Vui lòng chọn nhiệm vụ cần báo cáo.',
            'TienDo.required' => 'Vui lòng nhập tỷ lệ tiến độ thực hiện.',
            'TienDo.min' => 'Tiến độ không thể nhỏ hơn 0%.',
            'TienDo.max' => 'Tiến độ tối đa là 100%.',
            'NoiDung.required' => 'Vui lòng nhập nội dung chi tiết tiến độ công việc.',
            'file_minh_chung.max' => 'Dung lượng tệp đính kèm không vượt quá 20MB.',
            'file_minh_chung.extensions' => 'Chỉ chấp nhận tệp minh chứng định dạng PDF, Word, Excel, PowerPoint hoặc nén (.zip, .rar); không chấp nhận tệp hình ảnh.',
        ]);

        $assignment = $assignment ?: PhanCongNhiemVu::with('nhiemVu')->findOrFail($request->MaPhanCong);

        // [Chống nộp chéo đơn vị] Tài khoản của đơn vị nào chỉ được nộp báo cáo cho phân công thuộc đơn vị đó
        if (! $user->MaDonVi || (int) $assignment->MaDonVi !== (int) $user->MaDonVi) {
            return back()->withInput()->with('error', 'Bạn không có quyền nộp báo cáo cho đơn vị khác.');
        }

        // [Vai trò Chủ trì vs Phối hợp]
        // - Đơn vị Chủ trì: nộp báo cáo tiến độ % chính thức + minh chứng của nhiệm vụ.
        // - Đơn vị Phối hợp: chỉ nộp báo cáo/minh chứng hỗ trợ; backend luôn ép TienDo = 0 (không cho chỉnh thanh tiến độ).
        $tienDoValue = $isSupportReport ? 0 : (int) $request->TienDo;

        DB::beginTransaction();
        try {
            $report = BaoCao::create([
                'MaPhanCong' => $assignment->MaPhanCong,
                'MaNguoiDung' => $user ? $user->MaNguoiDung : null,
                'NgayBaoCao' => now()->toDateString(),
                'TienDo' => $tienDoValue,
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

            // Chuyển trạng thái phân công sang Đang thực hiện; chỉ báo cáo Chủ trì mới tự chuyển trạng thái nhiệm vụ cha
            if (in_array($assignment->TrangThaiThucHien, ['Chưa thực hiện', 'ASSIGNED'], true)) {
                $assignment->update(['TrangThaiThucHien' => 'Đang thực hiện']);
            }

            if (! $isSupportReport && $assignment->nhiemVu && ! $assignment->nhiemVu->isCompleted()) {
                $assignment->nhiemVu->update(['TrangThai' => 'IN_PROGRESS']);
            }

            DB::commit();

            $successMessage = $isSupportReport
                ? 'Đã gửi báo cáo/minh chứng hỗ trợ của đơn vị Phối hợp thành công! Báo cáo này không làm thay đổi % tiến độ chính của đơn vị Chủ trì.'
                : 'Nộp báo cáo tiến độ thành công! Vui lòng chờ Thư ký hoặc Chủ tịch Hội đồng phê duyệt.';

            return redirect()->route('tasks.show', $assignment->MaNhiemVu)
                ->with('success', $successMessage);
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
        if ($user && RolePermissions::isTaskScopedUnitRole($user->role) && $user->MaDonVi) {
            if ($report->phanCongNhiemVu->MaDonVi != $user->MaDonVi) {
                return redirect()->route('task-reports.index')->with('error', 'Bạn không có quyền truy cập báo cáo này.');
            }
        }

        $canSubmitSupplement = $report->phanCongNhiemVu
            && $report->phanCongNhiemVu->nhiemVu
            && ! $report->phanCongNhiemVu->nhiemVu->isCompleted()
            && RolePermissions::canUserSubmitAssignment($user, $report->phanCongNhiemVu);

        return view('pages.baocao.chitiet', compact('report', 'canSubmitSupplement'));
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

            // Chỉ báo cáo của Đơn vị CHỦ TRÌ mới quyết định % tiến độ chính và tự chốt hoàn thành nhiệm vụ (BR-10)
            $assignment = $report->phanCongNhiemVu;
            $task = $assignment?->nhiemVu;
            $isLeadReport = RolePermissions::isLeadAssignment($assignment);
            $hasLead = $task
                ? PhanCongNhiemVu::where('MaNhiemVu', $task->MaNhiemVu)
                    ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Chủ trì', 'chủ trì', 'Đơn vị chủ trì', 'ĐƠN VỊ CHỦ TRÌ'])
                    ->exists()
                : false;
            $isSupportReport = ! $isLeadReport && $hasLead;

            if ($isSupportReport) {
                if ($isApproved) {
                    $assignment?->update(['TrangThaiThucHien' => 'Hoàn tất']);
                }
            } elseif ($isApproved && $report->TienDo >= 100) {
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

            $statusText = $isApproved
                ? ($isSupportReport
                    ? 'Đã phê duyệt báo cáo hỗ trợ của đơn vị Phối hợp (không thay đổi % tiến độ chính của nhiệm vụ)'
                    : 'Đã phê duyệt báo cáo tiến độ')
                : 'Đã yêu cầu đơn vị điều chỉnh/bổ sung báo cáo';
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
        if (!in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'EXECUTING_UNIT', 'UNIT_REP'])) {
            return back()->with('error', 'Bạn không có thẩm quyền thực hiện thao tác này.');
        }

        $report = BaoCao::findOrFail($id);
        $report->update(['TrangThaiXacNhan' => 'Đã ẩn']);
        $report->delete();

        return redirect()->route('task-reports.index')
            ->with('success', "Đã ẩn báo cáo tiến độ #BC-{$id} khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }
}