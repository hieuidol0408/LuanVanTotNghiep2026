<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller Quản lý Đơn vị trực thuộc STU (Routes `/departments` — bảng DON_VI).
 * Phân quyền: Chỉ ADMIN và CHAIR truy cập và thao tác (tương đương nhóm Quản trị hệ thống).
 */
class DonViWebController extends Controller
{
    /**
     * Danh sách đơn vị kèm thống kê số nhân sự, hồ sơ trình và phân công nhiệm vụ (GET /departments).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'departments')) {
            return redirect()->route('dashboard')->with('error', 'Bạn không có quyền truy cập phân hệ Quản lý Đơn vị.');
        }

        $query = DonVi::withCount(['nguoiDung', 'hoSoTrinh', 'phanCongNhiemVu']);

        if ($search = trim((string) $request->input('search'))) {
            $deptId = SearchCodeHelper::extractNumericId($search, ['dv']);

            $query->where(function ($q) use ($search, $deptId) {
                $q->where('TenDonVi', 'like', "%{$search}%");
                if ($deptId !== null) {
                    $q->orWhere('MaDonVi', $deptId);
                }
            });
        }

        if ($status = trim((string) $request->input('status'))) {
            $query->where('TrangThai', $status);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [5, 10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $departments = $query->orderBy('MaDonVi')->paginate($perPage)->withQueryString();

        $stats = [
            'total' => DonVi::count(),
            'active' => DonVi::where('TrangThai', 'Hoạt động')->count(),
            'inactive' => DonVi::where('TrangThai', '!=', 'Hoạt động')->count(),
        ];

        return view('pages.donvi.danhsach', compact('departments', 'stats'));
    }

    /**
     * Tạo mới Đơn vị (POST /departments — bảng DON_VI: MaDonVi, TenDonVi, TrangThai).
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'departments')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên (ADMIN) hoặc Chủ tịch HĐT mới có quyền thêm đơn vị.');
        }

        $validated = $request->validate([
            'TenDonVi' => ['required', 'string', 'max:255'],
            'TrangThai' => ['required', 'string', 'in:Hoạt động,Ngưng hoạt động'],
        ], [
            'TenDonVi.required' => 'Vui lòng nhập tên đơn vị trực thuộc.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái hoạt động.',
        ]);

        $tenDonVi = trim($validated['TenDonVi']);
        if (DuplicateNameChecker::exists(DonVi::query(), 'TenDonVi', $tenDonVi)) {
            return DuplicateNameChecker::failWeb('TenDonVi', "Đơn vị \"{$tenDonVi}\" đã tồn tại trong hệ thống.");
        }

        $dept = DonVi::create([
            'TenDonVi' => $tenDonVi,
            'TrangThai' => $validated['TrangThai'],
        ]);

        return redirect()->route('departments.index')
            ->with('success', "Đã tạo Đơn vị #DV-{$dept->MaDonVi} ({$dept->TenDonVi}) thành công.");
    }

    /**
     * Cập nhật Đơn vị (PUT /departments/{id} — bảng DON_VI).
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'departments')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên (ADMIN) hoặc Chủ tịch HĐT mới có quyền cập nhật đơn vị.');
        }

        $dept = DonVi::findOrFail($id);

        $validated = $request->validate([
            'TenDonVi' => ['required', 'string', 'max:255'],
            'TrangThai' => ['required', 'string', 'in:Hoạt động,Ngưng hoạt động'],
        ], [
            'TenDonVi.required' => 'Vui lòng nhập tên đơn vị trực thuộc.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái hoạt động.',
        ]);

        $tenDonVi = trim($validated['TenDonVi']);
        if (DuplicateNameChecker::exists(DonVi::where('MaDonVi', '!=', $dept->MaDonVi), 'TenDonVi', $tenDonVi)) {
            return DuplicateNameChecker::failWeb('TenDonVi', "Đơn vị \"{$tenDonVi}\" đã tồn tại trong hệ thống.");
        }

        $dept->update([
            'TenDonVi' => $tenDonVi,
            'TrangThai' => $validated['TrangThai'],
        ]);

        return redirect()->route('departments.index')
            ->with('success', "Đã cập nhật Đơn vị #DV-{$dept->MaDonVi} ({$dept->TenDonVi}) thành công.");
    }

    /**
     * Ẩn Đơn vị khỏi danh sách hiển thị (Soft Delete — bảo toàn dữ liệu lịch sử).
     */
    public function destroy(int|string $id): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'departments')) {
            return redirect()->route('dashboard')->with('error', 'Bạn không có thẩm quyền ẩn đơn vị.');
        }

        $dept = DonVi::withCount(['nguoiDung', 'hoSoTrinh', 'phanCongNhiemVu'])->findOrFail($id);
        if ($dept->nguoi_dung_count > 0) {
            return redirect()->route('departments.index')
                ->with('error', "Không thể ẩn đơn vị \"{$dept->TenDonVi}\" vì vẫn còn {$dept->nguoi_dung_count} tài khoản người dùng đang trực thuộc.");
        }

        $dept->update(['TrangThai' => 'Đã ẩn']);
        $dept->delete();

        return redirect()->route('departments.index')
            ->with('success', "Đã ẩn Đơn vị #DV-{$id} khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }
}
