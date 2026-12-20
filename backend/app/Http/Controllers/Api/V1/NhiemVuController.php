<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BaoCao;
use App\Models\DonVi;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Models\TaiLieu;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API Controller Nhiệm vụ phân rã & Tiến độ (`/api/v1/tasks/*`).
 * Công dụng: Tạo nhiệm vụ (bắt buộc có đơn vị chủ trì - BR-10), nộp log tiến độ (`submitProgressLog`) và phê duyệt tiến độ (`reviewProgressLog`).
 */
class NhiemVuController extends Controller
{
    /**
     * Danh sách Nhiệm vụ phân rã từ Nghị quyết
     * GET /api/v1/tasks
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = NhiemVu::with([
            'nghiQuyet',
            'phanCongNhiemVu.donVi',
            'phanCongNhiemVu.baoCao',
        ]);

        if ($user && $user->role === 'EXECUTING_UNIT' && $user->MaDonVi) {
            $query->whereHas('phanCongNhiemVu', fn ($q) => $q->where('MaDonVi', $user->MaDonVi));
        }

        // Tìm kiếm theo mã (#NV-...), tên, nội dung nhiệm vụ hoặc số nghị quyết
        if ($search = trim((string) $request->query('search'))) {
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

        // Lọc theo đơn vị (chủ trì hoặc phối hợp)
        if ($departmentId = $request->query('department_id')) {
            if ($departmentId !== 'ALL') {
                $query->whereHas('phanCongNhiemVu', function ($pcQ) use ($departmentId) {
                    $pcQ->where('MaDonVi', $departmentId);
                });
            }
        }

        // Lọc theo Nghị quyết
        if ($resolutionId = $request->query('resolution_id')) {
            if ($resolutionId !== 'ALL') {
                $query->where('MaNghiQuyet', $resolutionId);
            }
        }

        $today = now()->toDateString();
        $soonLimit = now()->addDays(NhiemVu::DUE_SOON_DAYS)->toDateString();

        // Lọc theo trạng thái (bao gồm Sắp đến hạn SOON_DUE & Quá hạn OVERDUE)
        if ($status = $request->query('status')) {
            $statusUpper = strtoupper(trim((string) $status));
            if ($statusUpper !== 'ALL') {
                if ($statusUpper === 'COMPLETED') {
                    $query->whereIn('TrangThai', NhiemVu::COMPLETED_STATUSES);
                } elseif ($statusUpper === 'OVERDUE') {
                    $query->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES)
                        ->where(function ($q) use ($today) {
                            $q->whereIn('TrangThai', NhiemVu::OVERDUE_STATUSES)
                                ->orWhereDate('NgayHoanThanh', '<', $today);
                        });
                } elseif ($statusUpper === 'SOON_DUE') {
                    $query->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES)
                        ->whereNotNull('NgayHoanThanh')
                        ->whereDate('NgayHoanThanh', '>=', $today)
                        ->whereDate('NgayHoanThanh', '<=', $soonLimit);
                } elseif ($statusUpper === 'IN_PROGRESS') {
                    $query->whereIn('TrangThai', NhiemVu::IN_PROGRESS_STATUSES);
                } elseif ($statusUpper === 'ASSIGNED') {
                    $query->whereIn('TrangThai', NhiemVu::ASSIGNED_STATUSES);
                } else {
                    $query->where('TrangThai', $status);
                }
            }
        }

        // Lọc theo quá hạn
        if ($request->boolean('is_overdue')) {
            $query->whereNotIn('TrangThai', NhiemVu::COMPLETED_STATUSES)
                ->whereDate('NgayHoanThanh', '<', $today);
        }

        $perPage = (int) $request->query('perPage', 10);
        $page = (int) $request->query('page', 1);

        $paginator = $query->orderBy('NgayGiao', 'desc')
            ->orderBy('MaNhiemVu', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $items = collect($paginator->items())->map(fn (NhiemVu $nv) => $this->formatTaskSummary($nv));

        // Thống kê KPI chính xác theo phạm vi user
        $kpiQuery = NhiemVu::with('phanCongNhiemVu.baoCao');
        if ($user && $user->role === 'EXECUTING_UNIT' && $user->MaDonVi) {
            $kpiQuery->whereHas('phanCongNhiemVu', fn ($q) => $q->where('MaDonVi', $user->MaDonVi));
        }
        $allScoped = $kpiQuery->get();
        $kpiSummary = [
            'total' => $allScoped->count(),
            'completed' => $allScoped->filter(fn ($t) => $t->isCompleted())->count(),
            'overdue' => $allScoped->filter(fn ($t) => $t->isOverdue())->count(),
            'due_soon' => $allScoped->filter(fn ($t) => $t->isDueSoon())->count(),
            'in_progress' => $allScoped->filter(fn ($t) => in_array($t->normalizedStatusKey(), ['IN_PROGRESS', 'ASSIGNED'], true))->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách Nhiệm vụ thành công.',
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'total_pages' => $paginator->lastPage(),
                'kpi' => $kpiSummary,
            ],
            'errors' => null,
        ]);
    }

    /**
     * Tách nhiệm vụ mới từ Nghị quyết
     * POST /api/v1/tasks
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user?->role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền phân rã hoặc gán nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        if (! $request->filled('start_date')) {
            $request->merge(['start_date' => now()->toDateString()]);
        }

        $validated = $request->validate([
            'resolution_id' => ['required', 'integer', 'exists:nghi_quyet,MaNghiQuyet'],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'content' => ['required', 'string'],
            'lead_department_id' => ['required', 'integer', 'exists:don_vi,MaDonVi'],
            'coordinating_department_ids' => ['nullable', 'array'],
            'coordinating_department_ids.*' => ['integer', 'exists:don_vi,MaDonVi'],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
            'person_in_charge' => ['nullable', 'string', 'max:255'],
        ], [
            'resolution_id.required' => 'Vui lòng chọn Nghị quyết gốc để phân rã nhiệm vụ.',
            'title.required' => 'Vui lòng nhập tên đầu việc nhiệm vụ.',
            'lead_department_id.required' => 'Vui lòng chọn đơn vị chủ trì thực hiện.',
            'due_date.required' => 'Vui lòng chọn hạn chót hoàn thành nhiệm vụ.',
            'due_date.after_or_equal' => 'Hạn hoàn thành phải sau hoặc bằng ngày bắt đầu.',
        ]);

        $trimmedTitle = trim($validated['title']);
        if (\App\Support\DuplicateNameChecker::exists(NhiemVu::query(), 'TenNhiemVu', $trimmedTitle)) {
            \App\Support\DuplicateNameChecker::failApi(
                'title',
                "Tên nhiệm vụ \"{$trimmedTitle}\" đã tồn tại trong hệ thống."
            );
        }

        $task = DB::transaction(function () use ($validated, $trimmedTitle) {
            $startDate = $validated['start_date'] ?? now()->toDateString();

            $nv = NhiemVu::create([
                'TenNhiemVu' => $trimmedTitle,
                'NoiDung' => $validated['content'],
                'NgayGiao' => $startDate,
                'NgayHoanThanh' => $validated['due_date'],
                'TrangThai' => 'ASSIGNED',
                'MaNghiQuyet' => $validated['resolution_id'],
            ]);

            // [BR-10] Gán đơn vị chủ trì (Bắt buộc ghi nhận TenNguoiPhuTrach)
            PhanCongNhiemVu::create([
                'VaiTroThucHien' => 'CHỦ TRÌ',
                'TrangThaiThucHien' => 'Chưa thực hiện',
                'TenNguoiPhuTrach' => $validated['person_in_charge'] ?? 'Trưởng đơn vị', // [BR-10] NOT NULL
                'MaNhiemVu' => $nv->MaNhiemVu,
                'MaDonVi' => $validated['lead_department_id'],
            ]);

            // Gán các đơn vị phối hợp (nếu có)
            if (! empty($validated['coordinating_department_ids'])) {
                foreach ($validated['coordinating_department_ids'] as $deptId) {
                    if ($deptId != $validated['lead_department_id']) {
                        PhanCongNhiemVu::create([
                            'VaiTroThucHien' => 'PHỐI HỢP',
                            'TrangThaiThucHien' => 'Chưa thực hiện',
                            'TenNguoiPhuTrach' => 'Đại diện phối hợp', // [BR-10] NOT NULL
                            'MaNhiemVu' => $nv->MaNhiemVu,
                            'MaDonVi' => $deptId,
                        ]);
                    }
                }
            }

            return $nv;
        });

        return response()->json([
            'success' => true,
            'message' => 'Phân rã nhiệm vụ thành công.',
            'data' => $this->formatTaskDetail($task->fresh([
                'nghiQuyet',
                'phanCongNhiemVu.donVi',
                'phanCongNhiemVu.baoCao',
            ])),
            'errors' => null,
        ], 201);
    }

    /**
     * Chi tiết Nhiệm vụ kèm nhật ký tiến độ & minh chứng
     * GET /api/v1/tasks/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $task = NhiemVu::with([
            'nghiQuyet.phienHop',
            'phanCongNhiemVu.donVi',
            'phanCongNhiemVu.baoCao.nguoiDung',
            'phanCongNhiemVu.baoCao.taiLieu',
        ])->find($id);

        if (! $task) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy Nhiệm vụ yêu cầu.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết Nhiệm vụ thành công.',
            'data' => $this->formatTaskDetail($task),
            'errors' => null,
        ]);
    }

    /**
     * Cập nhật thông tin phân công Nhiệm vụ
     * PUT /api/v1/tasks/{id}
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user?->role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền điều chỉnh phân công nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $task = NhiemVu::find($id);
        if (! $task) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy Nhiệm vụ để điều chỉnh.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $validated = $request->validate([
            'resolution_id' => ['sometimes', 'required', 'integer', 'exists:nghi_quyet,MaNghiQuyet'],
            'title' => ['sometimes', 'required', 'string', 'min:5', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'start_date' => ['sometimes', 'required', 'date'],
            'due_date' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'required', 'string', 'in:ASSIGNED,IN_PROGRESS,COMPLETED,OVERDUE'],
            'progress_percentage' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'progress_note' => ['nullable', 'string', 'max:1000'],
            'lead_department_id' => ['sometimes', 'required', 'integer', 'exists:don_vi,MaDonVi'],
            'person_in_charge' => ['nullable', 'string', 'max:255'],
            'coordinating_department_ids' => ['nullable', 'array'],
            'coordinating_department_ids.*' => ['integer', 'exists:don_vi,MaDonVi'],
        ]);

        $oldProgress = $task->currentProgress();
        $wasCompleted = $task->isCompleted();
        $hasRequestedProgress = array_key_exists('progress_percentage', $validated) && $validated['progress_percentage'] !== null;
        $requestedProgress = $hasRequestedProgress ? max(0, min(100, (int) $validated['progress_percentage'])) : null;

        DB::transaction(function () use ($task, $validated, $user, $oldProgress, $wasCompleted, $requestedProgress) {
            $taskData = [];
            if (isset($validated['resolution_id'])) $taskData['MaNghiQuyet'] = $validated['resolution_id'];
            if (isset($validated['title'])) $taskData['TenNhiemVu'] = $validated['title'];
            if (isset($validated['content'])) $taskData['NoiDung'] = $validated['content'];
            if (isset($validated['start_date'])) {
                $taskData['NgayGiao'] = $validated['start_date'];
                $taskData['NgayGiaoNhiemVu'] = $validated['start_date'];
            }
            if (isset($validated['due_date'])) {
                $taskData['NgayHoanThanh'] = $validated['due_date'];
                $taskData['NgayHoanThanhNhiemVu'] = $validated['due_date'];
            }

            $targetStatus = $validated['status'] ?? null;
            if ($requestedProgress !== null) {
                if ($requestedProgress === 100) {
                    $targetStatus = 'COMPLETED';
                } elseif ($wasCompleted && $requestedProgress < 100 && ($targetStatus === null || $targetStatus === 'COMPLETED')) {
                    $targetStatus = $requestedProgress > 0 ? 'IN_PROGRESS' : 'ASSIGNED';
                } elseif ($requestedProgress > 0 && ($targetStatus === 'ASSIGNED' || ($targetStatus === null && $task->normalizedStatusKey() === 'ASSIGNED'))) {
                    $targetStatus = 'IN_PROGRESS';
                }
            }

            if ($targetStatus !== null) {
                $taskData['TrangThai'] = $targetStatus;
                $taskData['NgayXacNhanHoanThanh'] = $targetStatus === 'COMPLETED'
                    ? ($task->NgayXacNhanHoanThanh ?? now()->toDateString())
                    : null;
            }

            if (! empty($taskData)) {
                $task->update($taskData);
            }

            $leadAssignment = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'CHỦ TRÌ')->first();
            $leadDeptId = $validated['lead_department_id'] ?? $leadAssignment?->MaDonVi;

            if ($leadAssignment && (isset($validated['lead_department_id']) || array_key_exists('person_in_charge', $validated))) {
                $leadUpdate = [];
                if (isset($validated['lead_department_id'])) {
                    $leadUpdate['MaDonVi'] = $validated['lead_department_id'];
                }
                if (! empty($validated['person_in_charge'])) {
                    $leadUpdate['TenNguoiPhuTrach'] = trim((string) $validated['person_in_charge']);
                }
                if (! empty($leadUpdate)) {
                    $leadAssignment->update($leadUpdate);
                }
            }

            if (array_key_exists('coordinating_department_ids', $validated)) {
                $newCoopIds = collect($validated['coordinating_department_ids'] ?? [])
                    ->map(fn ($v) => (int) $v)
                    ->filter(fn ($v) => $v > 0 && $v !== (int) $leadDeptId)
                    ->unique()
                    ->values();

                $existingCoops = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'PHỐI HỢP')->get();
                foreach ($existingCoops as $coop) {
                    if (! $newCoopIds->contains((int) $coop->MaDonVi) && $coop->baoCao()->count() === 0) {
                        $coop->delete();
                    }
                }

                $keptIds = $task->phanCongNhiemVu()->where('VaiTroThucHien', 'PHỐI HỢP')->pluck('MaDonVi')->map(fn ($v) => (int) $v);
                foreach ($newCoopIds as $coopId) {
                    if (! $keptIds->contains($coopId)) {
                        PhanCongNhiemVu::create([
                            'VaiTroThucHien' => 'PHỐI HỢP',
                            'TrangThaiThucHien' => 'Chưa thực hiện',
                            'TenNguoiPhuTrach' => 'Đại diện phối hợp',
                            'MaNhiemVu' => $task->MaNhiemVu,
                            'MaDonVi' => $coopId,
                        ]);
                    }
                }
            }

            $freshTask = $task->fresh(['phanCongNhiemVu']);
            $isCompletedNow = $freshTask->isCompleted();
            $effectiveProgress = $isCompletedNow
                ? 100
                : ($requestedProgress ?? (($validated['status'] ?? null) === 'ASSIGNED' && $wasCompleted ? 0 : null));

            if ($isCompletedNow || ($effectiveProgress !== null && ($effectiveProgress !== $oldProgress || ! empty($validated['progress_note'])))) {
                $freshTask->syncProgressWithReports(
                    $effectiveProgress ?? 100,
                    $user?->MaNguoiDung,
                    $validated['progress_note'] ?? null,
                    null,
                    $effectiveProgress !== $oldProgress
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật phân công nhiệm vụ thành công.',
            'data' => $this->formatTaskDetail($task->fresh([
                'nghiQuyet',
                'phanCongNhiemVu.donVi',
                'phanCongNhiemVu.baoCao',
            ])),
            'errors' => null,
        ]);
    }

    /**
     * Xóa nhiệm vụ (khi chưa có nhật ký báo cáo tiến độ)
     * DELETE /api/v1/tasks/{id}
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user?->role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xóa nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $task = NhiemVu::find($id);
        if (! $task) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy Nhiệm vụ để xóa.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $task->update(['TrangThai' => 'Đã ẩn']);
        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã ẩn nhiệm vụ thành công (Soft Delete).',
            'data' => null,
            'errors' => null,
        ]);
    }

    /**
     * Đơn vị nộp báo cáo tiến độ (%) và minh chứng
     * POST /api/v1/tasks/{id}/progress-logs
     */
    public function submitProgressLog(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        $task = NhiemVu::with(['phanCongNhiemVu'])->find($id);

        if (! $task) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy Nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        // Tìm phân công tương ứng của người dùng này hoặc đơn vị của người dùng
        $userDeptId = $user->MaDonVi;
        $assignment = $task->phanCongNhiemVu->firstWhere('MaDonVi', $userDeptId);

        // Nếu user là SECRETARY hoặc CHAIR hoặc ADMIN mà nộp thay thì lấy assignment chủ trì
        if (! $assignment && in_array($user->role, ['SECRETARY', 'CHAIR', 'ADMIN'])) {
            $assignment = $task->phanCongNhiemVu->firstWhere('VaiTroThucHien', 'CHỦ TRÌ')
                ?: $task->phanCongNhiemVu->first();
        }

        if (! $assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn vị của bạn không được phân công thực hiện nhiệm vụ này.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        if (! $request->hasFile('file_minh_chung') && $request->hasFile('file')) {
            $request->files->set('file_minh_chung', $request->file('file'));
        }

        // [Vai trò Chủ trì vs Phối hợp] Đơn vị Phối hợp chỉ nộp báo cáo/minh chứng hỗ trợ (TienDo luôn = 0)
        $isLeadAssignment = RolePermissions::isLeadAssignment($assignment);
        $hasLead = PhanCongNhiemVu::where('MaNhiemVu', $task->MaNhiemVu)
            ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Chủ trì', 'chủ trì', 'Đơn vị chủ trì', 'ĐƠN VỊ CHỦ TRÌ'])
            ->exists();
        $isSupportReport = ! $isLeadAssignment && $hasLead;

        // [BR-10] Ràng buộc tiến độ: 0 <= TienDo <= 100 (chỉ áp dụng cho Đơn vị Chủ trì) & hỗ trợ đính kèm tệp minh chứng
        $validated = $request->validate([
            'progress_percentage' => [$isSupportReport ? 'nullable' : 'required', 'integer', 'min:0', 'max:100'], // [BR-10]
            'report_content' => ['required', 'string', 'min:5'],
            'challenges' => ['nullable', 'string'],
            'file_minh_chung' => ['nullable', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar'],
        ], [
            'progress_percentage.required' => 'Vui lòng nhập tỷ lệ phần trăm tiến độ (0-100).',
            'progress_percentage.min' => 'Tiến độ không thể nhỏ hơn 0% (BR-10).',
            'progress_percentage.max' => 'Tiến độ không thể vượt quá 100% (BR-10).',
            'report_content.required' => 'Vui lòng nhập nội dung chi tiết báo cáo tiến độ.',
            'file_minh_chung.max' => 'Dung lượng tệp minh chứng không vượt quá 20MB.',
            'file_minh_chung.extensions' => 'Chỉ chấp nhận tệp minh chứng định dạng PDF, Word, Excel, PowerPoint hoặc nén (.zip, .rar); không chấp nhận tệp hình ảnh.',
        ]);

        $uploadedFile = $request->file('file_minh_chung');

        $report = DB::transaction(function () use ($validated, $assignment, $user, $task, $uploadedFile, $isSupportReport) {
            $progress = $isSupportReport ? 0 : (int) $validated['progress_percentage'];

            // [BR-10] Tạo báo cáo với TienDo hợp lệ và trạng thái xác nhận
            // [BR-11] Cấu hình NULLABLE cho NoiDungKhoKhan, NgayXacNhan, GhiChu
            $baoCao = BaoCao::create([
                'NgayBaoCao' => now()->toDateString(),
                'TienDo' => $progress,
                'NoiDung' => $validated['report_content'],
                'NoiDungTienDo' => $validated['report_content'],
                'NoiDungKhoKhan' => $validated['challenges'] ?? null,
                'TrangThaiXacNhan' => 'Chờ kiểm tra', // 'Chờ kiểm tra' | 'Đạt' | 'Yêu cầu bổ sung'
                'NgayXacNhan' => null,
                'GhiChu' => null,
                'MaPhanCong' => $assignment->MaPhanCong,
                'MaNguoiDung' => $user->MaNguoiDung,
            ]);

            if ($uploadedFile) {
                $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
                $filename = time() . '_' . $safeName;
                $path = $uploadedFile->storeAs('reports', $filename, 'public');

                $taiLieu = TaiLieu::create([
                    'TenTaiLieu' => $uploadedFile->getClientOriginalName(),
                    'LoaiTaiLieu' => 'Minh chứng báo cáo',
                    'DuongDan' => '/storage/' . $path,
                    'DinhDang' => $uploadedFile->getClientOriginalExtension(),
                    'DungLuong' => $uploadedFile->getSize(),
                    'NgayTaiLen' => now(),
                    'MaNguoiDung' => $user->MaNguoiDung,
                ]);

                DB::table('tai_lieu_bao_cao')->insert([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaBaoCao' => $baoCao->MaBaoCao,
                ]);
            }

            if (in_array($assignment->TrangThaiThucHien, ['Chưa thực hiện', 'ASSIGNED'], true)) {
                $assignment->update(['TrangThaiThucHien' => 'Đang thực hiện']);
            }

            // Chỉ báo cáo của đơn vị Chủ trì mới tự chuyển trạng thái nhiệm vụ sang IN_PROGRESS
            if (! $isSupportReport && ! $task->isCompleted()) {
                $task->update(['TrangThai' => 'IN_PROGRESS']);
            }

            return $baoCao->load('taiLieu');
        });

        $docs = $report->taiLieu->map(fn ($d) => [
            'id' => (string) $d->MaTaiLieu,
            'file_name' => $d->TenTaiLieu,
            'file_size' => (int) $d->DungLuong,
            'file_type' => $d->DinhDang,
            'download_url' => url("/documents/{$d->MaTaiLieu}/download"),
            'preview_url' => url("/documents/{$d->MaTaiLieu}/preview"),
        ])->values()->toArray();

        return response()->json([
            'success' => true,
            'message' => 'Nộp báo cáo tiến độ nhiệm vụ thành công.',
            'data' => [
                'id' => (string) $report->MaBaoCao,
                'progress_percentage' => $report->TienDo,
                'report_date' => $report->NgayBaoCao ? date('Y-m-d', strtotime($report->NgayBaoCao)) : null,
                'content' => $report->NoiDungTienDo,
                'challenges' => $report->NoiDungKhoKhan,
                'status' => $report->TrangThaiXacNhan,
                'documents' => $docs,
            ],
            'errors' => null,
        ], 201);
    }

    /**
     * Thư ký / Chủ tịch nghiệm thu báo cáo tiến độ và xác nhận hoàn thành
     * POST /api/v1/tasks/progress-logs/{logId}/review
     */
    public function reviewProgressLog(Request $request, int|string $logId): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user?->role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền nghiệm thu báo cáo tiến độ.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $report = BaoCao::with(['phanCongNhiemVu.nhiemVu'])->find($logId);
        if (! $report) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy báo cáo tiến độ yêu cầu.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:APPROVED,REVISION_REQUIRED'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($report, $validated, $user) {
            $report->update([
                'TrangThaiXacNhan' => $validated['status'],
                'NgayXacNhan' => now()->toDateString(),
                'GhiChu' => $validated['notes'] ?? null,
            ]);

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
                if ($validated['status'] === 'APPROVED') {
                    $assignment?->update(['TrangThaiThucHien' => 'Hoàn tất']);
                }
            } elseif ($task && $validated['status'] === 'APPROVED' && $report->TienDo >= 100) {
                $task->update([
                    'TrangThai' => 'COMPLETED',
                    'NgayXacNhanHoanThanh' => now()->toDateString(),
                ]);
                $task->phanCongNhiemVu()->update(['TrangThaiThucHien' => 'Hoàn tất']);
            } elseif ($task && $validated['status'] === 'APPROVED' && $report->TienDo > 0) {
                if ($assignment && in_array($assignment->TrangThaiThucHien, ['Chưa thực hiện', 'ASSIGNED'], true)) {
                    $assignment->update(['TrangThaiThucHien' => 'Đang thực hiện']);
                }
                if (! $task->isCompleted() && $task->normalizedStatusKey() === 'ASSIGNED') {
                    $task->update(['TrangThai' => 'IN_PROGRESS']);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'APPROVED'
                ? 'Đã nghiệm thu báo cáo tiến độ thành công.'
                : 'Đã yêu cầu đơn vị chỉnh sửa/bổ sung báo cáo tiến độ.',
            'data' => [
                'id' => (string) $report->MaBaoCao,
                'status' => $validated['status'],
                'confirmed_date' => now()->toDateString(),
                'confirmed_by' => $user->HoTen ?? 'Ban Thư ký HĐT',
            ],
            'errors' => null,
        ]);
    }

