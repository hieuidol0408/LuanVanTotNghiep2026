<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Quản lý Phân rã & Giao Nhiệm vụ (Routes `/tasks/*` - BR-10).
 *
 * Công dụng:
 * - Từ Nghị quyết đã công bố hiệu lực, phân công cho đúng 1 Đơn vị Chủ trì (bắt buộc) và nhiều Đơn vị Phối hợp.
 * - Giới hạn hiển thị (Row-level RBAC): `EXECUTING_UNIT` chỉ xem được nhiệm vụ đơn vị mình được giao.
 */
class NhiemVuWebController extends Controller
{
    /**
     * Danh sách nhiệm vụ phân rã từ Nghị quyết kèm thống kê KPI và bộ lọc (GET /tasks).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'tasks')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Nhiệm vụ phân công.');
        }
        $user = Auth::user();
        $isExecutingUnit = $user && RolePermissions::isTaskScopedUnitRole($user->role);

        $query = NhiemVu::with(['nghiQuyet', 'phanCongNhiemVu.donVi', 'phanCongNhiemVu.baoCao'])
            ->whereHas('nghiQuyet', fn ($q) => $q->fromEndedMeetings());

        // Kiểm soát phân quyền dữ liệu (Row-level RBAC): Đơn vị thực hiện (EXECUTING_UNIT) chỉ xem được nhiệm vụ đơn vị mình được giao
        if ($isExecutingUnit && $user->MaDonVi) {
            $query->whereHas('phanCongNhiemVu', function ($q) use ($user) {
                $q->where('MaDonVi', $user->MaDonVi);
            });
        }

        // Tìm kiếm theo mã nhiệm vụ (#NV-001, #1, 1), tên, nội dung hoặc số nghị quyết
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $taskId = SearchCodeHelper::extractNumericId($search, ['nv']);
            $resolutionId = SearchCodeHelper::extractNumericId($search, ['nq']);

            $query->where(function ($q) use ($search, $taskId, $resolutionId) {
                $q->where('TenNhiemVu', 'like', "%{$search}%")
                    ->orWhere('NoiDung', 'like', "%{$search}%")
                    ->orWhereHas('nghiQuyet', function ($nqQ) use ($search, $resolutionId) {
                        $nqQ->where('SoNghiQuyet', 'like', "%{$search}%")
                            ->orWhere('TrichYeu', 'like', "%{$search}%");

                        if ($resolutionId !== null) {
                            $nqQ->orWhere('MaNghiQuyet', $resolutionId);
                        }
                    });

                if ($taskId !== null) {
                    $q->orWhere('MaNhiemVu', $taskId);
                }
            });
        }

        // Lọc theo Nghị quyết
        if ($request->filled('resolution_id')) {
            $query->where('MaNghiQuyet', $request->resolution_id);
        }

        $today = now()->toDateString();
        $soonLimit = now()->addDays(NhiemVu::DUE_SOON_DAYS)->toDateString();

        // Lọc theo Trạng thái chuẩn hóa (bao gồm cả Sắp đến hạn & Quá hạn)
        if ($request->filled('status')) {
            $status = strtoupper(trim((string) $request->status));
            if ($status === 'COMPLETED') {
                $query->whereIn('TrangThai', NhiemVu::COMPLETED_STATUSES);
            } elseif ($status === 'OVERDUE') {
                $query->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES)
                    ->where(function ($q) use ($today) {
                        $q->whereIn('TrangThai', NhiemVu::OVERDUE_STATUSES)
                            ->orWhere(function ($sub) use ($today) {
                                $sub->whereNotNull('NgayHoanThanh')
                                    ->whereDate('NgayHoanThanh', '<', $today);
                            });
                    });
            } elseif ($status === 'SOON_DUE') {
                $query->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES)
                    ->whereNotNull('NgayHoanThanh')
                    ->whereDate('NgayHoanThanh', '>=', $today)
                    ->whereDate('NgayHoanThanh', '<=', $soonLimit);
            } elseif ($status === 'IN_PROGRESS') {
                $query->whereIn('TrangThai', NhiemVu::IN_PROGRESS_STATUSES);
            } elseif ($status === 'ASSIGNED') {
                $query->whereIn('TrangThai', NhiemVu::ASSIGNED_STATUSES);
            } else {
                $query->where('TrangThai', $request->status);
            }
        }

        // Lọc theo Đơn vị thực hiện
        if ($request->filled('department_id')) {
            $query->whereHas('phanCongNhiemVu', function ($q) use ($request) {
                $q->where('MaDonVi', $request->department_id);
            });
        }

        // Thống kê KPIs chính xác (chỉ tính Nghị quyết thuộc phiên họp đã kết thúc)
        $baseKpiQuery = NhiemVu::query()
            ->whereHas('nghiQuyet', fn ($q) => $q->fromEndedMeetings());
        if ($isExecutingUnit && $user->MaDonVi) {
            $baseKpiQuery->whereHas('phanCongNhiemVu', function ($q) use ($user) {
                $q->where('MaDonVi', $user->MaDonVi);
            });
        }

        $allScopedTasks = (clone $baseKpiQuery)
            ->with(['nghiQuyet', 'phanCongNhiemVu.donVi', 'phanCongNhiemVu.baoCao'])
            ->get();

        $totalTasks = $allScopedTasks->count();
        $completedTasks = $allScopedTasks->filter(fn ($t) => $t->isCompleted())->count();
        $overdueTasksList = $allScopedTasks->filter(fn ($t) => $t->isOverdue())->values();
        $dueSoonTasksList = $allScopedTasks->filter(fn ($t) => $t->isDueSoon())->values();
        $overdueTasks = $overdueTasksList->count();
        $dueSoonTasks = $dueSoonTasksList->count();
        $inProgressTasks = $allScopedTasks->filter(fn ($t) => in_array($t->normalizedStatusKey(), ['IN_PROGRESS', 'ASSIGNED'], true))->count();

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $tasks = $query->orderBy('MaNhiemVu', 'asc')->paginate($perPage)->withQueryString();
        $resolutions = NghiQuyet::availableForTaskAssignment();
        $publishedResolutions = $resolutions;

        $departments = DonVi::orderBy('TenDonVi')->get(['MaDonVi', 'TenDonVi']);
        $assignableDepartments = RolePermissions::assignableDepartments();

        // Tổng hợp tình hình thực hiện theo từng Nghị quyết (chỉ Nghị quyết của phiên họp đã kết thúc)
        $resolutionSummaries = NghiQuyet::fromEndedMeetings()
            ->with([
                'nhiemVu' => function ($q) use ($isExecutingUnit, $user) {
                    if ($isExecutingUnit && $user->MaDonVi) {
                        $q->whereHas('phanCongNhiemVu', fn ($sub) => $sub->where('MaDonVi', $user->MaDonVi));
                    }
                    $q->with(['phanCongNhiemVu.donVi', 'phanCongNhiemVu.baoCao']);
                },
            ])
            ->whereHas('nhiemVu', function ($q) use ($isExecutingUnit, $user) {
                if ($isExecutingUnit && $user->MaDonVi) {
                    $q->whereHas('phanCongNhiemVu', fn ($sub) => $sub->where('MaDonVi', $user->MaDonVi));
                }
            })
            ->orderByDesc('NgayBanHanh')
            ->get()
            ->map(function (NghiQuyet $nq) {
                return array_merge([
                    'resolution' => $nq,
                ], $nq->executionSummary());
            });

        return view('pages.nhiemvu.danhsach', compact(
            'tasks',
            'resolutions',
            'publishedResolutions',
            'departments',
            'assignableDepartments',
            'totalTasks',
            'inProgressTasks',
            'completedTasks',
            'overdueTasks',
            'dueSoonTasks',
            'overdueTasksList',
            'dueSoonTasksList',
            'resolutionSummaries',
            'allScopedTasks'
        ));
    }

    /**
     * Form giao nhiệm vụ mới từ Nghị quyết
     */
    public function create(Request $request): View|RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền giao nhiệm vụ mới.');
        }

        $resolutions = NghiQuyet::availableForTaskAssignment();

        $departments = DonVi::orderBy('TenDonVi')->get(['MaDonVi', 'TenDonVi']);
        $assignableDepartments = RolePermissions::assignableDepartments();
        $selectedResolutionId = $request->query('resolution_id');

        return view('pages.nhiemvu.taomoi', compact('resolutions', 'departments', 'selectedResolutionId'));
    }

    /**
     * Lưu nhiệm vụ mới và phân công đơn vị chủ trì, phối hợp (POST /tasks - BR-10).
     * Công dụng: Validate hạn hoàn thành >= ngày giao, chống trùng `TenNhiemVu`,
     * mở DB Transaction tạo đồng thời bản ghi `nhiem_vu` + 1 đơn vị `CHỦ TRÌ` (bắt buộc) + nhiều đơn vị `PHỐI HỢP`.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền thực hiện thao tác này.');
        }

        $request->validate([
            'MaNghiQuyet' => 'required|exists:nghi_quyet,MaNghiQuyet',
            'TenNhiemVu' => 'required|string|max:255',
            'NoiDung' => 'required|string',
            'NgayGiao' => 'required|date',
            'NgayHoanThanh' => 'required|date|after_or_equal:NgayGiao',
            'TrangThai' => 'nullable|string|in:ASSIGNED,IN_PROGRESS,COMPLETED,OVERDUE,Chưa thực hiện,Đang thực hiện,Đã hoàn thành,Hoàn tất',
            'NgayXacNhanHoanThanh' => 'nullable|date|after_or_equal:NgayGiao',
            'chu_tri_don_vi_id' => 'nullable|exists:don_vi,MaDonVi',
            'chu_tri_nguoi_phu_trach' => 'nullable|required_with:chu_tri_don_vi_id|string|max:255',
            'phoi_hop_don_vi_ids' => 'nullable|array',
            'phoi_hop_don_vi_ids.*' => 'exists:don_vi,MaDonVi',
        ], [
            'MaNghiQuyet.required' => 'Vui lòng chọn Nghị quyết căn cứ.',
            'TenNhiemVu.required' => 'Tên nhiệm vụ không được để trống.',
            'NoiDung.required' => 'Vui lòng nhập mô tả chi tiết nội dung nhiệm vụ.',
            'NgayGiao.required' => 'Vui lòng chọn ngày giao nhiệm vụ.',
            'NgayHoanThanh.required' => 'Vui lòng chọn hạn hoàn thành nhiệm vụ.',
            'NgayHoanThanh.after_or_equal' => 'Hạn hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ.',
            'NgayXacNhanHoanThanh.after_or_equal' => 'Ngày xác nhận hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ.',
            'chu_tri_nguoi_phu_trach.required_with' => 'Vui lòng nhập tên người phụ trách phía đơn vị chủ trì.',
        ]);

        if ($request->filled('chu_tri_don_vi_id') && $request->filled('phoi_hop_don_vi_ids')) {
            $coopIds = array_map('intval', (array) $request->input('phoi_hop_don_vi_ids', []));
            if (in_array((int) $request->input('chu_tri_don_vi_id'), $coopIds, true)) {
                return back()->withInput()->withErrors([
                    'phoi_hop_don_vi_ids' => 'Đơn vị phối hợp không được trùng với Đơn vị chủ trì thực hiện nhiệm vụ.',
                ]);
            }
        }

        $trimmedTaskName = trim((string) $request->TenNhiemVu);
        if (DuplicateNameChecker::exists(NhiemVu::query(), 'TenNhiemVu', $trimmedTaskName)) {
            return DuplicateNameChecker::failWeb(
                'TenNhiemVu',
                "Tên nhiệm vụ \"{$trimmedTaskName}\" đã tồn tại trong hệ thống. Vui lòng đặt tên khác."
            );
        }

        $rawStatus = trim((string) $request->input('TrangThai', 'ASSIGNED'));
        $normalizedStatus = match ($rawStatus) {
            'IN_PROGRESS', 'Đang thực hiện' => 'IN_PROGRESS',
            'COMPLETED', 'Đã hoàn thành', 'Hoàn tất' => 'COMPLETED',
            'OVERDUE' => 'OVERDUE',
            default => 'ASSIGNED',
        };
        $confirmedDate = $request->filled('NgayXacNhanHoanThanh')
            ? $request->input('NgayXacNhanHoanThanh')
            : ($normalizedStatus === 'COMPLETED' ? now()->toDateString() : null);

        DB::beginTransaction();
        try {
            // Tạo bản ghi nhiệm vụ theo đúng lược đồ NHIEM_VU
            $task = NhiemVu::create([
                'MaNghiQuyet' => $request->MaNghiQuyet,
                'TenNhiemVu' => $trimmedTaskName,
                'NoiDung' => $request->input('NoiDung') ?? '',
                'NgayGiao' => $request->NgayGiao,
                'NgayGiaoNhiemVu' => $request->NgayGiao,
                'NgayHoanThanh' => $request->NgayHoanThanh,
                'NgayHoanThanhNhiemVu' => $request->NgayHoanThanh,
                'TrangThai' => $normalizedStatus,
                'NgayXacNhanHoanThanh' => $confirmedDate,
            ]);

            // Nếu có kèm Đơn vị Chủ trì (từ API/test cũ), ghi nhận vào bảng PHAN_CONG_NHIEM_VU
            if ($request->filled('chu_tri_don_vi_id')) {
                PhanCongNhiemVu::create([
                    'MaNhiemVu' => $task->MaNhiemVu,
                    'MaDonVi' => $request->chu_tri_don_vi_id,
                    'VaiTroThucHien' => 'CHỦ TRÌ',
                    'TrangThaiThucHien' => $normalizedStatus === 'COMPLETED' ? 'Hoàn tất' : 'Chưa thực hiện',
                    'TenNguoiPhuTrach' => $request->chu_tri_nguoi_phu_trach,
                ]);
            }

            // Ghi nhận Đơn vị Phối hợp (Nếu có)
            if ($request->filled('phoi_hop_don_vi_ids')) {
                foreach ($request->phoi_hop_don_vi_ids as $coopUnitId) {
                    if ($coopUnitId != $request->chu_tri_don_vi_id) {
                        $contactPerson = $request->input("phoi_hop_nguoi_phu_trach_{$coopUnitId}", 'Đại diện phối hợp');
                        PhanCongNhiemVu::create([
                            'MaNhiemVu' => $task->MaNhiemVu,
                            'MaDonVi' => $coopUnitId,
                            'VaiTroThucHien' => 'PHỐI HỢP',
                            'TrangThaiThucHien' => $normalizedStatus === 'COMPLETED' ? 'Hoàn tất' : 'Chưa thực hiện',
                            'TenNguoiPhuTrach' => $contactPerson ?: 'Đại diện phối hợp',
                        ]);
                    }
                }
            }

            DB::commit();

            return redirect()->route('tasks.show', $task->MaNhiemVu)
                ->with('success', 'Giao nhiệm vụ và phân công đơn vị chủ trì, phối hợp thành công!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Lỗi khi giao nhiệm vụ: ' . $e->getMessage());
        }
    }

    /**
     * Chi tiết nhiệm vụ, tiến độ và lịch sử báo cáo
     */
    public function show(int $id): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'tasks')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Nhiệm vụ phân công.');
        }
        $task = NhiemVu::with([
            'nghiQuyet',
            'phanCongNhiemVu.donVi',
            'phanCongNhiemVu.baoCao.nguoiDung',
            'phanCongNhiemVu.baoCao.taiLieu',
        ])->findOrFail($id);

        $user = Auth::user();
        $isExecutingUnit = $user && RolePermissions::isTaskScopedUnitRole($user->role);

        // Nếu là Đơn vị thực hiện, kiểm tra xem đơn vị này có được phân công nhiệm vụ hay không
        if ($isExecutingUnit && $user->MaDonVi) {
            $isAssigned = $task->phanCongNhiemVu->contains('MaDonVi', $user->MaDonVi);
            if (!$isAssigned) {
                return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền truy cập nhiệm vụ của đơn vị khác.');
            }
        }

        // Tính toán tiến độ thực tế và cảnh báo hạn hoàn thành
        $allReports = $task->phanCongNhiemVu->flatMap->baoCao;
        $currentProgress = $task->currentProgress();
        $deadlineAlert = $task->deadlineAlertInfo();
        $departments = DonVi::orderBy('TenDonVi')->get(['MaDonVi', 'TenDonVi']);
        $assignableDepartments = RolePermissions::assignableDepartments();
        $resolutions = NghiQuyet::availableForTaskAssignment();

        return view('pages.nhiemvu.chitiet', compact('task', 'allReports', 'currentProgress', 'deadlineAlert', 'departments', 'assignableDepartments', 'resolutions'));
    }

    /**
     * Form chỉnh sửa nhiệm vụ
     */
    public function edit(int $id): View|RedirectResponse
    {
        return redirect()->route('tasks.show', ['id' => $id, 'edit' => 1]);
    }

    /**
     * Cập nhật thông tin nhiệm vụ, thời hạn và phân công đơn vị/người thực hiện
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền chỉnh sửa thông tin nhiệm vụ.');
        }

        $task = NhiemVu::with('phanCongNhiemVu')->findOrFail($id);

        $request->validate([
            'MaNghiQuyet' => 'nullable|exists:nghi_quyet,MaNghiQuyet',
            'TenNhiemVu' => 'required|string|max:255',
            'NoiDung' => 'required|string',
            'NgayGiao' => 'required|date',
            'NgayHoanThanh' => 'required|date|after_or_equal:NgayGiao',
            'TrangThai' => 'nullable|string|in:ASSIGNED,IN_PROGRESS,COMPLETED,OVERDUE',
            'NgayXacNhanHoanThanh' => 'nullable|date|after_or_equal:NgayGiao',
            'TienDo' => 'nullable|integer|min:0|max:100',
            'NoiDungTienDo' => 'nullable|string|max:1000',
            'chu_tri_don_vi_id' => 'nullable|exists:don_vi,MaDonVi',
            'chu_tri_nguoi_phu_trach' => 'nullable|string|max:255',
            'phoi_hop_don_vi_ids' => 'nullable|array',
            'phoi_hop_don_vi_ids.*' => 'exists:don_vi,MaDonVi',
        ], [
            'NoiDung.required' => 'Vui lòng nhập mô tả chi tiết nội dung nhiệm vụ.',
        ]);

        $effectiveLeadUnitId = $request->filled('chu_tri_don_vi_id')
            ? (int) $request->input('chu_tri_don_vi_id')
            : (int) ($task->phanCongNhiemVu->firstWhere('VaiTroThucHien', 'CHỦ TRÌ')?->MaDonVi ?? 0);

        if ($effectiveLeadUnitId > 0 && $request->filled('phoi_hop_don_vi_ids')) {
            $coopIds = array_map('intval', (array) $request->input('phoi_hop_don_vi_ids', []));
            if (in_array($effectiveLeadUnitId, $coopIds, true)) {
                return back()->withInput()->withErrors([
                    'phoi_hop_don_vi_ids' => 'Đơn vị phối hợp không được trùng với Đơn vị chủ trì thực hiện nhiệm vụ.',
                ]);
            }
        }

        $canAdjustProgressAndStatus = in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'], true);
        $oldProgress = $task->currentProgress();
        $wasCompleted = $task->isCompleted();
        // [BR-10] Không cho phép HĐT tự kéo/ghi đè % tiến độ trực tiếp khi sửa nhiệm vụ;
        // % tiến độ chỉ được cập nhật qua báo cáo của Đơn vị chủ trì hoặc khi chốt hoàn thành (100%).
        $requestedProgress = null;

        $fallbackStatus = match ($task->normalizedStatusKey()) {
            'COMPLETED' => 'COMPLETED',
            'ASSIGNED' => 'ASSIGNED',
            'OVERDUE' => 'OVERDUE',
            default => 'IN_PROGRESS',
        };
        $targetStatus = ($canAdjustProgressAndStatus && $request->filled('TrangThai'))
            ? $request->input('TrangThai')
            : $fallbackStatus;

        if ($canAdjustProgressAndStatus && $requestedProgress !== null) {
            if ($requestedProgress === 100) {
                $targetStatus = 'COMPLETED';
            } elseif ($wasCompleted && $requestedProgress < 100 && $targetStatus === 'COMPLETED') {
                $targetStatus = $requestedProgress > 0 ? 'IN_PROGRESS' : 'ASSIGNED';
            } elseif ($requestedProgress > 0 && $targetStatus === 'ASSIGNED') {
                $targetStatus = 'IN_PROGRESS';
            }
        }

        $isCompleted = $targetStatus === 'COMPLETED';
        $normalizedStatus = $targetStatus;
        $effectiveProgress = ! $canAdjustProgressAndStatus
            ? null
            : ($isCompleted
                ? 100
                : ($requestedProgress !== null
                    ? $requestedProgress
                    : ($targetStatus === 'ASSIGNED' && $wasCompleted ? 0 : null)));

        DB::transaction(function () use ($request, $user, $task, $normalizedStatus, $isCompleted, $effectiveProgress, $oldProgress, $canAdjustProgressAndStatus) {
            $confirmedDate = $canAdjustProgressAndStatus
                ? ($request->filled('NgayXacNhanHoanThanh')
                    ? $request->input('NgayXacNhanHoanThanh')
                    : ($isCompleted ? ($task->NgayXacNhanHoanThanh ?? now()->toDateString()) : null))
                : $task->NgayXacNhanHoanThanh;

            $task->update([
                'MaNghiQuyet' => $request->filled('MaNghiQuyet') ? $request->MaNghiQuyet : $task->MaNghiQuyet,
                'TenNhiemVu' => $request->TenNhiemVu,
                'NoiDung' => $request->input('NoiDung') ?? ($task->NoiDung ?? ''),
                'NgayGiao' => $request->NgayGiao,
                'NgayGiaoNhiemVu' => $request->NgayGiao,
                'NgayHoanThanh' => $request->NgayHoanThanh,
                'NgayHoanThanhNhiemVu' => $request->NgayHoanThanh,
                'TrangThai' => $normalizedStatus,
                'NgayXacNhanHoanThanh' => $confirmedDate,
            ]);

            if ($request->filled('chu_tri_don_vi_id')) {
                $lead = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'CHỦ TRÌ')->first();
                $personInCharge = trim((string) $request->input('chu_tri_nguoi_phu_trach')) ?: ($lead?->TenNguoiPhuTrach ?? 'Trưởng đơn vị');
                if ($lead) {
                    $lead->update([
                        'MaDonVi' => $request->chu_tri_don_vi_id,
                        'TenNguoiPhuTrach' => $personInCharge,
                        'TrangThaiThucHien' => $isCompleted ? 'Hoàn tất' : $lead->TrangThaiThucHien,
                    ]);
                } else {
                    PhanCongNhiemVu::create([
                        'MaNhiemVu' => $task->MaNhiemVu,
                        'MaDonVi' => $request->chu_tri_don_vi_id,
                        'VaiTroThucHien' => 'CHỦ TRÌ',
                        'TrangThaiThucHien' => $isCompleted ? 'Hoàn tất' : 'Chưa thực hiện',
                        'TenNguoiPhuTrach' => $personInCharge,
                    ]);
                }

                // Đồng bộ đơn vị phối hợp nếu form có gửi trường đánh dấu
                if ($request->has('sync_cooperating_units')) {
                    $newCoopIds = collect($request->input('phoi_hop_don_vi_ids', []))
                        ->map(fn ($v) => (int) $v)
                        ->filter(fn ($v) => $v > 0 && $v !== (int) $request->chu_tri_don_vi_id)
                        ->unique()
                        ->values();

                    $existingCoops = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'PHỐI HỢP')->get();
                    foreach ($existingCoops as $coop) {
                        if (! $newCoopIds->contains((int) $coop->MaDonVi) && $coop->baoCao()->count() === 0) {
                            $coop->delete();
                        }
                    }

                    $keptUnitIds = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'PHỐI HỢP')->pluck('MaDonVi')->map(fn ($v) => (int) $v);
                    foreach ($newCoopIds as $coopId) {
                        if (! $keptUnitIds->contains($coopId)) {
                            PhanCongNhiemVu::create([
                                'MaNhiemVu' => $task->MaNhiemVu,
                                'MaDonVi' => $coopId,
                                'VaiTroThucHien' => 'PHỐI HỢP',
                                'TrangThaiThucHien' => $isCompleted ? 'Hoàn tất' : 'Chưa thực hiện',
                                'TenNguoiPhuTrach' => 'Đại diện phối hợp',
                            ]);
                        }
                    }
                }
            } elseif ($request->filled('chu_tri_nguoi_phu_trach')) {
                $task->phanCongNhiemVu()->where('VaiTroThucHien', 'CHỦ TRÌ')->update([
                    'TenNguoiPhuTrach' => trim((string) $request->chu_tri_nguoi_phu_trach),
                ]);
            }

            if ($canAdjustProgressAndStatus && ($isCompleted || ($effectiveProgress !== null && ($effectiveProgress !== $oldProgress || $request->filled('NoiDungTienDo'))))) {
                $syncTarget = $effectiveProgress ?? 100;
                $task->fresh(['phanCongNhiemVu'])->syncProgressWithReports(
                    $syncTarget,
                    $user?->MaNguoiDung,
                    $request->input('NoiDungTienDo'),
                    null,
                    $effectiveProgress !== $oldProgress
                );
            }
        });

        return redirect()->route('tasks.show', $task->MaNhiemVu)->with('success', 'Cập nhật thông tin nhiệm vụ thành công!');
    }

    /**
     * Xác nhận hoàn thành nhiệm vụ trực tiếp (POST /tasks/{id}/complete).
     */
    public function complete(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        if ($user && ! in_array($user->role, ['SECRETARY', 'CHAIR', 'ADMIN'], true)) {
            return redirect()->route('tasks.show', $id)->with('error', 'Chỉ Chủ tịch hoặc Thư ký Hội đồng trường mới có quyền xác nhận hoàn thành nhiệm vụ.');
        }

        $task = NhiemVu::findOrFail($id);

        $rules = [
            'NgayXacNhanHoanThanh' => 'nullable|date',
        ];
        $messages = [
            'NgayXacNhanHoanThanh.date' => 'Ngày xác nhận hoàn thành không đúng định dạng.',
        ];
        if ($task->NgayGiao) {
            $ngayGiaoIso = \Carbon\Carbon::parse($task->NgayGiao)->toDateString();
            $ngayGiaoLabel = \Carbon\Carbon::parse($task->NgayGiao)->format('d/m/Y');
            $rules['NgayXacNhanHoanThanh'] .= '|after_or_equal:' . $ngayGiaoIso;
            $messages['NgayXacNhanHoanThanh.after_or_equal'] = "Ngày xác nhận hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ ({$ngayGiaoLabel}).";
        }

        $validated = $request->validate($rules, $messages);
        $confirmDate = ! empty($validated['NgayXacNhanHoanThanh'])
            ? \Carbon\Carbon::parse($validated['NgayXacNhanHoanThanh'])->toDateString()
            : now()->toDateString();
        $confirmDateLabel = \Carbon\Carbon::parse($confirmDate)->format('d/m/Y');

        DB::transaction(function () use ($task, $user, $confirmDate) {
            $task->update([
                'TrangThai' => 'COMPLETED',
                'NgayXacNhanHoanThanh' => $confirmDate,
            ]);

            $task->fresh(['phanCongNhiemVu'])->syncProgressWithReports(
                100,
                $user?->MaNguoiDung,
                null,
                'Xác nhận hoàn thành 100% nhiệm vụ.',
                false,
                $confirmDate
            );
        });

        return redirect()->route('tasks.show', $task->MaNhiemVu)
            ->with('success', 'Đã xác nhận hoàn thành nhiệm vụ #NV-' . str_pad((string) $task->MaNhiemVu, 3, '0', STR_PAD_LEFT) . " (Ngày xác nhận: {$confirmDateLabel})!");
    }

    /**
     * Ẩn nhiệm vụ (Soft Delete - Không xóa cứng khỏi CSDL)
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = Auth::user();
        if ($user && !in_array($user->role, ['SECRETARY', 'CHAIR', 'ADMIN', 'RECTOR_OFFICE'])) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền ẩn nhiệm vụ.');
        }

        $task = NhiemVu::findOrFail($id);

        DB::beginTransaction();
        try {
            foreach ($task->phanCongNhiemVu as $pc) {
                $pc->update(['TrangThaiThucHien' => 'Đã ẩn']);
                $pc->delete();
            }
            $task->update(['TrangThai' => 'Đã ẩn']);
            $task->delete();
            DB::commit();

            return redirect()->route('tasks.index')->with('success', 'Đã ẩn nhiệm vụ #' . $id . ' khỏi giao diện (Soft Delete).');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Lỗi khi ẩn nhiệm vụ: ' . $e->getMessage());
        }
    }

    /**
     * Trang quản lý & phân công đơn vị thực hiện nhiệm vụ theo bảng `phan_cong_nhiem_vu` (GET /tasks/assignments).
     */
    public function assignments(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'tasks')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Phân công nhiệm vụ.');
        }

        $user = Auth::user();
        $role = RolePermissions::currentRole();
        $isExecutingUnit = RolePermissions::isTaskScopedUnitRole($role);
        $canManageAssignments = in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true);

        $tasksQuery = NhiemVu::with(['nghiQuyet', 'phanCongNhiemVu'])
            ->whereHas('nghiQuyet', fn ($q) => $q->fromEndedMeetings())
            ->orderBy('MaNhiemVu', 'asc');
        if ($isExecutingUnit && $user?->MaDonVi) {
            $tasksQuery->whereHas('phanCongNhiemVu', fn ($q) => $q->where('MaDonVi', $user->MaDonVi));
        }
        $tasks = $tasksQuery->get();

        $departments = DonVi::orderBy('TenDonVi')->get(['MaDonVi', 'TenDonVi']);
        $assignableDepartments = RolePermissions::assignableDepartments();

        $selectedTaskId = $request->filled('task_id') ? (int) $request->input('task_id') : null;
        $selectedTask = $selectedTaskId ? $tasks->firstWhere('MaNhiemVu', $selectedTaskId) : null;

        $query = PhanCongNhiemVu::with(['nhiemVu.nghiQuyet', 'donVi', 'baoCao'])
            ->whereHas('nhiemVu.nghiQuyet', fn ($q) => $q->fromEndedMeetings());

        if ($isExecutingUnit && $user?->MaDonVi) {
            $query->where('MaDonVi', $user->MaDonVi);
        }

        if ($selectedTaskId) {
            $query->where('MaNhiemVu', $selectedTaskId);
        }

        if ($donViId = $request->input('don_vi_id')) {
            if ($donViId !== 'ALL') {
                $query->where('MaDonVi', (int) $donViId);
            }
        }

        if ($roleFilter = $request->input('role_filter')) {
            if ($roleFilter === 'LEAD') {
                $query->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì']);
            } elseif ($roleFilter === 'COOP') {
                $query->whereIn('VaiTroThucHien', ['PHỐI HỢP', 'Đơn vị phối hợp']);
            }
        }

        if ($search = trim((string) $request->input('search'))) {
            $assignId = SearchCodeHelper::extractNumericId($search, ['pc']);
            $taskIdSearch = SearchCodeHelper::extractNumericId($search, ['nv']);

            $query->where(function ($q) use ($search, $assignId, $taskIdSearch) {
                $q->where('TenNguoiPhuTrach', 'like', "%{$search}%")
                    ->orWhereHas('nhiemVu', fn ($tq) => $tq->where('TenNhiemVu', 'like', "%{$search}%"))
                    ->orWhereHas('donVi', fn ($dq) => $dq->where('TenDonVi', 'like', "%{$search}%"));

                if ($assignId !== null) {
                    $q->orWhere('MaPhanCong', $assignId);
                }
                if ($taskIdSearch !== null) {
                    $q->orWhere('MaNhiemVu', $taskIdSearch);
                }
            });
        }

        $assignments = $query->orderBy('MaPhanCong', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('pages.nhiemvu.phancong', compact(
            'assignments',
            'tasks',
            'departments',
            'assignableDepartments',
            'selectedTaskId',
            'selectedTask',
            'canManageAssignments'
        ));
    }

    /**
     * Form Phân công nhiệm vụ riêng theo bảng `phan_cong_nhiem_vu` (POST /tasks/assignments).
     */
    public function storeAssignment(Request $request): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền phân công đơn vị thực hiện nhiệm vụ.');
        }

        $validated = $request->validate([
            'MaNhiemVu' => ['required', 'integer', 'exists:nhiem_vu,MaNhiemVu'],
            'MaDonVi' => ['required', 'integer', 'exists:don_vi,MaDonVi'],
            'VaiTroThucHien' => ['required', 'string', 'in:Đơn vị chủ trì,Đơn vị phối hợp,CHỦ TRÌ,PHỐI HỢP'],
            'TenNguoiPhuTrach' => ['required', 'string', 'max:255'],
            'TrangThaiThucHien' => ['nullable', 'string', 'in:Chưa thực hiện,Đang thực hiện,Hoàn tất'],
        ], [
            'MaNhiemVu.required' => 'Vui lòng chọn nhiệm vụ cần phân công.',
            'MaDonVi.required' => 'Vui lòng chọn đơn vị thực hiện.',
            'VaiTroThucHien.required' => 'Vui lòng chọn vai trò thực hiện.',
            'TenNguoiPhuTrach.required' => 'Vui lòng nhập tên người phụ trách.',
        ]);

        $targetTask = NhiemVu::findOrFail($validated['MaNhiemVu']);
        if ($targetTask->isCompleted()) {
            return back()
                ->withInput()
                ->with('error', 'Nhiệm vụ này đã hoàn thành, không thể phân công thêm đơn vị thực hiện.');
        }

        $normalizedRole = in_array(mb_strtoupper($validated['VaiTroThucHien'], 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true)
            ? 'CHỦ TRÌ'
            : 'PHỐI HỢP';

        if ($normalizedRole === 'PHỐI HỢP') {
            $isCurrentLead = PhanCongNhiemVu::where('MaNhiemVu', $validated['MaNhiemVu'])
                ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
                ->where('MaDonVi', $validated['MaDonVi'])
                ->exists();
            if ($isCurrentLead) {
                return back()
                    ->withInput()
                    ->withErrors(['MaDonVi' => 'Đơn vị này đã là Đơn vị Chủ trì của nhiệm vụ, không được phân công trùng làm Đơn vị Phối hợp.'])
                    ->with('error', 'Đơn vị phối hợp không được trùng với Đơn vị chủ trì thực hiện nhiệm vụ.');
            }
        }

        DB::transaction(function () use ($validated, $normalizedRole) {
            // Nếu gán đơn vị chủ trì mới và đã có đơn vị chủ trì khác, chuyển chủ trì cũ thành phối hợp hoặc cập nhật đúng đơn vị
            if ($normalizedRole === 'CHỦ TRÌ') {
                PhanCongNhiemVu::where('MaNhiemVu', $validated['MaNhiemVu'])
                    ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
                    ->where('MaDonVi', '!=', $validated['MaDonVi'])
                    ->update(['VaiTroThucHien' => 'PHỐI HỢP']);
            }

            $existing = PhanCongNhiemVu::where('MaNhiemVu', $validated['MaNhiemVu'])
                ->where('MaDonVi', $validated['MaDonVi'])
                ->first();

            if ($existing) {
                $existing->update([
                    'VaiTroThucHien' => $normalizedRole,
                    'TenNguoiPhuTrach' => trim($validated['TenNguoiPhuTrach']),
                    'TrangThaiThucHien' => $validated['TrangThaiThucHien'] ?? $existing->TrangThaiThucHien,
                ]);
            } else {
                PhanCongNhiemVu::create([
                    'MaNhiemVu' => $validated['MaNhiemVu'],
                    'MaDonVi' => $validated['MaDonVi'],
                    'VaiTroThucHien' => $normalizedRole,
                    'TrangThaiThucHien' => $validated['TrangThaiThucHien'] ?? 'Chưa thực hiện',
                    'TenNguoiPhuTrach' => trim($validated['TenNguoiPhuTrach']),
                ]);
            }
        });

        return redirect()->route('tasks.assignments.index', ['task_id' => $validated['MaNhiemVu']])
            ->with('success', 'Đã lưu phân công đơn vị thực hiện nhiệm vụ thành công!');
    }

    /**
     * Cập nhật trực tiếp một bản ghi phân công đơn vị (`phan_cong_nhiem_vu` — PUT /tasks/assignments/{assignmentId}).
     */
    public function updateAssignment(Request $request, int $assignmentId): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return redirect()->route('tasks.index')->with('error', 'Bạn không có quyền cập nhật phân công đơn vị thực hiện nhiệm vụ.');
        }

        $assignment = PhanCongNhiemVu::with('nhiemVu')->findOrFail($assignmentId);
        if ($assignment->nhiemVu?->isCompleted()) {
            return back()->with('error', 'Nhiệm vụ này đã hoàn thành, không thể chỉnh sửa phân công đơn vị.');
        }

        $validated = $request->validate([
            'MaNhiemVu' => ['required', 'integer', 'exists:nhiem_vu,MaNhiemVu'],
            'MaDonVi' => ['required', 'integer', 'exists:don_vi,MaDonVi'],
            'VaiTroThucHien' => ['required', 'string', 'in:Đơn vị chủ trì,Đơn vị phối hợp,CHỦ TRÌ,PHỐI HỢP'],
            'TenNguoiPhuTrach' => ['required', 'string', 'max:255'],
            'TrangThaiThucHien' => ['required', 'string', 'in:Chưa thực hiện,Đang thực hiện,Hoàn tất'],
        ], [
            'MaNhiemVu.required' => 'Vui lòng chọn nhiệm vụ.',
            'MaDonVi.required' => 'Vui lòng chọn đơn vị thực hiện.',
            'VaiTroThucHien.required' => 'Vui lòng chọn vai trò thực hiện.',
            'TenNguoiPhuTrach.required' => 'Vui lòng nhập tên người phụ trách.',
            'TrangThaiThucHien.required' => 'Vui lòng chọn trạng thái thực hiện.',
        ]);

        $targetTask = NhiemVu::findOrFail($validated['MaNhiemVu']);
        if ($targetTask->isCompleted()) {
            return back()
                ->withInput()
                ->with('error', 'Không thể chuyển phân công sang nhiệm vụ đã hoàn thành.');
        }

        $normalizedRole = in_array(mb_strtoupper($validated['VaiTroThucHien'], 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true)
            ? 'CHỦ TRÌ'
            : 'PHỐI HỢP';

        // Chống trùng đơn vị với một bản ghi phân công khác của cùng nhiệm vụ
        $duplicate = PhanCongNhiemVu::where('MaNhiemVu', $validated['MaNhiemVu'])
            ->where('MaDonVi', $validated['MaDonVi'])
            ->where('MaPhanCong', '!=', $assignment->MaPhanCong)
            ->exists();
        if ($duplicate) {
            return back()
                ->withInput()
                ->withErrors(['MaDonVi' => 'Đơn vị này đã được phân công trong nhiệm vụ đã chọn (không thể trùng lặp).'])
                ->with('error', 'Đơn vị này đã được phân công trong nhiệm vụ đã chọn.');
        }

        // Không cho phép hạ cấp Đơn vị chủ trì duy nhất xuống Phối hợp (BR-10)
        $wasLead = in_array(mb_strtoupper((string) $assignment->VaiTroThucHien, 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true);
        if ($wasLead && $normalizedRole === 'PHỐI HỢP') {
            $hasOtherLead = PhanCongNhiemVu::where('MaNhiemVu', $assignment->MaNhiemVu)
                ->where('MaPhanCong', '!=', $assignment->MaPhanCong)
                ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
                ->exists();
            if (! $hasOtherLead) {
                return back()
                    ->withInput()
                    ->with('error', 'Không thể đổi Đơn vị chủ trì duy nhất sang Phối hợp (BR-10 bắt buộc mỗi nhiệm vụ có 1 Đơn vị chủ trì).');
            }
        }

        DB::transaction(function () use ($assignment, $validated, $normalizedRole) {
            if ($normalizedRole === 'CHỦ TRÌ') {
                PhanCongNhiemVu::where('MaNhiemVu', $validated['MaNhiemVu'])
                    ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
                    ->where('MaPhanCong', '!=', $assignment->MaPhanCong)
                    ->update(['VaiTroThucHien' => 'PHỐI HỢP']);
            }

            $assignment->update([
                'MaNhiemVu' => $validated['MaNhiemVu'],
                'MaDonVi' => $validated['MaDonVi'],
                'VaiTroThucHien' => $normalizedRole,
                'TrangThaiThucHien' => $validated['TrangThaiThucHien'],
                'TenNguoiPhuTrach' => trim($validated['TenNguoiPhuTrach']),
            ]);
        });

        return redirect()->route('tasks.assignments.index', array_filter(['task_id' => $request->input('filter_task_id', $validated['MaNhiemVu'])]))
            ->with('success', "Đã cập nhật phân công #PC-{$assignment->MaPhanCong} thành công!");
    }

    /**
     * Gỡ phân công đơn vị phối hợp chưa phát sinh báo cáo tiến độ (DELETE /tasks/assignments/{assignmentId}).
     */
    public function destroyAssignment(Request $request, int $assignmentId): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true)) {
            return back()->with('error', 'Bạn không có quyền gỡ phân công nhiệm vụ.');
        }

        $assignment = PhanCongNhiemVu::with('nhiemVu')->withCount('baoCao')->findOrFail($assignmentId);
        if ($assignment->nhiemVu?->isCompleted()) {
            return back()->with('error', 'Nhiệm vụ này đã hoàn thành, không thể gỡ phân công đơn vị.');
        }
        if (in_array(mb_strtoupper($assignment->VaiTroThucHien, 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true)) {
            return back()->with('error', 'Không thể gỡ Đơn vị chủ trì (BR-10 bắt buộc mỗi nhiệm vụ có 1 đơn vị chủ trì).');
        }
        if ($assignment->bao_cao_count > 0) {
            return back()->with('error', 'Không thể gỡ phân công đã phát sinh báo cáo tiến độ.');
        }

        $taskId = $assignment->MaNhiemVu;
        $assignment->delete();

        if ($request->input('redirect_to') === 'assignments' || str_contains((string) url()->previous(), '/tasks/assignments')) {
            return redirect()->route('tasks.assignments.index', array_filter(['task_id' => $request->input('task_id')]))
                ->with('success', 'Đã gỡ phân công đơn vị phối hợp khỏi nhiệm vụ.');
        }

        return redirect()->route('tasks.show', $taskId)
            ->with('success', 'Đã gỡ phân công đơn vị phối hợp khỏi nhiệm vụ.');
    }
}
