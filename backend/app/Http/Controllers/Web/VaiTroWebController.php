<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\VaiTro;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller Quản lý Vai trò hệ thống RBAC (Routes `/roles` — bảng VAI_TRO).
 * Phân quyền: Chỉ ADMIN truy cập và thao tác.
 */
class VaiTroWebController extends Controller
{
    private const CORE_ROLE_CODES = [
        'ADMIN',
        'CHAIR',
        'SECRETARY',
        'MEMBER',
        'RECTOR_OFFICE',
        'UNIT_REP',
        'EXECUTING_UNIT',
    ];

    /**
     * Danh sách vai trò kèm số tài khoản được gán (GET /roles).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'roles')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên hệ thống (ADMIN) mới có quyền truy cập phân hệ Quản lý Vai trò.');
        }

        $query = VaiTro::withCount('nguoiDung');

        if ($search = trim((string) $request->input('search'))) {
            $roleId = SearchCodeHelper::extractNumericId($search, ['vt']);

            $query->where(function ($q) use ($search, $roleId) {
                $q->where('TenVaiTro', 'like', "%{$search}%")
                    ->orWhere('MoTa', 'like', "%{$search}%");
                if ($roleId !== null) {
                    $q->orWhere('MaVaiTro', $roleId);
                }
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [5, 10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $roles = $query->orderBy('MaVaiTro')->paginate($perPage)->withQueryString();
        $coreRoleCodes = self::CORE_ROLE_CODES;

        $stats = [
            'total' => VaiTro::count(),
            'core' => VaiTro::whereIn('TenVaiTro', self::CORE_ROLE_CODES)->count(),
            'custom' => VaiTro::whereNotIn('TenVaiTro', self::CORE_ROLE_CODES)->count(),
        ];

        return view('pages.vaitro.danhsach', compact('roles', 'stats', 'coreRoleCodes'));
    }

    /**
     * Tạo mới Vai trò (POST /roles — bảng VAI_TRO: MaVaiTro, TenVaiTro, MoTa).
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'roles')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên hệ thống (ADMIN) mới có quyền thêm vai trò.');
        }

        $validated = $request->validate([
            'TenVaiTro' => ['required', 'string', 'max:100'],
            'MoTa' => ['nullable', 'string', 'max:255'],
        ], [
            'TenVaiTro.required' => 'Vui lòng nhập tên vai trò (mã vai trò).',
        ]);

        $tenVaiTro = trim($validated['TenVaiTro']);
        if (DuplicateNameChecker::exists(VaiTro::query(), 'TenVaiTro', $tenVaiTro)) {
            return DuplicateNameChecker::failWeb('TenVaiTro', "Vai trò \"{$tenVaiTro}\" đã tồn tại trong hệ thống.");
        }

        $role = VaiTro::create([
            'TenVaiTro' => $tenVaiTro,
            'MoTa' => trim((string) ($validated['MoTa'] ?? '')) ?: null,
        ]);

        return redirect()->route('roles.index')
            ->with('success', "Đã tạo Vai trò #VT-{$role->MaVaiTro} ({$role->TenVaiTro}) thành công.");
    }

    /**
     * Cập nhật Vai trò (PUT /roles/{id} — bảng VAI_TRO).
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'roles')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên hệ thống (ADMIN) mới có quyền cập nhật vai trò.');
        }

        $role = VaiTro::findOrFail($id);

        $validated = $request->validate([
            'TenVaiTro' => ['required', 'string', 'max:100'],
            'MoTa' => ['nullable', 'string', 'max:255'],
        ], [
            'TenVaiTro.required' => 'Vui lòng nhập tên vai trò.',
        ]);

        $tenVaiTro = trim($validated['TenVaiTro']);
        $isCoreRole = in_array(strtoupper(trim((string) $role->TenVaiTro)), self::CORE_ROLE_CODES, true);
        if ($isCoreRole && strtoupper($tenVaiTro) !== strtoupper(trim((string) $role->TenVaiTro))) {
            return back()->withInput()->withErrors([
                'TenVaiTro' => 'Không được đổi mã định danh của 7 vai trò lõi RBAC (chỉ được cập nhật Mô tả).',
            ])->with('error', 'Không được đổi mã định danh của 7 vai trò lõi RBAC.');
        }

        if (DuplicateNameChecker::exists(VaiTro::where('MaVaiTro', '!=', $role->MaVaiTro), 'TenVaiTro', $tenVaiTro)) {
            return DuplicateNameChecker::failWeb('TenVaiTro', "Vai trò \"{$tenVaiTro}\" đã tồn tại trong hệ thống.");
        }

        $role->update([
            'TenVaiTro' => $isCoreRole ? $role->TenVaiTro : $tenVaiTro,
            'MoTa' => trim((string) ($validated['MoTa'] ?? '')) ?: null,
        ]);

        return redirect()->route('roles.index')
            ->with('success', "Đã cập nhật Vai trò #VT-{$role->MaVaiTro} ({$role->TenVaiTro}) thành công.");
    }

    /**
     * Ẩn Vai trò (Soft Delete — bảo vệ 7 vai trò lõi RBAC và các vai trò đang có người dùng).
     */
    public function destroy(int|string $id): RedirectResponse
    {
        if (! Auth::check() || ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'roles')) {
            return redirect()->route('dashboard')->with('error', 'Chỉ Quản trị viên hệ thống (ADMIN) mới có quyền ẩn vai trò.');
        }

        $role = VaiTro::withCount('nguoiDung')->findOrFail($id);
        if (in_array(strtoupper(trim((string) $role->TenVaiTro)), self::CORE_ROLE_CODES, true)) {
            return redirect()->route('roles.index')
                ->with('error', "Không thể ẩn vai trò lõi RBAC \"{$role->TenVaiTro}\" của hệ thống.");
        }

        if ($role->nguoi_dung_count > 0) {
            return redirect()->route('roles.index')
                ->with('error', "Không thể ẩn vai trò \"{$role->TenVaiTro}\" vì vẫn còn {$role->nguoi_dung_count} tài khoản đang sử dụng.");
        }

        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', "Đã ẩn Vai trò #VT-{$id} khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }
}