    /**
     * Xác nhận hoàn thành nhiệm vụ trực tiếp
     * POST /api/v1/tasks/{id}/complete
     */
    public function complete(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array($user?->role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xác nhận hoàn thành nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $task = NhiemVu::find($id);
        if (! $task) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy Nhiệm vụ.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $rules = [
            'confirmed_date' => ['nullable', 'date'],
            'NgayXacNhanHoanThanh' => ['nullable', 'date'],
        ];
        if ($task->NgayGiao) {
            $ngayGiaoIso = date('Y-m-d', strtotime($task->NgayGiao));
            $rules['confirmed_date'][] = 'after_or_equal:' . $ngayGiaoIso;
            $rules['NgayXacNhanHoanThanh'][] = 'after_or_equal:' . $ngayGiaoIso;
        }
        $validated = $request->validate($rules, [
            'confirmed_date.after_or_equal' => 'Ngày xác nhận hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ.',
            'NgayXacNhanHoanThanh.after_or_equal' => 'Ngày xác nhận hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ.',
        ]);

        $rawConfirmDate = $validated['NgayXacNhanHoanThanh'] ?? $validated['confirmed_date'] ?? null;
        $confirmDate = $rawConfirmDate ? date('Y-m-d', strtotime($rawConfirmDate)) : now()->toDateString();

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

        return response()->json([
            'success' => true,
            'message' => 'Đã xác nhận hoàn thành nhiệm vụ thành công.',
            'data' => $this->formatTaskDetail($task->fresh([
                'nghiQuyet.phienHop',
                'phanCongNhiemVu.donVi',
                'phanCongNhiemVu.baoCao.nguoiDung',
                'phanCongNhiemVu.baoCao.taiLieu',
            ])),
            'errors' => null,
        ]);
    }

    /**
     * Format tóm tắt Nhiệm vụ (thống nhất qua helper của NhiemVu)
     */
    private function formatTaskSummary(NhiemVu $nv): array
    {
        $leadAssignment = $nv->phanCongNhiemVu?->firstWhere('VaiTroThucHien', 'CHỦ TRÌ');
        $leadDept = $leadAssignment?->donVi?->TenDonVi ?? 'Chưa phân công';
        $leadDeptId = $leadAssignment?->MaDonVi;

        $coordinatingAssignments = $nv->phanCongNhiemVu?->where('VaiTroThucHien', 'PHỐI HỢP') ?? collect([]);
        $coordinatingDepts = $coordinatingAssignments->map(fn ($ca) => $ca->donVi?->TenDonVi)->filter()->values()->toArray();
        $coordinatingDeptIds = $coordinatingAssignments->pluck('MaDonVi')->map(fn ($id) => (int) $id)->values()->toArray();

        $allReports = collect();
        if ($nv->phanCongNhiemVu) {
            foreach ($nv->phanCongNhiemVu as $pc) {
                if ($pc->baoCao) {
                    $allReports = $allReports->merge($pc->baoCao);
                }
            }
        }

        $progress = $nv->currentProgress();
        $isOverdue = $nv->isOverdue();
        $isDueSoon = $nv->isDueSoon();
        $daysUntilDue = $nv->daysUntilDue();
        $deadlineAlert = $nv->deadlineAlertInfo();
        $status = $nv->normalizedStatusKey();

        $statusLabels = [
            'ASSIGNED' => 'Đã giao việc',
            'IN_PROGRESS' => 'Đang thực hiện',
            'COMPLETED' => 'Đã hoàn thành',
            'OVERDUE' => 'Quá hạn tiến độ',
        ];

        $isCompletedLate = $nv->isCompletedLate();
        $completedLateDays = $nv->completedLateDays();

        return [
            'id' => (string) $nv->MaNhiemVu,
            'title' => $nv->TenNhiemVu,
            'content' => $nv->NoiDung,
            'resolution_id' => (string) $nv->MaNghiQuyet,
            'resolution_number' => $nv->nghiQuyet?->SoNghiQuyet ?? 'Chưa rõ',
            'resolution_title' => $nv->nghiQuyet?->TrichYeu ?? '',
            'lead_department' => $leadDept,
            'lead_department_id' => $leadDeptId,
            'coordinating_departments' => $coordinatingDepts,
            'coordinating_department_ids' => $coordinatingDeptIds,
            'person_in_charge' => $leadAssignment?->TenNguoiPhuTrach,
            'start_date' => $nv->NgayGiao ? date('Y-m-d', strtotime($nv->NgayGiao)) : null,
            'due_date' => $nv->NgayHoanThanh ? date('Y-m-d', strtotime($nv->NgayHoanThanh)) : null,
            'completed_date' => $nv->NgayXacNhanHoanThanh ? date('Y-m-d', strtotime($nv->NgayXacNhanHoanThanh)) : null,
            'status' => $status,
            'status_label' => $isCompletedLate ? 'Hoàn thành trễ hạn' : ($statusLabels[$status] ?? $status),
            'progress_percentage' => $progress,
            'is_overdue' => $isOverdue,
            'is_due_soon' => $isDueSoon,
            'is_completed_late' => $isCompletedLate,
            'completed_late_days' => $completedLateDays,
            'days_until_due' => $daysUntilDue,
            'deadline_alert' => $deadlineAlert,
            'reports_count' => $allReports->count(),
        ];
    }

    /**
     * Format chi tiết Nhiệm vụ kèm lịch sử báo cáo & tài liệu minh chứng
     */
    private function formatTaskDetail(NhiemVu $nv): array
    {
        $summary = $this->formatTaskSummary($nv);

        $reports = [];
        if ($nv->phanCongNhiemVu) {
            foreach ($nv->phanCongNhiemVu as $pc) {
                if ($pc->baoCao) {
                    foreach ($pc->baoCao as $bc) {
                        $docs = $bc->taiLieu ? $bc->taiLieu->map(fn ($d) => [
                            'id' => (string) $d->MaTaiLieu,
                            'file_name' => $d->TenTaiLieu,
                            'file_size' => (int) $d->DungLuong,
                            'file_type' => $d->DinhDang,
                            'download_url' => url("/documents/{$d->MaTaiLieu}/download"),
                            'preview_url' => url("/documents/{$d->MaTaiLieu}/preview"),
                        ])->values()->toArray() : [];

                        $reports[] = [
                            'id' => (string) $bc->MaBaoCao,
                            'report_date' => $bc->NgayBaoCao ? date('Y-m-d', strtotime($bc->NgayBaoCao)) : null,
                            'progress_percentage' => (int) $bc->TienDo,
                            'content' => $bc->NoiDungTienDo,
                            'challenges' => $bc->NoiDungKhoKhan,
                            'status' => $bc->TrangThaiXacNhan,
                            'status_label' => match ($bc->TrangThaiXacNhan) {
                                'APPROVED' => 'Đã nghiệm thu',
                                'REJECTED' => 'Yêu cầu bổ sung',
                                'REVISION_REQUIRED' => 'Yêu cầu sửa đổi',
                                default => 'Chờ nghiệm thu',
                            },
                            'confirmed_date' => $bc->NgayXacNhan ? date('Y-m-d', strtotime($bc->NgayXacNhan)) : null,
                            'notes' => $bc->GhiChu,
                            'reporter_name' => $bc->nguoiDung?->HoTen ?? 'Đại diện đơn vị',
                            'department' => $pc->donVi?->TenDonVi ?? 'Đơn vị thi hành',
                            'documents' => $docs,
                        ];
                    }
                }
            }
        }

        // Sắp xếp nhật ký báo cáo mới nhất lên đầu
        usort($reports, fn ($a, $b) => strcmp($b['id'], $a['id']));

        return array_merge($summary, [
            'meeting_title' => $nv->nghiQuyet?->phienHop?->TenPhienHop ?? 'Phiên họp HĐT',
            'progress_logs' => $reports,
        ]);
    }
}
