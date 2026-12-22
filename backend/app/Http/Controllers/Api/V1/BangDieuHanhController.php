<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HoSoTrinh;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhienHop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller Bảng điều hành Tổng quan (`/api/v1/dashboard/summary`).
 * Công dụng: Trả về dữ liệu JSON tổng hợp KPI phiên họp, hồ sơ, nghị quyết, nhiệm vụ theo thời gian thực cho Frontend SPA.
 */
class BangDieuHanhController extends Controller
{
    /**
     * Tổng quan chỉ số và dữ liệu bảng điều hành thời gian thực từ 16 bảng MySQL
     * GET /api/v1/dashboard/summary
     */
    public function summary(Request $request): JsonResponse
    {
        $today = now()->toDateString();

        // 1. Chỉ số cốt lõi (Core Metrics)
        $totalMeetings = PhienHop::count();
        $inPersonCount = PhienHop::where(function ($q) {
            $q->where('HinhThuc', 'IN_PERSON')
                ->orWhere('HinhThuc', 'like', '%trực tiếp%')
                ->orWhereNull('HinhThuc');
        })->count();
        $onlineCount = max(0, $totalMeetings - $inPersonCount);

        $pendingDossiersCount = HoSoTrinh::whereIn('TrangThai', [
            'PENDING', 'SUBMITTED', 'REVISION_REQUESTED',
            'Chờ tiếp nhận', 'Đang thẩm tra', 'Yêu cầu chỉnh sửa'
        ])->count();
        $reviewingDossiers = HoSoTrinh::whereIn('TrangThai', ['PENDING', 'Đang thẩm tra', 'SUBMITTED'])->count();
        $revisionDossiers = HoSoTrinh::whereIn('TrangThai', ['REVISION_REQUESTED', 'Yêu cầu chỉnh sửa'])->count();

        $totalResolutions = NghiQuyet::fromEndedMeetings()->count();
        $issuedResolutions = NghiQuyet::fromEndedMeetings()
            ->whereIn('TrangThai', ['SIGNED', 'Đã ký', 'Đã ký ban hành', 'PUBLISHED', 'Đã ban hành', 'Đã công bố hiệu lực', 'Đã công bố'])
            ->count();

        $allTasks = NhiemVu::with('phanCongNhiemVu.baoCao')->get();
        $tasksCompleted = $allTasks->filter(fn ($t) => $t->isCompleted())->count();
        $tasksOverdue = $allTasks->filter(fn ($t) => $t->isOverdue())->count();
        $tasksDueSoon = $allTasks->filter(fn ($t) => $t->isDueSoon())->count();
        $tasksInProgress = $allTasks->filter(fn ($t) => in_array($t->normalizedStatusKey(), ['IN_PROGRESS', 'ASSIGNED'], true))->count();

        $totalTasks = $allTasks->count();
        $completionRate = $totalTasks > 0 ? round(($tasksCompleted / $totalTasks) * 100, 1) : 0;
        $avgTaskProgress = $totalTasks > 0 ? round($allTasks->avg(fn ($t) => $t->currentProgress())) : 0;

        $stats = [
            [
                'id' => 'total_meetings',
                'title' => 'Tổng số phiên họp',
                'value' => str_pad((string) $totalMeetings, 2, '0', STR_PAD_LEFT),
                'description' => "{$inPersonCount} trực tiếp, {$onlineCount} trực tuyến",
                'trend' => 'Khóa IV (2020-2025)',
                'trendType' => 'neutral',
                'statusColor' => 'info',
                'iconName' => 'Calendar',
                'path' => '/meetings',
            ],
            [
                'id' => 'pending_dossiers',
                'title' => 'Hồ sơ trình chờ xử lý',
                'value' => str_pad((string) $pendingDossiersCount, 2, '0', STR_PAD_LEFT),
                'description' => "{$reviewingDossiers} đang thẩm tra, {$revisionDossiers} yêu cầu bổ sung",
                'trend' => 'Cần xử lý trước kỳ họp',
                'trendType' => $pendingDossiersCount > 0 ? 'negative' : 'positive',
                'statusColor' => 'warning',
                'iconName' => 'FileText',
                'path' => '/dossiers',
            ],
            [
                'id' => 'issued_resolutions',
                'title' => 'Nghị quyết Hội đồng trường',
                'value' => str_pad((string) $totalResolutions, 2, '0', STR_PAD_LEFT),
                'description' => "Ban hành: {$issuedResolutions}, Dự thảo: " . max(0, $totalResolutions - $issuedResolutions),
                'trend' => "{$issuedResolutions} nghị quyết đã ký/công bố",
                'trendType' => 'positive',
                'statusColor' => 'info',
                'iconName' => 'ScrollText',
                'path' => '/resolutions',
            ],
            [
                'id' => 'tasks_in_progress',
                'title' => 'Nhiệm vụ đang thực hiện',
                'value' => str_pad((string) $tasksInProgress, 2, '0', STR_PAD_LEFT),
                'description' => $tasksDueSoon > 0 ? "{$tasksDueSoon} nhiệm vụ sắp đến hạn (≤ 3 ngày)" : 'Thuộc các phòng ban và khoa',
                'trend' => "Tiến độ bình quân: {$avgTaskProgress}%",
                'trendType' => $tasksDueSoon > 0 ? 'negative' : 'neutral',
                'statusColor' => $tasksDueSoon > 0 ? 'warning' : 'info',
                'iconName' => 'Clock',
                'path' => '/tasks',
            ],
            [
                'id' => 'tasks_completed',
                'title' => 'Nhiệm vụ hoàn thành',
                'value' => str_pad((string) $tasksCompleted, 2, '0', STR_PAD_LEFT),
                'description' => 'Đã nghiệm thu minh chứng đạt',
                'trend' => "Tỷ lệ hoàn thành: {$completionRate}%",
                'trendType' => 'positive',
                'statusColor' => 'success',
                'iconName' => 'CheckCircle2',
                'path' => '/tasks',
            ],
            [
                'id' => 'tasks_overdue',
                'title' => 'Nhiệm vụ quá hạn',
                'value' => str_pad((string) $tasksOverdue, 2, '0', STR_PAD_LEFT),
                'description' => 'Vượt quá hạn chót giao việc',
                'trend' => $tasksOverdue > 0 ? 'Cần đôn đốc báo cáo gấp' : 'Đúng tiến độ',
                'trendType' => $tasksOverdue > 0 ? 'negative' : 'positive',
                'statusColor' => 'danger',
                'iconName' => 'AlertTriangle',
                'path' => '/tasks',
            ],
        ];

        // 2. Lịch phiên họp sắp tới (Tối đa 5 phiên họp)
        $upcomingMeetings = PhienHop::with(['thamDu', 'chuongTrinhHop'])
            ->orderBy('ThoiGianBatDau', 'desc')
            ->take(5)
            ->get()
            ->map(function (PhienHop $m) {
                return [
                    'id' => (string) $m->MaPhienHop,
                    'title' => $m->TenPhienHop,
                    'date' => $m->ThoiGianBatDau ? date('Y-m-d', strtotime($m->ThoiGianBatDau)) : null,
                    'time' => $m->ThoiGianBatDau ? date('H:i', strtotime($m->ThoiGianBatDau)) : '08:30',
                    'location' => $m->DiaDiem ?: 'Phòng họp Hội đồng trường, Nhà A',
                    'type' => 'Định kỳ',
                    'status' => $m->TrangThai,
                    'attendees_count' => $m->thamDu->count() ?: 15,
                    'agendas_count' => $m->chuongTrinhHop->count() ?: 3,
                ];
            });

        // 3. Hồ sơ trình chờ thẩm tra / xử lý (Tối đa 5 hồ sơ)
        $pendingDossiers = HoSoTrinh::with('donVi')
            ->orderBy('NgayTrinh', 'desc')
            ->take(5)
            ->get()
            ->map(function (HoSoTrinh $d) {
                return [
                    'id' => 'HST-' . str_pad((string) $d->MaHoSo, 4, '0', STR_PAD_LEFT),
                    'dossier_id' => $d->MaHoSo,
                    'title' => $d->TieuDe,
                    'submitter_dept' => $d->donVi?->TenDonVi ?: 'Đơn vị trình',
                    'submitted_date' => $d->NgayTrinh ? date('Y-m-d', strtotime($d->NgayTrinh)) : null,
                    'status' => $d->TrangThai,
                    'field' => $d->LinhVuc ?: 'Tổ chức nhân sự',
                ];
            });

        // 4. Nhiệm vụ cần chú ý / quá hạn (Tối đa 5 nhiệm vụ)
        $urgentTasks = NhiemVu::with(['nghiQuyet', 'phanCongNhiemVu.donVi', 'phanCongNhiemVu.baoCao'])
            ->orderBy('NgayHoanThanh', 'asc')
            ->take(5)
            ->get()
            ->map(function (NhiemVu $nv) {
                $leadAssignment = $nv->phanCongNhiemVu->firstWhere('VaiTroThucHien', 'CHỦ TRÌ')
                    ?: $nv->phanCongNhiemVu->first();
                $isOverdue = $nv->isOverdue();
                $isDueSoon = $nv->isDueSoon();

                return [
                    'id' => (string) $nv->MaNhiemVu,
                    'title' => $nv->TenNhiemVu,
                    'resolution_number' => $nv->nghiQuyet?->SoNghiQuyet ?: 'NQ-HĐT',
                    'resolution_id' => $nv->MaNghiQuyet,
                    'assigned_to' => $leadAssignment?->donVi?->TenDonVi ?: 'Đơn vị thực hiện',
                    'deadline' => $nv->NgayHoanThanh ? $nv->NgayHoanThanh->format('Y-m-d') : null,
                    'progress' => $nv->currentProgress(),
                    'status' => $nv->normalizedStatusKey(),
                    'is_overdue' => $isOverdue,
                    'is_due_soon' => $isDueSoon,
                    'deadline_alert' => $nv->deadlineAlertInfo(),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Lấy dữ liệu tổng quan bảng điều hành thành công.',
            'data' => [
                'stats' => $stats,
                'upcoming_meetings' => $upcomingMeetings,
                'pending_dossiers' => $pendingDossiers,
                'urgent_tasks' => $urgentTasks,
            ],
        ]);
    }
}
