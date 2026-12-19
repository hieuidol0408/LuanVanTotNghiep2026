<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Models\ThanhVienHdt;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller Danh sách Thành viên Hội đồng trường (Routes `/members`).
 * Công dụng: Tra cứu thành viên HĐT Khóa IV, xem chức danh và cờ quyền biểu quyết `CoQuyenBieuQuyet` (BR-07).
 */
class ThanhVienHdtWebController extends Controller
{
    /**
     * Hiển thị danh sách Thành viên HĐT kèm bộ lọc tìm kiếm theo tên/email/mã #TV- (GET /members).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'members')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập danh sách Thành viên Hội đồng trường.');
        }
        $query = ThanhVienHdt::with(['nguoiDung.donVi', 'nguoiDung.vaiTro']);

        if ($search = trim((string) $request->input('search'))) {
            $memberId = SearchCodeHelper::extractNumericId($search, ['tv']);

            $query->where(function ($q) use ($search, $memberId) {
                $q->where('ChucDanhHoiDongTruong', 'like', "%{$search}%")
                    ->orWhere('ChucDanh', 'like', "%{$search}%")
                    ->orWhereHas('nguoiDung', function ($uQ) use ($search) {
                        $uQ->where('HoTen', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if ($memberId !== null) {
                    $q->orWhere('MaThanhVien', $memberId);
                }
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $members = $query->orderBy('MaThanhVien')->paginate($perPage)->withQueryString();

        $stats = [
            'total' => ThanhVienHdt::count(),
            'voting_eligible' => ThanhVienHdt::where('CoQuyenBieuQuyet', true)->count(),
            'chair' => ThanhVienHdt::where('ChucDanhHoiDongTruong', 'like', '%Chủ tịch%')->count(),
        ];

        $assignedUserIds = ThanhVienHdt::pluck('MaNguoiDung')->filter()->all();
        $availableUsers = NguoiDung::with(['donVi', 'vaiTro'])
            ->whereNotIn('MaNguoiDung', $assignedUserIds)
            ->orderBy('MaNguoiDung')
            ->get();

        $allUsers = NguoiDung::with(['donVi', 'vaiTro'])
            ->orderBy('MaNguoiDung')
            ->get();

        return view('pages.thanhvienhdt.danhsach', compact('members', 'stats', 'availableUsers', 'allUsers'));
    }

    /**
     * Thêm mới Thành viên Hội đồng trường (POST /members — bảng THANH_VIEN_HDT).
     */
    public function store(Request $request): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'], true)) {
            return redirect()->route('members.index')->with('error', 'Bạn không có thẩm quyền thêm thành viên Hội đồng trường.');
        }

        $validated = $request->validate([
            'MaNguoiDung' => ['required', 'integer', 'exists:nguoi_dung,MaNguoiDung'],
            'ChucDanhHoiDongTruong' => ['required', 'string', 'max:150'],
            'NhiemKy' => ['required', 'string', 'max:100'],
            'NgayBatDau' => ['required', 'date'],
            'NgayKetThuc' => ['nullable', 'date', 'after_or_equal:NgayBatDau'],
            'CoQuyenBieuQuyet' => ['required', 'in:0,1'],
        ], [
            'MaNguoiDung.required' => 'Vui lòng chọn tài khoản người dùng tương ứng.',
            'MaNguoiDung.exists' => 'Tài khoản người dùng không tồn tại trong hệ thống.',
            'ChucDanhHoiDongTruong.required' => 'Vui lòng nhập chức danh trong Hội đồng trường.',
            'NhiemKy.required' => 'Vui lòng nhập nhiệm kỳ (ví dụ: 2020-2025).',
            'NgayBatDau.required' => 'Vui lòng chọn ngày bắt đầu nhiệm kỳ.',
            'NgayKetThuc.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $existsActive = ThanhVienHdt::where('MaNguoiDung', (int) $validated['MaNguoiDung'])->exists();
        if ($existsActive) {
            return back()->withInput()->withErrors([
                'MaNguoiDung' => 'Người dùng này đã có trong danh sách Thành viên Hội đồng trường.',
            ])->with('error', 'Người dùng này đã có trong danh sách Thành viên Hội đồng trường.');
        }

        $chucDanh = trim($validated['ChucDanhHoiDongTruong']);
        $member = ThanhVienHdt::create([
            'ChucDanh' => $chucDanh,
            'ChucDanhHoiDongTruong' => $chucDanh,
            'NhiemKy' => trim($validated['NhiemKy']),
            'NgayBatDauThamGia' => $validated['NgayBatDau'],
            'NgayBatDau' => $validated['NgayBatDau'],
            'NgayKetThuc' => $validated['NgayKetThuc'] ?? null,
            'CoQuyenBieuQuyet' => (int) $validated['CoQuyenBieuQuyet'],
            'MaNguoiDung' => (int) $validated['MaNguoiDung'],
        ]);

        return redirect()->route('members.index')
            ->with('success', "Đã thêm Thành viên Hội đồng trường #TV-{$member->MaThanhVien} thành công.");
    }

    /**
     * Cập nhật thông tin Thành viên Hội đồng trường (PUT /members/{id} — bảng THANH_VIEN_HDT).
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'], true)) {
            return redirect()->route('members.index')->with('error', 'Bạn không có thẩm quyền cập nhật thành viên Hội đồng trường.');
        }

        $member = ThanhVienHdt::findOrFail($id);

        $validated = $request->validate([
            'MaNguoiDung' => ['required', 'integer', 'exists:nguoi_dung,MaNguoiDung'],
            'ChucDanhHoiDongTruong' => ['required', 'string', 'max:150'],
            'NhiemKy' => ['required', 'string', 'max:100'],
            'NgayBatDau' => ['required', 'date'],
            'NgayKetThuc' => ['nullable', 'date', 'after_or_equal:NgayBatDau'],
            'CoQuyenBieuQuyet' => ['required', 'in:0,1'],
        ], [
            'MaNguoiDung.required' => 'Vui lòng chọn tài khoản người dùng tương ứng.',
            'ChucDanhHoiDongTruong.required' => 'Vui lòng nhập chức danh trong Hội đồng trường.',
            'NhiemKy.required' => 'Vui lòng nhập nhiệm kỳ.',
            'NgayBatDau.required' => 'Vui lòng chọn ngày bắt đầu.',
            'NgayKetThuc.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $duplicateUser = ThanhVienHdt::where('MaNguoiDung', (int) $validated['MaNguoiDung'])
            ->where('MaThanhVien', '!=', $member->MaThanhVien)
            ->exists();
        if ($duplicateUser) {
            return back()->withInput()->withErrors([
                'MaNguoiDung' => 'Tài khoản người dùng này đã được gán cho một thành viên HĐT khác.',
            ])->with('error', 'Tài khoản người dùng này đã được gán cho một thành viên HĐT khác.');
        }

        $chucDanh = trim($validated['ChucDanhHoiDongTruong']);
        $member->update([
            'ChucDanh' => $chucDanh,
            'ChucDanhHoiDongTruong' => $chucDanh,
            'NhiemKy' => trim($validated['NhiemKy']),
            'NgayBatDauThamGia' => $validated['NgayBatDau'],
            'NgayBatDau' => $validated['NgayBatDau'],
            'NgayKetThuc' => $validated['NgayKetThuc'] ?? null,
            'CoQuyenBieuQuyet' => (int) $validated['CoQuyenBieuQuyet'],
            'MaNguoiDung' => (int) $validated['MaNguoiDung'],
        ]);

        return redirect()->route('members.index')
            ->with('success', "Đã cập nhật Thành viên Hội đồng trường #TV-{$member->MaThanhVien} thành công.");
    }

    /**
     * Ẩn thành viên HĐT khỏi danh sách hiển thị (Soft Delete)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (!in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền thực hiện thao tác này.');
        }

        $member = ThanhVienHdt::findOrFail($id);
        $member->delete();

        return redirect()->route('members.index')
            ->with('success', "Đã ẩn thành viên #{$id} khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }
}