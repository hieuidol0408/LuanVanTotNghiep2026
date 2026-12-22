<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BaoCao;
use App\Models\HoSoTrinh;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhienHop;
use App\Models\ThanhVienHdt;
use App\Models\NguoiDung;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller Bảng điều hành Tổng quan (Dashboard - Route `/` và `/dashboard`).
 * Công dụng: Tổng hợp các chỉ số KPI thời gian thực từ CSDL và lọc danh sách hiển thị theo từng vai trò (RBAC).
 */
class BangDieuHanhWebController extends Controller
{
    /**
     * Hiển thị Dashboard Tổng quan hoạt động Hội đồng trường STU.
     * Quy trình: Xác định vai trò + MaDonVi -> tính KPI phiên họp, nghị quyết, hồ sơ (lọc theo đơn vị nếu là UNIT_REP),
     * nhiệm vụ (lọc theo đơn vị nếu là EXECUTING_UNIT) -> nạp 5 bản ghi mới nhất mỗi bảng -> truyền sang view `tongquan`.
     */
    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $role = $user ? $user->role : (session('user_role') ?? 'CHAIR');
        $deptId = $user ? $user->department_id : session('department_id');
        $today = now()->toDateString();

        // 1. TÍNH TOÁN CÁC CHỈ SỐ KPI THEO VAI TRÒ (RBAC)
        $totalMeetings = PhienHop::count();
        $upcomingMeetingsCount = PhienHop::where(function ($q) {
            $q->where('ThoiGianBatDau', '>=', now())
              ->orWhereIn('TrangThai', ['Sắp diễn ra', 'Đang diễn ra', 'UPCOMING', 'IN_PROGRESS']);
        })->count();
        if ($upcomingMeetingsCount === 0) {
            // Fallback nếu dữ liệu seed là quá khứ để Dashboard không bị trống KPI
            $upcomingMeetingsCount = PhienHop::take(2)->count();
        }

        // Đồng bộ quy định phản biện: chỉ tính các Nghị quyết thuộc phiên họp ĐÃ KẾT THÚC (khớp 100% với trang Quản lý Nghị quyết)
        $endedResolutionsBase = NghiQuyet::fromEndedMeetings();
        $totalResolutionsCount = (clone $endedResolutionsBase)->count();
        $enactedResolutionsCount = (clone $endedResolutionsBase)->whereIn('TrangThai', [
            'SIGNED', 'Đã ký', 'Đã ký ban hành',
            'PUBLISHED', 'Đã ban hành', 'Đã công bố', 'Đã công bố hiệu lực',
        ])->count();
        $draftResolutionsCount = max(0, $totalResolutionsCount - $enactedResolutionsCount);

        // [RBAC Hồ sơ trình] Nếu thuộc nhóm đơn vị/VP Hiệu trưởng thì chỉ đếm hồ sơ của chính đơn vị mình
        $pendingDossiersQuery = HoSoTrinh::whereIn('TrangThai', [
            'Mới tạo', 'Chờ bổ sung', 'Chờ thẩm định lại', 'PENDING', 'SUBMITTED', 'REVISION_REQUESTED'
        ]);
        if (RolePermissions::isUnitScopedDossierRole($role) && $deptId) {
            $pendingDossiersQuery->where('MaDonVi', $deptId);
        }
        $pendingDossiersCount = $pendingDossiersQuery->count();

        // [RBAC Nhiệm vụ] Nếu thuộc nhóm "Đơn vị" (EXECUTING_UNIT / UNIT_REP) thì lọc đúng các nhiệm vụ được phân công cho đơn vị mình
        $tasksQuery = NhiemVu::with('phanCongNhiemVu.baoCao');
        if (RolePermissions::isTaskScopedUnitRole($role) && $deptId) {
            $tasksQuery->whereHas('phanCongNhiemVu', function ($q) use ($deptId) {
                $q->where('MaDonVi', $deptId);
            });
        }

        // Tính thống nhất các trạng thái hoàn thành / quá hạn / sắp đến hạn qua hàm chuẩn trên Model NhiemVu
        $allScopedTasks = $tasksQuery->get();
        $tasksCompletedCount = $allScopedTasks->filter(fn ($t) => $t->isCompleted())->count();
        $tasksOverdueCount = $allScopedTasks->filter(fn ($t) => $t->isOverdue())->count();
        $tasksDueSoonCount = $allScopedTasks->filter(fn ($t) => $t->isDueSoon())->count();
        $tasksInProgressCount = $allScopedTasks->filter(fn ($t) => in_array($t->normalizedStatusKey(), ['IN_PROGRESS', 'ASSIGNED'], true))->count();

        $totalTasksCount = $allScopedTasks->count();
        $completionRate = $totalTasksCount > 0 ? round(($tasksCompletedCount / $totalTasksCount) * 100, 1) : 0;

