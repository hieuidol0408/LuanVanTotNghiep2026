<?php

namespace App\Support;

use App\Models\DonVi;
use App\Models\NguoiDung;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Models\ThanhVienHdt;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Ma trận phân quyền tập trung (RBAC) theo 6 nhóm vai trò / 6 tác nhân Use Case của Hội đồng trường STU.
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
     * Ý nghĩa 6 nhóm vai trò chính (khớp 6 tác nhân Use Case & 6 nút đăng nhập nhanh):
     * (1) ADMIN (Quản trị viên), (2) CHAIR (Chủ tịch HĐT), (3) SECRETARY (Thư ký HĐT),
     * (4) MEMBER (Thành viên HĐT gồm Hiệu trưởng), (5) RECTOR_OFFICE (VP Hiệu trưởng),
     * (6) Đơn vị (giữ tương thích cả 2 mã role trong CSDL là UNIT_REP và EXECUTING_UNIT với cùng tập quyền).
     */
    public const MODULE_ROLES = [
        'dashboard' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'meetings' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'meetings.history' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'submissions' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'agendas' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'votes' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'resolutions' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'tasks' => ['ADMIN', 'CHAIR', 'SECRETARY', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'task-reports' => ['ADMIN', 'CHAIR', 'SECRETARY', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'documents' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'],
        'members' => ['ADMIN', 'CHAIR', 'SECRETARY', 'MEMBER'],
        'users' => ['ADMIN'],
        'departments' => ['ADMIN', 'CHAIR'],
        'roles' => ['ADMIN'],
    ];

    /**
     * Các vai trò có phân hệ Nhiệm vụ/Báo cáo tiến độ và được phép tự nộp báo cáo khi là đơn vị CHỦ TRÌ.
     * Đồng bộ sơ đồ Use Case: cả "Đơn vị" (UNIT_REP, EXECUTING_UNIT) và "VP Hiệu trưởng" (RECTOR_OFFICE).
     * Chặn cứng nhóm thẩm định/quản lý (CHAIR, SECRETARY, VICE_CHAIR, ADMIN, MEMBER).
     */
    public const PROGRESS_SUBMITTER_ROLES = ['EXECUTING_UNIT', 'RECTOR_OFFICE', 'UNIT_REP'];

    /**
     * Các vai trò chỉ được xem/lọc Hồ sơ trình thuộc đúng MaDonVi của mình.
     * (RECTOR_OFFICE xem được toàn bộ hồ sơ toàn trường, nhưng vẫn chỉ sửa/ẩn hồ sơ của đơn vị mình qua DOSSIER_OWNER_ONLY_ROLES.)
     */
    public const DOSSIER_UNIT_ROLES = ['UNIT_REP', 'EXECUTING_UNIT'];

    /**
     * Các vai trò khi tạo/sửa/ẩn Hồ sơ trình bị ràng buộc vào đúng MaDonVi của chính mình.
     */
    public const DOSSIER_OWNER_ONLY_ROLES = ['UNIT_REP', 'EXECUTING_UNIT', 'RECTOR_OFFICE'];

    /**
     * Các vai trò thuộc cơ cấu Thành viên Hội đồng trường (`THANH_VIEN_HDT`).
     */
    public const COUNCIL_MEMBER_ROLES = ['CHAIR', 'SECRETARY', 'MEMBER'];

    /**
     * Các vai trò thuộc tác nhân "Đơn vị" bị giới hạn dữ liệu Nhiệm vụ & Báo cáo theo đúng MaDonVi của mình.
     */
    public const TASK_UNIT_SCOPED_ROLES = ['EXECUTING_UNIT', 'UNIT_REP'];

    /**
     * Kiểm tra vai trò chỉ được xem và lọc Hồ sơ trình thuộc đúng đơn vị mình (`UNIT_REP`, `EXECUTING_UNIT`).
     */
    public static function isUnitScopedDossierRole(?string $role): bool
    {
        return in_array(strtoupper(trim((string) $role)), self::DOSSIER_UNIT_ROLES, true);
    }

    /**
     * Kiểm tra vai trò bị ràng buộc chỉ được tạo/sửa/ẩn Hồ sơ trình của chính đơn vị mình.
     */
    public static function isDossierOwnerOnlyRole(?string $role): bool
    {
        return in_array(strtoupper(trim((string) $role)), self::DOSSIER_OWNER_ONLY_ROLES, true);
    }

    /**
     * Kiểm tra vai trò bị giới hạn chỉ xem dữ liệu Nhiệm vụ & Báo cáo thuộc đúng đơn vị mình.
     */
    public static function isTaskScopedUnitRole(?string $role): bool
    {
        return in_array(strtoupper(trim((string) $role)), self::TASK_UNIT_SCOPED_ROLES, true);
    }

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
     * Kiểm tra phân công có giữ vai trò CHỦ TRÌ hay không.
     */
    public static function isLeadAssignment(?PhanCongNhiemVu $assignment): bool
    {
        if (! $assignment) {
            return false;
        }

        $vaiTro = mb_strtoupper(trim((string) $assignment->VaiTroThucHien), 'UTF-8');

        return in_array($vaiTro, ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true);
    }

    /**
     * Kiểm tra mã vai trò có thuộc nhóm đơn vị được phép nộp báo cáo tiến độ / minh chứng hỗ trợ.
     */
    public static function isProgressSubmitterRole(?string $role): bool
    {
        return in_array(strtoupper(trim((string) $role)), self::PROGRESS_SUBMITTER_ROLES, true);
    }

    /**
     * Kiểm tra người dùng hiện tại có quyền nộp báo cáo/minh chứng cho một phân công cụ thể không:
     * phải thuộc nhóm vai trò đơn vị và cùng MaDonVi (Chủ trì báo cáo % chính; Phối hợp gửi báo cáo/minh chứng hỗ trợ).
     */
    public static function canUserSubmitAssignment(?Authenticatable $user, ?PhanCongNhiemVu $assignment): bool
    {
        if (! $user || ! $assignment || empty($user->MaDonVi)) {
            return false;
        }

        if (! self::isProgressSubmitterRole($user->role ?? null)) {
            return false;
        }

        return (int) $assignment->MaDonVi === (int) $user->MaDonVi;
    }

    /**
     * Kiểm tra người dùng hiện tại có được phân công vào nhiệm vụ này (Chủ trì hoặc Phối hợp) để nộp báo cáo hay không.
     */
    public static function canUserSubmitTask(?Authenticatable $user, ?NhiemVu $task): bool
    {
        if (! $user || ! $task || empty($user->MaDonVi)) {
            return false;
        }

        if (! self::isProgressSubmitterRole($user->role ?? null)) {
            return false;
        }

        $assignments = $task->relationLoaded('phanCongNhiemVu')
            ? $task->phanCongNhiemVu
            : $task->phanCongNhiemVu()->get();

        return $assignments->contains(fn ($pc) => self::canUserSubmitAssignment($user, $pc));
    }

    /**
     * Lấy danh sách các phân công (cả CHỦ TRÌ lẫn PHỐI HỢP) thuộc đơn vị của người dùng,
     * sắp xếp ưu tiên CHỦ TRÌ lên trước (mặc định chỉ lấy nhiệm vụ chưa hoàn thành).
     */
    public static function getSubmittableAssignments(?Authenticatable $user, bool $includeCompleted = false): Collection
    {
        if (! $user || empty($user->MaDonVi) || ! self::isProgressSubmitterRole($user->role ?? null)) {
            return collect();
        }

        $query = PhanCongNhiemVu::with(['nhiemVu.nghiQuyet', 'donVi'])
            ->where('MaDonVi', $user->MaDonVi);

        if (! $includeCompleted) {
            $query->whereHas('nhiemVu', function ($q) {
                $q->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES);
            });
        } else {
            $query->whereHas('nhiemVu');
        }

        return $query->get()
            ->sortByDesc(fn ($pc) => self::isLeadAssignment($pc) ? 1 : 0)
            ->values();
    }

    /**
     * Lấy danh sách các phân công CHỦ TRÌ thuộc đơn vị của người dùng (mặc định chỉ lấy nhiệm vụ chưa hoàn thành).
     */
    public static function getSubmittableLeadAssignments(?Authenticatable $user, bool $includeCompleted = false): Collection
    {
        return self::getSubmittableAssignments($user, $includeCompleted)
            ->filter(fn ($pc) => self::isLeadAssignment($pc))
            ->values();
    }

    /**
     * Kiểm tra người dùng có được hiển thị nút "Nộp báo cáo tiến độ" ở trang danh sách /task-reports hay không.
     * - `EXECUTING_UNIT`: luôn hiển thị theo luồng đơn vị thực hiện.
     * - `RECTOR_OFFICE` / `UNIT_REP`: hiển thị động khi đơn vị đang được phân công (Chủ trì hoặc Phối hợp) ít nhất 1 nhiệm vụ chưa hoàn thành.
     */
    public static function canShowSubmitReportButton(?Authenticatable $user): bool
    {
        if (! $user || ! self::isProgressSubmitterRole($user->role ?? null)) {
            return false;
        }

        if (strtoupper(trim((string) ($user->role ?? ''))) === 'EXECUTING_UNIT') {
            return true;
        }

        return self::getSubmittableAssignments($user)->isNotEmpty();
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
     * Lấy danh sách các Đơn vị đang hoạt động và có ít nhất 1 tài khoản thuộc nhóm vai trò
     * thực hiện/báo cáo chính có nút đăng nhập nhanh (`EXECUTING_UNIT`, `RECTOR_OFFICE`).
     * Gắn thêm thuộc tính `reporting_role_label` để hiển thị rõ vai trò sẽ đăng nhập báo cáo.
     */
    public static function assignableDepartments(): Collection
    {
        return self::departmentsByRoles(['EXECUTING_UNIT', 'RECTOR_OFFICE']);
    }

    /**
     * Lấy danh sách các Đơn vị đang hoạt động và có ít nhất 1 tài khoản thuộc nhóm vai trò
     * được phép lập/trình Hồ sơ trình (DOSSIER_OWNER_ONLY_ROLES: UNIT_REP, EXECUTING_UNIT, RECTOR_OFFICE).
     */
    public static function submittableDepartments(): Collection
    {
        return self::departmentsByRoles(self::DOSSIER_OWNER_ONLY_ROLES);
    }

    /**
     * Truy vấn các Đơn vị đang hoạt động có ít nhất 1 tài khoản hoạt động thuộc danh sách vai trò chỉ định.
     *
     * @param  array<int, string>  $roles
     */
    protected static function departmentsByRoles(array $roles): Collection
    {
        $departments = DonVi::whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])
            ->whereHas('nguoiDung', function ($q) use ($roles) {
                $q->whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])
                    ->whereHas('vaiTro', fn ($vq) => $vq->whereIn('TenVaiTro', $roles));
            })
            ->with(['nguoiDung' => function ($q) use ($roles) {
                $q->whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])
                    ->whereHas('vaiTro', fn ($vq) => $vq->whereIn('TenVaiTro', $roles))
                    ->with('vaiTro');
            }])
            ->orderBy('TenDonVi')
            ->get();

        foreach ($departments as $dept) {
            $dept->reporting_role_label = $dept->nguoiDung
                ->map(fn ($u) => self::label($u->vaiTro?->TenVaiTro))
                ->filter()
                ->unique()
                ->values()
                ->implode(', ');
        }

        return $departments;
    }

    /**
     * Lấy danh sách tài khoản đang hoạt động thuộc nhóm vai trò Hội đồng trường (`CHAIR`, `SECRETARY`, `MEMBER`).
     * Khi `$onlyUnassigned = true`, tự động loại trừ các tài khoản đã có trong bảng `thanh_vien_hdt`.
     */
    public static function councilMemberUsers(bool $onlyUnassigned = false): Collection
    {
        $query = NguoiDung::with(['donVi', 'vaiTro'])
            ->whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])
            ->whereHas('vaiTro', fn ($vq) => $vq->whereIn('TenVaiTro', self::COUNCIL_MEMBER_ROLES));

        if ($onlyUnassigned) {
            $assignedUserIds = ThanhVienHdt::pluck('MaNguoiDung')->filter()->all();
            if (! empty($assignedUserIds)) {
                $query->whereNotIn('MaNguoiDung', $assignedUserIds);
            }
        }

        return $query->orderBy('MaNguoiDung')->get();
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
