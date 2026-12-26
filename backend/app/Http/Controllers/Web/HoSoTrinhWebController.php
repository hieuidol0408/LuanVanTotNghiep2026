<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\HoSoTrinh;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Quản lý Hồ sơ trình (Routes `/submissions/*`).
 *
 * Công dụng:
 * - Tiếp nhận tờ trình/đề án từ các Khoa/Phòng (`UNIT_REP`) và thẩm tra bởi Thư ký/Chủ tịch/Admin.
 * - Áp dụng phân quyền cấp dòng: `UNIT_REP` chỉ được xem, sửa, ẩn hồ sơ thuộc `MaDonVi` của chính mình.
 */
class HoSoTrinhWebController extends Controller
{
    /**
     * Danh sách hồ sơ trình (GET /submissions).
     * Hỗ trợ phân quyền theo đơn vị, tìm kiếm theo từ khóa/mã hiển thị (#HS-MMYYNN), lọc trạng thái/đơn vị/lĩnh vực.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'submissions')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Hồ sơ trình.');
        }
        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $userDeptId = $user?->department_id ?? session('department_id');

        $query = HoSoTrinh::with(['donVi', 'nguoiDung', 'taiLieu', 'chuongTrinhHop', 'nghiQuyet']);

        // [RBAC] Đơn vị trình / thi hành / VP Hiệu trưởng chỉ quản lý hồ sơ thuộc đơn vị mình
        if (RolePermissions::isUnitScopedDossierRole($role) && $userDeptId) {
            $query->where('MaDonVi', $userDeptId);
        }

        // 1. Tìm kiếm từ khóa & mã hồ sơ (#HS-..., #1, 1)
        if ($search = trim((string) $request->input('search'))) {
            $matchedDossierIds = SearchCodeHelper::findMatchingDossierIds($search);

            $query->where(function ($q) use ($search, $matchedDossierIds) {
                $q->where('TieuDe', 'like', "%{$search}%")
                    ->orWhere('NoiDungTomTat', 'like', "%{$search}%")
                    ->orWhere('LinhVuc', 'like', "%{$search}%");

                if (!empty($matchedDossierIds)) {
                    $q->orWhereIn('MaHoSo', $matchedDossierIds);
                }
            });
        }

        // 2. Lọc theo trạng thái
        if ($status = $request->input('status')) {
            $query->where('TrangThai', $status);
        }

        // 3. Lọc theo đơn vị (đối với các vai trò có quyền xem toàn trường)
        if ($deptId = $request->input('department_id')) {
            if ($deptId !== 'ALL') {
                $query->where('MaDonVi', $deptId);
            }
        }

        // 4. Lọc theo lĩnh vực
        if ($field = $request->input('field')) {
            $query->where('LinhVuc', $field);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $submissions = $query->orderBy('MaHoSo', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $departments = DonVi::whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])->orderBy('TenDonVi')->get();
        $fields = HoSoTrinh::select('LinhVuc')->distinct()->pluck('LinhVuc');

        return view('pages.hosotrinh.danhsach', compact('submissions', 'departments', 'fields', 'role', 'userDeptId'));
    }

    /**
     * Biểu mẫu tạo mới hồ sơ trình
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'submissions')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Hồ sơ trình.');
        }
        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');

        $departments = DonVi::whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])->orderBy('TenDonVi')->get();
        $userDeptId = $user?->department_id ?? session('department_id');
        $nextCode = HoSoTrinh::generateNextCode();

        return view('pages.hosotrinh.taomoi', compact('departments', 'role', 'userDeptId', 'nextCode'));
    }

    /**
     * Lưu hồ sơ trình mới kèm tài liệu đính kèm (POST /submissions).
     * Các bước: Validate text + file (tối đa 20MB) -> ép `MaDonVi` nếu là UNIT_REP -> kiểm tra trùng TieuDe
     * -> thực thi DB::transaction tạo bản ghi `ho_so_trinh`, lưu file vào `documents/submissions` và gắn vào `tai_lieu_ho_so`.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');

        $validated = $request->validate([
            'TieuDe' => ['required', 'string', 'min:5', 'max:255'],
            'NoiDungTomTat' => ['required', 'string', 'min:5'],
            'LinhVuc' => ['required', 'string', 'max:255'],
            'MaDonVi' => ['required', 'integer', 'exists:don_vi,MaDonVi'],
            'GhiChu' => ['nullable', 'string', 'max:2000'],
            'file' => [
                'nullable',
                'file',
                'max:20480',
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx',
            ],
            'file_dinh_kem' => [
                'nullable',
                'file',
                'max:20480',
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx',
            ],
        ], [
            'TieuDe.required' => 'Vui lòng nhập tiêu đề hồ sơ trình.',
            'TieuDe.min' => 'Tiêu đề hồ sơ trình phải có ít nhất 5 ký tự.',
            'TieuDe.max' => 'Tiêu đề hồ sơ trình không được vượt quá 255 ký tự.',
            'NoiDungTomTat.required' => 'Vui lòng nhập nội dung tóm tắt.',
            'NoiDungTomTat.min' => 'Nội dung tóm tắt phải có ít nhất 5 ký tự.',
            'LinhVuc.required' => 'Vui lòng chọn lĩnh vực hồ sơ.',
            'MaDonVi.required' => 'Vui lòng chọn đơn vị trình.',
            'MaDonVi.exists' => 'Đơn vị trình không hợp lệ.',
            'GhiChu.max' => 'Ghi chú không được vượt quá 2000 ký tự.',
            'file.max' => 'Dung lượng tập tin đính kèm không được vượt quá 20MB.',
            'file.extensions' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.mimes' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.uploaded' => 'Tập tin tài liệu tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
            'file_dinh_kem.max' => 'Dung lượng tập tin đính kèm không được vượt quá 20MB.',
            'file_dinh_kem.extensions' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file_dinh_kem.mimes' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file_dinh_kem.uploaded' => 'Tập tin tài liệu tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
        ]);

        // Nếu thuộc nhóm đơn vị/VP Hiệu trưởng, bắt buộc lưu theo đơn vị của người dùng
        if (RolePermissions::isDossierOwnerOnlyRole($role) && $user?->MaDonVi) {
            $validated['MaDonVi'] = $user->MaDonVi;
        }

        $trimmedTitle = trim($validated['TieuDe']);
        if (DuplicateNameChecker::exists(HoSoTrinh::query(), 'TieuDe', $trimmedTitle)) {
            return DuplicateNameChecker::failWeb(
                'TieuDe',
                "Tiêu đề hồ sơ trình \"{$trimmedTitle}\" đã tồn tại trong hệ thống. Vui lòng nhập tên khác."
            );
        }

        $dossier = DB::transaction(function () use ($validated, $trimmedTitle, $request, $user) {
            $record = HoSoTrinh::create([
                'TieuDe' => $trimmedTitle,
                'NoiDungTomTat' => trim($validated['NoiDungTomTat']),
                'NgayTrinh' => now()->toDateString(),
                'LinhVuc' => $validated['LinhVuc'],
                'TrangThai' => 'Mới tạo',
                'GhiChu' => $validated['GhiChu'] ?? null,
                'MaDonVi' => $validated['MaDonVi'],
                'MaNguoiDung' => $user?->MaNguoiDung ?? 1,
            ]);

            // Xử lý tệp đính kèm an toàn nếu có (hỗ trợ cả trường file và file_dinh_kem)
            $uploadedFile = $request->file('file') ?? $request->file('file_dinh_kem');
            if ($uploadedFile) {
                $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
                $path = $uploadedFile->storeAs('documents/submissions', $fileName, 'public');

                $taiLieu = TaiLieu::create([
                    'TenTaiLieu' => $uploadedFile->getClientOriginalName(),
                    'LoaiTaiLieu' => 'Tờ trình đính kèm',
                    'DuongDan' => '/storage/' . $path,
                    'DinhDang' => strtolower($uploadedFile->getClientOriginalExtension()),
                    'DungLuong' => $uploadedFile->getSize(),
                    'NgayTaiLen' => now(),
                    'MaNguoiDung' => $user?->MaNguoiDung ?? 1,
                ]);

                DB::table('tai_lieu_ho_so')->insertOrIgnore([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaHoSo' => $record->MaHoSo,
                ]);
            }

            return $record;
        });

        return redirect()->route('submissions.show', $dossier->MaHoSo)
            ->with('success', 'Tạo hồ sơ trình ' . $dossier->ma_ho_so_hien_thi . ' thành công!');
    }

    /**
     * Chi tiết hồ sơ trình
     */
    public function show(int|string $id): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'submissions')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Hồ sơ trình.');
        }
        $dossier = HoSoTrinh::with([
            'donVi',
            'nguoiDung',
            'taiLieu',
            'chuongTrinhHop.phienHop',
            'nghiQuyet.phienHop',
        ])->findOrFail($id);

        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $userDeptId = $user?->department_id ?? session('department_id');

        // [RBAC Security] Chặn người dùng nhóm đơn vị xem hồ sơ của đơn vị khác
        if (RolePermissions::isUnitScopedDossierRole($role) && $userDeptId && $dossier->MaDonVi !== (int) $userDeptId) {
            return redirect()->route('submissions.index')
                ->with('error', 'Bạn không có quyền truy cập hồ sơ của đơn vị khác.');
        }

        $departments = DonVi::whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])->orderBy('TenDonVi')->get();

        // Danh sách các phiên họp sắp diễn ra / chưa kết thúc để thư ký có thể xếp lịch đưa vào ngay tại đây (BR-08)
        $upcomingMeetings = PhienHop::whereNotIn('TrangThai', ['Hủy', 'Đã hủy', 'CANCELLED', 'Đã ẩn'])
            ->orderByDesc('MaPhienHop')
            ->get();

        return view('pages.hosotrinh.chitiet', compact('dossier', 'role', 'departments', 'upcomingMeetings'));
    }

    /**
     * Biểu mẫu chỉnh sửa / cập nhật hồ sơ trình
     */
    public function edit(int|string $id): View|RedirectResponse
    {
        $dossier = HoSoTrinh::findOrFail($id);
        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $userDeptId = $user?->department_id ?? session('department_id');

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $userDeptId && $dossier->MaDonVi !== (int) $userDeptId) {
            return redirect()->route('submissions.index')
                ->with('error', 'Bạn không có quyền cập nhật hồ sơ của đơn vị khác.');
        }

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $dossier->isLockedForUnit()) {
            return redirect()->route('submissions.show', $dossier->MaHoSo)
                ->with('error', 'Hồ sơ đã đạt "Đủ điều kiện" hoặc "Đã xếp lịch" họp, đơn vị không được phép tự chỉnh sửa.');
        }

        return redirect()->route('submissions.show', ['id' => $id, 'edit' => 1]);
    }

    /**
     * Lưu thông tin cập nhật hồ sơ trình và đính kèm thêm tài liệu (nếu có)
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $dossier = HoSoTrinh::findOrFail($id);

        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $userDeptId = $user?->department_id ?? session('department_id');

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $userDeptId && $dossier->MaDonVi !== (int) $userDeptId) {
            return redirect()->route('submissions.index')
                ->with('error', 'Bạn không có quyền cập nhật hồ sơ của đơn vị khác.');
        }

        if (! in_array($role, array_merge(RolePermissions::DOSSIER_OWNER_ONLY_ROLES, ['SECRETARY', 'CHAIR', 'ADMIN']), true)) {
            return redirect()->route('submissions.show', $dossier->MaHoSo)
                ->with('error', 'Bạn không có quyền cập nhật hồ sơ trình.');
        }

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $dossier->isLockedForUnit()) {
            return redirect()->route('submissions.show', $dossier->MaHoSo)
                ->with('error', 'Hồ sơ đã đạt "Đủ điều kiện" hoặc "Đã xếp lịch" họp, đơn vị không được phép tự chỉnh sửa.');
        }

        $validated = $request->validate([
            'TieuDe' => ['required', 'string', 'min:5', 'max:255'],
            'NoiDungTomTat' => ['required', 'string', 'min:5'],
            'LinhVuc' => ['required', 'string', 'max:255'],
            'MaDonVi' => ['required', 'integer', 'exists:don_vi,MaDonVi'],
            'TrangThai' => ['nullable', 'string', 'max:100'],
            'GhiChu' => ['nullable', 'string', 'max:2000'],
            'file' => [
                'nullable',
                'file',
                'max:20480',
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx',
            ],
            'file_dinh_kem' => [
                'nullable',
                'file',
                'max:20480',
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx',
            ],
        ], [
            'TieuDe.required' => 'Vui lòng nhập tiêu đề hồ sơ trình.',
            'TieuDe.min' => 'Tiêu đề hồ sơ trình phải có ít nhất 5 ký tự.',
            'TieuDe.max' => 'Tiêu đề hồ sơ trình không được vượt quá 255 ký tự.',
            'NoiDungTomTat.required' => 'Vui lòng nhập nội dung tóm tắt.',
            'NoiDungTomTat.min' => 'Nội dung tóm tắt phải có ít nhất 5 ký tự.',
            'LinhVuc.required' => 'Vui lòng chọn lĩnh vực hồ sơ.',
            'MaDonVi.required' => 'Vui lòng chọn đơn vị trình.',
            'MaDonVi.exists' => 'Đơn vị trình không hợp lệ.',
            'GhiChu.max' => 'Ghi chú không được vượt quá 2000 ký tự.',
            'file.max' => 'Dung lượng tập tin đính kèm không được vượt quá 20MB.',
            'file.extensions' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.mimes' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.uploaded' => 'Tập tin tài liệu tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
            'file_dinh_kem.max' => 'Dung lượng tập tin đính kèm không được vượt quá 20MB.',
            'file_dinh_kem.extensions' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file_dinh_kem.mimes' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file_dinh_kem.uploaded' => 'Tập tin tài liệu tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
        ]);

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $user?->MaDonVi) {
            $validated['MaDonVi'] = $user->MaDonVi;
        }

        DB::transaction(function () use ($dossier, $validated, $request, $user, $role) {
            $updateData = [
                'TieuDe' => trim($validated['TieuDe']),
                'NoiDungTomTat' => trim($validated['NoiDungTomTat']),
                'LinhVuc' => $validated['LinhVuc'],
                'MaDonVi' => $validated['MaDonVi'],
                'GhiChu' => $validated['GhiChu'] ?? $dossier->GhiChu,
            ];

            if (! empty($validated['TrangThai']) && in_array($role, ['SECRETARY', 'CHAIR', 'ADMIN'])) {
                $updateData['TrangThai'] = $validated['TrangThai'];
            } elseif ($dossier->TrangThai === 'Chờ bổ sung') {
                // Chống vượt rào khâu thẩm tra: Đơn vị trình cập nhật hồ sơ 'Chờ bổ sung' chỉ chuyển sang
                // 'Chờ thẩm định lại', tuyệt đối không tự nhảy lên 'Đầy đủ' / 'Đủ điều kiện' để lọt vào Chương trình họp.
                $updateData['TrangThai'] = 'Chờ thẩm định lại';
            }

            $dossier->update($updateData);

            $uploadedFile = $request->file('file') ?? $request->file('file_dinh_kem');
            if ($uploadedFile) {
                $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
                $path = $uploadedFile->storeAs('documents/submissions', $fileName, 'public');

                $taiLieu = TaiLieu::create([
                    'TenTaiLieu' => $uploadedFile->getClientOriginalName(),
                    'LoaiTaiLieu' => 'Tài liệu bổ sung',
                    'DuongDan' => '/storage/' . $path,
                    'DinhDang' => strtolower($uploadedFile->getClientOriginalExtension()),
                    'DungLuong' => $uploadedFile->getSize(),
                    'NgayTaiLen' => now(),
                    'MaNguoiDung' => $user?->MaNguoiDung ?? 1,
                ]);

                DB::table('tai_lieu_ho_so')->insertOrIgnore([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaHoSo' => $dossier->MaHoSo,
                ]);
            }
        });

        return redirect()->route('submissions.show', $dossier->MaHoSo)
            ->with('success', 'Đã cập nhật thông tin hồ sơ trình thành công!');
    }

    /**
     * Ẩn hồ sơ trình (Soft Delete) - Không xóa cứng khỏi CSDL
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $userDeptId = $user?->department_id ?? session('department_id');

        $dossier = HoSoTrinh::findOrFail($id);

        if (RolePermissions::isDossierOwnerOnlyRole($role) && $userDeptId && $dossier->MaDonVi !== (int) $userDeptId) {
            return redirect()->route('submissions.index')
                ->with('error', 'Bạn không có quyền ẩn hồ sơ của đơn vị khác.');
        }

        if (! in_array($role, array_merge(RolePermissions::DOSSIER_OWNER_ONLY_ROLES, ['SECRETARY', 'CHAIR', 'ADMIN']), true)) {
            return redirect()->route('submissions.index')
                ->with('error', 'Bạn không có quyền thực hiện thao tác này.');
        }

        if ($dossier->chuongTrinhHop()->exists() || $dossier->nghiQuyet()->exists()) {
            return back()->with('error', 'Không thể xóa/ẩn hồ sơ trình đã được đưa vào chương trình họp hoặc đã gắn với nghị quyết.');
        }

        $code = $dossier->ma_ho_so_hien_thi;
        $dossier->update(['TrangThai' => 'Đã ẩn']);
        $dossier->delete();

        return redirect()->route('submissions.index')
            ->with('success', 'Đã ẩn hồ sơ trình ' . $code . ' khỏi danh sách hiển thị (Soft Delete).');
    }

    /**
     * Cập nhật trạng thái hồ sơ trình
     */
    public function review(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['SECRETARY', 'CHAIR', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền cập nhật trạng thái hồ sơ trình.');
        }

        $dossier = HoSoTrinh::findOrFail($id);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:ELIGIBLE,REVISE,COMPLETE'],
            'GhiChu' => ['nullable', 'string'],
        ]);

        $newStatus = match ($validated['decision']) {
            'ELIGIBLE' => 'Đủ điều kiện',
            'REVISE'   => 'Chờ bổ sung',
            'COMPLETE' => 'Đầy đủ',
        };

        if (
            in_array($validated['decision'], ['REVISE', 'COMPLETE'], true)
            && ($dossier->chuongTrinhHop()->exists() || $dossier->nghiQuyet()->exists())
        ) {
            return back()->with('error', 'Không thể chuyển ngược trạng thái hồ sơ trình đã được đưa vào chương trình họp hoặc đã gắn với nghị quyết.');
        }

        $dossier->update([
            'TrangThai' => $newStatus,
            'GhiChu' => $validated['GhiChu'] ?: $dossier->GhiChu,
        ]);

        return back()->with('success', 'Đã cập nhật trạng thái hồ sơ: ' . $newStatus);
    }
}