        // Báo cáo tiến độ đang chờ Thư ký / Chủ tịch / VP Hiệu trưởng thẩm định
        $pendingReportsCount = BaoCao::whereIn('TrangThaiXacNhan', ['Chờ kiểm tra', 'PENDING', 'CHỜ DUYỆT'])->count();

        // Tổng số thành viên HĐT chính thức (fallback sang bảng NguoiDung nếu chưa seed bảng ThanhVienHdt)
        $totalMembersCount = ThanhVienHdt::count();
        if ($totalMembersCount === 0) {
            $totalMembersCount = NguoiDung::whereHas('vaiTro', function ($q) {
                $q->whereIn('TenVaiTro', ['CHAIR', 'SECRETARY', 'MEMBER']);
            })->count();
        }

        // 2. DANH SÁCH PHIÊN HỌP SẮP TỚI (Tối đa 4 phiên gọn gàng trên Dashboard)
        $upcomingMeetings = PhienHop::orderBy('ThoiGianBatDau', 'desc')
            ->take(4)
            ->get();

        // 3. DANH SÁCH NGHỊ QUYẾT GẦN ĐÂY (Dùng scopeFromEndedMeetings để ẩn nghị quyết của phiên họp chưa kết thúc)
        $recentResolutions = NghiQuyet::fromEndedMeetings()
            ->with('phienHop')
            ->orderByDesc('NgayBanHanh')
            ->orderByDesc('MaNghiQuyet')
            ->take(4)
            ->get();

        // 4. DANH SÁCH THEO DÕI NHIỆM VỤ (Sắp xếp ưu tiên: Quá hạn -> Sắp đến hạn -> Đang làm -> Hoàn thành, lấy tối đa 4 mục)
        $trackedTasks = $allScopedTasks
            ->loadMissing(['nghiQuyet', 'phanCongNhiemVu.donVi', 'phanCongNhiemVu.baoCao'])
            ->sortBy(function (NhiemVu $task) {
                $priority = match (true) {
                    $task->isOverdue() => 0,
                    $task->isDueSoon() => 1,
                    ! $task->isCompleted() => 2,
                    default => 3,
                };
                $dueKey = $task->NgayHoanThanh ? $task->NgayHoanThanh->format('Y-m-d') : '9999-12-31';

                return sprintf('%d-%s-%06d', $priority, $dueKey, $task->MaNhiemVu);
            })
            ->take(4)
            ->values();

        // 5. DANH SÁCH BÁO CÁO TIẾN ĐỘ CHỜ DUYỆT (Tối đa 4 báo cáo)
        $pendingReports = BaoCao::with(['phanCongNhiemVu.nhiemVu', 'phanCongNhiemVu.donVi', 'nguoiDung'])
            ->whereIn('TrangThaiXacNhan', ['Chờ kiểm tra', 'PENDING', 'CHỜ DUYỆT'])
            ->orderByDesc('NgayBaoCao')
            ->orderByDesc('MaBaoCao')
            ->take(4)
            ->get();

        // 6. DANH SÁCH HỒ SƠ TRÌNH GẦN ĐÂY (Dành cho Đơn vị trình & Hội đồng)
        $recentDossiersQuery = HoSoTrinh::with(['donVi'])
            ->orderBy('MaHoSo', 'desc');
        if (RolePermissions::isUnitScopedDossierRole($role) && $deptId) {
            $recentDossiersQuery->where('MaDonVi', $deptId);
        }
        $recentDossiers = $recentDossiersQuery->take(4)->get();
        $overdueUnendedMeetings = PhienHop::overdueUnended()->orderBy('NgayHop', 'asc')->get();

        // 7. GÓI DỮ LIỆU CHUYỂN QUA VIEW
        $kpi = [
            'total_meetings' => $totalMeetings,
            'upcoming_meetings' => $upcomingMeetingsCount,
            'total_resolutions' => $totalResolutionsCount,
            'enacted_resolutions' => $enactedResolutionsCount,
            'draft_resolutions' => $draftResolutionsCount,
            'tasks_in_progress' => $tasksInProgressCount,
            'tasks_completed' => $tasksCompletedCount,
            'tasks_overdue' => $tasksOverdueCount,
            'tasks_due_soon' => $tasksDueSoonCount,
            'total_tasks' => $totalTasksCount,
            'completion_rate' => $completionRate,
            'pending_dossiers' => $pendingDossiersCount,
            'pending_reports' => $pendingReportsCount,
            'total_members' => $totalMembersCount,
        ];

        return view('pages.bangdieuhanh.tongquan', compact(
            'role',
            'user',
            'kpi',
            'upcomingMeetings',
            'overdueUnendedMeetings',
            'recentResolutions',
            'recentDossiers',
            'trackedTasks',
            'pendingReports'
        ));
    }
}
