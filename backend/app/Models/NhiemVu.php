<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Nhiệm vụ phân công — Đại diện cho bảng `nhiem_vu` (khóa chính: MaNhiemVu).
 *
 * Công dụng:
 * - Lưu các nhiệm vụ được phân rã từ Nghị quyết (`MaNghiQuyet`) để giao cho các đơn vị chủ trì/phối hợp thực hiện (BR-10).
 * - Có sự kiện `saving` trong `booted()` giúp tự đồng bộ 2 cặp cột ngày (`NgayGiao` <-> `NgayGiaoNhiemVu` và `NgayHoanThanh` <-> `NgayHoanThanhNhiemVu`).
 */
class NhiemVu extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    public const COMPLETED_STATUSES = ['COMPLETED', 'Hoàn thành', 'Đã hoàn thành', 'Hoàn tất'];
    public const IN_PROGRESS_STATUSES = ['IN_PROGRESS', 'Đang thực hiện'];
    public const ASSIGNED_STATUSES = ['ASSIGNED', 'PENDING', 'Chưa thực hiện', 'Đã phân công', 'Mới giao', 'Chờ xử lý'];
    public const OVERDUE_STATUSES = ['OVERDUE', 'Quá hạn'];
    public const DUE_SOON_DAYS = 3;

    protected $table = 'nhiem_vu';
    protected $primaryKey = 'MaNhiemVu';
    public $timestamps = false;

    protected $fillable = [
        'TenNhiemVu',
        'NoiDung',
        'NgayGiaoNhiemVu',
        'NgayGiao',
        'NgayHoanThanhNhiemVu',
        'NgayHoanThanh',
        'TrangThai',
        'NgayXacNhanHoanThanh',
        'MaNghiQuyet',
    ];

    protected $casts = [
        'NgayGiaoNhiemVu' => 'date',
        'NgayGiao' => 'date',
        'NgayHoanThanhNhiemVu' => 'date',
        'NgayHoanThanh' => 'date',
        'NgayXacNhanHoanThanh' => 'date',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` và sự kiện `saving` tự đồng bộ các cặp cột ngày giao/hạn hoàn thành.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('nhiem_vu.TrangThai', '!=', 'Đã ẩn');
        });

        static::saving(function ($model) {
            if (empty($model->NgayGiaoNhiemVu) && !empty($model->NgayGiao)) {
                $model->NgayGiaoNhiemVu = $model->NgayGiao;
            }
            if (empty($model->NgayGiao) && !empty($model->NgayGiaoNhiemVu)) {
                $model->NgayGiao = $model->NgayGiaoNhiemVu;
            }
            if (empty($model->NgayHoanThanhNhiemVu) && !empty($model->NgayHoanThanh)) {
                $model->NgayHoanThanhNhiemVu = $model->NgayHoanThanh;
            }
            if (empty($model->NgayHoanThanh) && !empty($model->NgayHoanThanhNhiemVu)) {
                $model->NgayHoanThanh = $model->NgayHoanThanhNhiemVu;
            }
        });
    }

    /**
     * Lấy ngày giao nhiệm vụ (ưu tiên cột `NgayGiaoNhiemVu`, dự phòng sang `NgayGiao`).
     */
    public function getNgayGiaoNhiemVuAttribute($value)
    {
        $raw = $value ?? $this->attributes['NgayGiao'] ?? null;

        return $raw ? \Carbon\Carbon::parse($raw) : null;
    }

    /**
     * Lấy hạn hoàn thành nhiệm vụ (ưu tiên cột `NgayHoanThanhNhiemVu`, dự phòng sang `NgayHoanThanh`).
     */
    public function getNgayHoanThanhNhiemVuAttribute($value)
    {
        $raw = $value ?? $this->attributes['NgayHoanThanh'] ?? null;

        return $raw ? \Carbon\Carbon::parse($raw) : null;
    }

    /**
     * Quan hệ: Nghị quyết căn cứ phân rã ra nhiệm vụ này (`nghi_quyet`).
     */
    public function nghiQuyet(): BelongsTo
    {
        return $this->belongsTo(NghiQuyet::class, 'MaNghiQuyet', 'MaNghiQuyet');
    }

    /**
     * Quan hệ: Danh sách các đơn vị Chủ trì / Phối hợp được giao thực hiện nhiệm vụ (`phan_cong_nhiem_vu`).
     */
    public function phanCongNhiemVu(): HasMany
    {
        return $this->hasMany(PhanCongNhiemVu::class, 'MaNhiemVu', 'MaNhiemVu');
    }

    /**
     * Kiểm tra nhiệm vụ đã được xác nhận hoàn thành chưa (bao gồm cả mã Anh & nhãn Việt).
     */
    public function isCompleted(): bool
    {
        $raw = mb_strtolower(trim((string) $this->TrangThai));

        return in_array($raw, array_map('mb_strtolower', self::COMPLETED_STATUSES), true);
    }

    /**
     * Số ngày còn lại tới hạn hoàn thành (âm = đã quá hạn N ngày, 0 = đến hạn hôm nay).
     */
    public function daysUntilDue(): ?int
    {
        if (! $this->NgayHoanThanh) {
            return null;
        }

        $today = now()->startOfDay();
        $due = \Carbon\Carbon::parse($this->NgayHoanThanh)->startOfDay();

        return (int) $today->diffInDays($due, false);
    }

    /**
     * Kiểm tra nhiệm vụ đã quá hạn hay chưa (không tính nhiệm vụ đã hoàn thành).
     */
    public function isOverdue(): bool
    {
        if ($this->isCompleted()) {
            return false;
        }

        $days = $this->daysUntilDue();
        if ($days !== null && $days < 0) {
            return true;
        }

        return in_array(mb_strtolower(trim((string) $this->TrangThai)), array_map('mb_strtolower', self::OVERDUE_STATUSES), true);
    }

    /**
     * Kiểm tra nhiệm vụ đã hoàn thành nhưng ngày xác nhận hoàn thành sau hạn chót.
     */
    public function isCompletedLate(): bool
    {
        if (! $this->isCompleted() || ! $this->NgayHoanThanh || ! $this->NgayXacNhanHoanThanh) {
            return false;
        }

        $dueDate = Carbon::parse($this->NgayHoanThanh)->startOfDay();
        $completedDate = Carbon::parse($this->NgayXacNhanHoanThanh)->startOfDay();

        return $completedDate->gt($dueDate);
    }

    /**
     * Số ngày trễ khi nhiệm vụ được xác nhận hoàn thành quá hạn (null nếu đúng hạn hoặc chưa hoàn thành).
     */
    public function completedLateDays(): ?int
    {
        if (! $this->isCompletedLate()) {
            return null;
        }

        $dueDate = Carbon::parse($this->NgayHoanThanh)->startOfDay();
        $completedDate = Carbon::parse($this->NgayXacNhanHoanThanh)->startOfDay();

        return (int) $dueDate->diffInDays($completedDate);
    }

    /**
     * Kiểm tra nhiệm vụ có sắp đến hạn (trong vòng $days ngày tới, mặc định 3 ngày kể cả hôm nay).
     */
    public function isDueSoon(int $days = self::DUE_SOON_DAYS): bool
    {
        if ($this->isCompleted() || $this->isOverdue()) {
            return false;
        }

        $diff = $this->daysUntilDue();

        return $diff !== null && $diff >= 0 && $diff <= $days;
    }

    /**
     * Tính % tiến độ thực tế mới nhất từ các báo cáo chưa bị từ chối (trả về 100 nếu nhiệm vụ đã hoàn thành).
     * Truy xuất theo chuỗi: Nhiệm vụ -> Phân công nhiệm vụ (`phan_cong_nhiem_vu`) -> Báo cáo (`bao_cao`).
     */
    public function currentProgress(): int
    {
        // Nếu nhiệm vụ đã được chốt Hoàn thành thì mặc định tiến độ = 100%
        if ($this->isCompleted()) {
            return 100;
        }

        // Lấy danh sách phân công đơn vị (ưu tiên dữ liệu đã eager-load)
        $assignments = $this->relationLoaded('phanCongNhiemVu')
            ? $this->phanCongNhiemVu
            : $this->phanCongNhiemVu()->with('baoCao')->get();

        // Chỉ tính % tiến độ chính thức từ báo cáo của Đơn vị CHỦ TRÌ (báo cáo của đơn vị Phối hợp là báo cáo hỗ trợ)
        $leadAssignments = $assignments->filter(fn ($pc) => \App\Support\RolePermissions::isLeadAssignment($pc));
        $sourceAssignments = $leadAssignments->isNotEmpty() ? $leadAssignments : $assignments;

        // Gom các báo cáo thuộc nguồn tính tiến độ chính
        $allReports = $sourceAssignments->flatMap(function ($pc) {
            return $pc->relationLoaded('baoCao') ? $pc->baoCao : $pc->baoCao()->get();
        });

        // Bỏ qua các báo cáo bị từ chối / yêu cầu bổ sung / đã ẩn
        $validReports = $allReports->filter(function ($r) {
            $status = mb_strtoupper(trim((string) $r->TrangThaiXacNhan), 'UTF-8');
            return ! in_array($status, ['REJECTED', 'REVISION_REQUIRED', 'YÊU CẦU BỔ SUNG', 'ĐÃ ẨN'], true);
        });

        // Lấy báo cáo hợp lệ mới nhất (theo MaBaoCao giảm dần). Nếu tất cả đều bị từ chối -> trả về 0% (không lấy % báo cáo bị loại).
        $latest = $validReports->sortByDesc('MaBaoCao')->first();

        return $latest ? max(0, min(100, (int) $latest->TienDo)) : 0;
    }

    /**
     * Đồng bộ % tiến độ cập nhật từ Nhiệm vụ phân công sang bảng Báo cáo tiến độ (`bao_cao`)
     * và trạng thái thực hiện trên `phan_cong_nhiem_vu`.
     */
    public function syncProgressWithReports(
        int $progress,
        ?int $userId = null,
        ?string $reportContent = null,
        ?string $note = null,
        bool $forceCreateIfEmpty = false,
        ?string $confirmDate = null
    ): void {
        $progress = $this->isCompleted() ? 100 : max(0, min(100, $progress));

        $assignments = $this->phanCongNhiemVu()->get();
        if ($assignments->isEmpty()) {
            return;
        }

        if ($progress >= 100 || $this->isCompleted()) {
            $this->phanCongNhiemVu()->update(['TrangThaiThucHien' => 'Hoàn tất']);
        } elseif ($progress > 0) {
            $this->phanCongNhiemVu()
                ->whereIn('TrangThaiThucHien', ['Chưa thực hiện', 'ASSIGNED', 'Hoàn tất'])
                ->update(['TrangThaiThucHien' => 'Đang thực hiện']);
        } elseif (in_array($this->normalizedStatusKey(), ['ASSIGNED'], true)) {
            $this->phanCongNhiemVu()->update(['TrangThaiThucHien' => 'Chưa thực hiện']);
        }

        $leadAssignments = $assignments->filter(fn ($pc) => \App\Support\RolePermissions::isLeadAssignment($pc));
        $assignmentIds = ($leadAssignments->isNotEmpty() ? $leadAssignments : $assignments)->pluck('MaPhanCong')->all();
        $today = $confirmDate ?: now()->toDateString();

        $activeReports = BaoCao::whereIn('MaPhanCong', $assignmentIds)
            ->whereNotIn('TrangThaiXacNhan', ['REJECTED', 'REVISION_REQUIRED', 'Đã ẩn', 'ĐÃ ẨN'])
            ->orderByDesc('MaBaoCao')
            ->get();

        // Khi nhiệm vụ hoàn thành 100%, phê duyệt các báo cáo đang chờ kiểm tra để đồng bộ trạng thái
        if ($progress >= 100) {
            foreach ($activeReports as $pending) {
                $pendingStatus = mb_strtolower(trim((string) $pending->TrangThaiXacNhan));
                if ($pendingStatus === '' || $pendingStatus === 'chờ kiểm tra') {
                    $pending->update([
                        'TrangThaiXacNhan' => 'APPROVED',
                        'NgayXacNhan' => $pending->NgayXacNhan ?? $today,
                        'GhiChu' => $pending->GhiChu ?: ($note ?? 'Đã xác nhận hoàn thành nhiệm vụ từ Nhiệm vụ phân công.'),
                    ]);
                }
            }
        }

        $latestReport = $activeReports->first();
        if ($latestReport && (int) $latestReport->TienDo === $progress) {
            $latestStatus = mb_strtolower(trim((string) $latestReport->TrangThaiXacNhan));
            if ($latestStatus === '' || $latestStatus === 'chờ kiểm tra') {
                $latestReport->update([
                    'TrangThaiXacNhan' => 'APPROVED',
                    'NgayXacNhan' => $today,
                    'GhiChu' => $latestReport->GhiChu ?: ($note ?? 'Đã phê duyệt đồng bộ từ Nhiệm vụ phân công.'),
                ]);
            }

            return;
        }

        if (! $latestReport && $progress === 0 && ! $forceCreateIfEmpty && ! $this->isCompleted()) {
            return;
        }

        $primaryAssignment = $assignments->firstWhere('VaiTroThucHien', 'CHỦ TRÌ') ?? $assignments->first();
        $reporterUserId = $userId
            ?? NguoiDung::where('MaDonVi', $primaryAssignment->MaDonVi)->value('MaNguoiDung')
            ?? NguoiDung::value('MaNguoiDung');

        if (! $reporterUserId) {
            return;
        }

        $content = trim((string) $reportContent) !== ''
            ? trim((string) $reportContent)
            : ($progress >= 100
                ? "Xác nhận hoàn thành 100% nhiệm vụ \"{$this->TenNhiemVu}\" (đồng bộ từ Nhiệm vụ phân công)."
                : "Cập nhật tiến độ thực hiện nhiệm vụ đạt {$progress}% (đồng bộ từ Nhiệm vụ phân công).");

        BaoCao::create([
            'NgayBaoCao' => $today,
            'TienDo' => $progress,
            'NoiDung' => $content,
            'NoiDungTienDo' => $content,
            'NoiDungKhoKhan' => null,
            'TrangThaiXacNhan' => 'APPROVED',
            'NgayXacNhan' => $today,
            'GhiChu' => $note ?? 'Đồng bộ tự động khi cập nhật tiến độ bên Nhiệm vụ phân công.',
            'MaPhanCong' => $primaryAssignment->MaPhanCong,
            'MaNguoiDung' => $reporterUserId,
        ]);
    }

    /**
     * Trạng thái chuẩn hóa thống nhất dùng cho hiển thị & lọc.
     */
    public function normalizedStatusKey(): string
    {
        if ($this->isCompleted()) {
            return 'COMPLETED';
        }
        if ($this->isOverdue()) {
            return 'OVERDUE';
        }
        $raw = mb_strtolower(trim((string) $this->TrangThai));
        if (in_array($raw, array_map('mb_strtolower', self::IN_PROGRESS_STATUSES), true) || $this->currentProgress() > 0) {
            return 'IN_PROGRESS';
        }

        return 'ASSIGNED';
    }

    /**
     * Thông tin cảnh báo thời hạn phục vụ UI (quá hạn / sắp đến hạn / bình thường).
     */
    public function deadlineAlertInfo(int $dueSoonDays = self::DUE_SOON_DAYS): array
    {
        if ($this->isCompleted()) {
            if ($this->isCompletedLate()) {
                $lateDays = $this->completedLateDays() ?? 0;

                return [
                    'level' => 'completed_late',
                    'label' => $lateDays > 0 ? "Hoàn thành trễ hạn ({$lateDays} ngày)" : 'Hoàn thành trễ hạn',
                    'days_left' => -$lateDays,
                ];
            }

            return [
                'level' => 'completed',
                'label' => 'Đã hoàn thành',
                'days_left' => null,
            ];
        }

        $days = $this->daysUntilDue();
        if ($this->isOverdue()) {
            $overdueDays = $days !== null ? abs($days) : 0;

            return [
                'level' => 'overdue',
                'label' => $overdueDays > 0 ? "Quá hạn {$overdueDays} ngày" : 'Quá hạn',
                'days_left' => $days,
            ];
        }

        if ($this->isDueSoon($dueSoonDays)) {
            $label = $days === 0
                ? 'Đến hạn hôm nay!'
                : "Sắp đến hạn (còn {$days} ngày)";

            return [
                'level' => 'due_soon',
                'label' => $label,
                'days_left' => $days,
            ];
        }

        return [
            'level' => 'normal',
            'label' => $days !== null ? "Còn {$days} ngày" : 'Chưa ấn định',
            'days_left' => $days,
        ];
    }
}
