<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Ma trận phân quyền tập trung (RBAC) theo 7 vai trò của Hội đồng trường STU.
 *
 * Công dụng:
 * - Quy định rõ mỗi vai trò được phép nhìn thấy và truy cập các phân hệ (module) nào.
 * - Dùng đồng bộ ở 2 nơi: (1) Giao diện Blade (`thanhben.blade.php`, `tongquan.blade.php`) để ẩn/hiện menu & nút,
 *   (2) Các Web Controller để chặn truy cập URL trực tiếp nếu sai vai trò.
 */
class RolePermissions
{
    /**
     * Bảng ánh xạ: [tên_phân_hệ => danh_sách_vai_trò_được_phép].
     * Ý nghĩa 7 vai trò: ADMIN (Quản trị), CHAIR (Chủ tịch), SECRETARY (Thư ký),
     * MEMBER (Thành viên HĐT gồm Hiệu trưởng), RECTOR_OFFICE (VP Hiệu trưởng),
     * UNIT_REP (Đơn vị trình), EXECUTING_UNIT (Đơn vị thực hiện).
     */
    public const MODULE_ROLES = [
        'dashboard' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'meetings' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE'],
        'meetings.history' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE'],
        'submissions' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'UNIT_REP'],
        'agendas' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'votes' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'resolutions' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'tasks' => ['ADMIN', 'CHAIR', 'SECRETARY', 'RECTOR_OFFICE', 'EXECUTING_UNIT'],
        'task-reports' => ['ADMIN', 'CHAIR', 'SECRETARY', 'RECTOR_OFFICE', 'EXECUTING_UNIT'],
        'documents' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'members' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE'],
        'users' => ['ADMIN', 'CHAIR'],
    ];

    /**
     * Lấy mã vai trò (viết hoa, đã chuẩn hóa) của người dùng đang đăng nhập.
     * Ưu tiên đọc từ Auth::user()->role, nếu chưa có mới fallback về session hoặc 'CHAIR'.
     */
    public static function currentRole(): string
    {
        $raw = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        return strtoupper(trim((string) $raw)) ?: 'CHAIR';
    }

    /**
     * Kiểm tra một vai trò ($role) có quyền truy cập vào phân hệ ($module) hay không.
     * Trả về true nếu tên vai trò nằm trong mảng MODULE_ROLES[$module].
     */
    public static function canAccessModule(?string $role, string $module): bool
    {
        $normalized = strtoupper(trim((string) ($role ?: 'CHAIR')));

        return in_array($normalized, self::MODULE_ROLES[$module] ?? [], true);
    }

    /**
     * Kiểm tra vai trò có quyền vào ít nhất 1 phân hệ trong danh sách $modules hay không.
     * Thường dùng để ẩn/hiện cả nhóm menu trên thanh sidebar khi toàn bộ mục con bị ẩn.
     */
    public static function canAnyModule(?string $role, array $modules): bool
    {
        foreach ($modules as $module) {
            if (self::canAccessModule($role, $module)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Chuyển mã vai trò tiếng Anh (ADMIN, CHAIR, ...) sang tên hiển thị tiếng Việt ngắn gọn trên UI.
     */
    public static function label(?string $role): string
    {
        return match (strtoupper(trim((string) $role))) {
            'ADMIN' => 'Quản trị hệ thống',
            'CHAIR' => 'Chủ tịch HĐT',
            'SECRETARY' => 'Thư ký HĐT',
            'MEMBER' => 'Thành viên HĐT',
            'RECTOR_OFFICE' => 'VP Hiệu trưởng',
            'UNIT_REP' => 'Đơn vị trình hồ sơ',
            'EXECUTING_UNIT' => 'Đơn vị thực hiện',
            default => (string) ($role ?: 'Thành viên HĐT'),
        };
    }
}
