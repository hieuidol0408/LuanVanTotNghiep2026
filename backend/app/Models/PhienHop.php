<?php

namespace App\Models;


use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Model Phiên họp — Đại diện cho bảng `phien_hop` (khóa chính: MaPhienHop).
 *
 * Công dụng:
 * - Lưu thông tin kỳ họp Hội đồng trường (tên, ngày họp, thời gian bắt đầu/kết thúc, địa điểm, hình thức, trạng thái).
 * - Gắn Global Scope `not_hidden` để tự động ẩn các phiên họp có TrangThai = 'Đã ẩn' (Soft Delete).
 */
class PhienHop extends Model
{
    use SoftDeletes;

    public const ENDED_STATUSES = ['COMPLETED', 'Đã kết thúc'];

    public const CANCELLED_OR_HIDDEN_STATUSES = ['Hủy', 'Đã hủy', 'CANCELLED', 'Đã ẩn'];

    /** Khoảng đệm chuyển tiếp tối thiểu giữa 2 phiên họp (phút) — Lớp 1 BR-08 */
    public const SCHEDULE_BUFFER_MINUTES = 30;

    /** Thời lượng dự kiến mặc định khi chưa chỉ định giờ kết thúc dự kiến (phút) */
    public const DEFAULT_DURATION_MINUTES = 120;

    protected $table = 'phien_hop';
    protected $primaryKey = 'MaPhienHop';
    public $timestamps = false;

    protected $fillable = [
        'TenPhienHop',
        'ThoiGianBatDau',
        'ThoiGianKetThucDuKien',
        'ThoiGianKetThuc',
        'NgayHop',
        'DiaDiem',
        'HinhThuc',
        'TrangThai',
        'GhiChu',
        'MaNguoiDung',
    ];

    protected $casts = [
        'ThoiGianBatDau' => 'datetime',
        'ThoiGianKetThucDuKien' => 'datetime',
        'ThoiGianKetThuc' => 'datetime',
        'NgayHop' => 'date',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` để tự động ẩn các phiên họp có trạng thái 'Đã ẩn'.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('phien_hop.TrangThai', '!=', 'Đã ẩn');
        });
    }

    /**
     * Chuẩn hóa hình thức tổ chức phiên họp sang tiếng Việt (Trực tiếp / Trực tuyến / Kết hợp).
     */
    public function getHinhThucAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'IN_PERSON', 'IN PERSON' => 'Trực tiếp',
            'ONLINE' => 'Trực tuyến',
            'HYBRID' => 'Kết hợp',
            default => (string) ($value ?: 'Trực tiếp'),
        };
    }

    /**
     * Chuẩn hóa trạng thái phiên họp sang nhãn tiếng Việt hiển thị trên giao diện.
     * Nếu phiên đang 'Sắp diễn ra' / 'Đang chuẩn bị', chưa có ThoiGianKetThuc và đúng hôm nay đã tới giờ bắt đầu
     * -> tự động hiển thị 'Đang diễn ra' (vẫn giữ nguyên quy tắc phải bấm Kết thúc phiên để chốt 'Đã kết thúc').
     */
    public function getTrangThaiAttribute($value): string
    {
        $label = match (strtoupper(trim((string) $value))) {
            'PREPARING' => 'Đang chuẩn bị',
            'SCHEDULED' => 'Sắp diễn ra',
            'ONGOING', 'IN_PROGRESS' => 'Đang diễn ra',
            'COMPLETED' => 'Đã kết thúc',
            'CANCELLED' => 'Hủy',
            default => (string) ($value ?: 'Sắp diễn ra'),
        };

        if (
            in_array($label, ['Sắp diễn ra', 'Đang chuẩn bị'], true)
            && empty($this->attributes['ThoiGianKetThuc'])
            && ! empty($this->attributes['ThoiGianBatDau'])
        ) {
            try {
                $start = Carbon::parse($this->attributes['ThoiGianBatDau']);
                $now = Carbon::now();
                if ($start->isSameDay($now) && $now->greaterThanOrEqualTo($start)) {
                    return 'Đang diễn ra';
                }
            } catch (\Throwable) {
                // Giữ nguyên nhãn gốc nếu dữ liệu thời gian không hợp lệ
            }
        }

        return $label;
    }

    /**
     * Quan hệ: Người dùng lập/tạo kế hoạch phiên họp (`nguoi_dung`).
     */
    public function nguoiDung(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Danh sách điểm danh thành viên HĐT trong phiên họp (`tham_du`).
     */
    public function thamDu(): HasMany
    {
        return $this->hasMany(ThamDu::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Danh sách khách mời được mời dự phiên họp (`khach_moi_phien_hop`).
     */
    public function khachMoiPhienHop(): HasMany
    {
        return $this->hasMany(KhachMoiPhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Danh sách các mục chương trình họp theo thứ tự (`chuong_trinh_hop`).
     */
    public function chuongTrinhHop(): HasMany
    {
        return $this->hasMany(ChuongTrinhHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Danh sách giấy ủy quyền biểu quyết thuộc phiên họp (`uy_quyen_bieu_quyet`).
     */
    public function uyQuyenBieuQuyet(): HasMany
    {
        return $this->hasMany(UyQuyenBieuQuyet::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Danh sách nghị quyết được ban hành từ phiên họp (`nghi_quyet`).
     */
    public function nghiQuyet(): HasMany
    {
        return $this->hasMany(NghiQuyet::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ N-N: Danh sách tài liệu họp đính kèm (`tai_lieu_phien_hop`).
     */
    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_phien_hop', 'MaPhienHop', 'MaTaiLieu');
    }

    /**
     * Quan hệ bắc cầu: Lấy toàn bộ nội dung biểu quyết thông qua các mục chương trình họp.
     */
    public function noiDungBieuQuyet(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(
            NoiDungBieuQuyet::class,
            ChuongTrinhHop::class,
            'MaPhienHop',
            'MaChuongTrinh',
            'MaPhienHop',
            'MaChuongTrinh'
        );
    }

    /**
     * Tính toán túc số phiên họp theo quy chế (>= 2/3 thành viên chính thức có quyền biểu quyết có mặt).
     *
     * @return array{present_count:int,total_count:int,required_count:int,percent:float,is_valid:bool}
     */
    public function calculateQuorum(): array
    {
        $attendances = $this->relationLoaded('thamDu')
            ? $this->thamDu
            : $this->thamDu()->with('thanhVienHdt')->get();

        $officialAttendances = $attendances->filter(function ($att) {
            $member = $att->relationLoaded('thanhVienHdt') ? $att->thanhVienHdt : $att->thanhVienHdt()->first();
            if (! $member) {
                return false;
            }

            return $member->CoQuyenBieuQuyet === null || (bool) $member->CoQuyenBieuQuyet;
        });

        $totalCount = $officialAttendances->count();
        $presentCount = $officialAttendances->filter(
            fn ($att) => in_array($att->TrangThaiThamDu, ['PRESENT', 'Có mặt'], true)
        )->count();

        $requiredCount = $totalCount > 0 ? (int) ceil(($totalCount * 2) / 3) : 0;
        $percent = $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 1) : 0.0;
        $isValid = $totalCount > 0 && ($presentCount * 3) >= ($totalCount * 2);

        return [
            'present_count' => $presentCount,
            'total_count' => $totalCount,
            'required_count' => $requiredCount,
            'percent' => $percent,
            'is_valid' => $isValid,
        ];
    }

    /**
     * Kiểm tra phiên họp đã kết thúc và chốt thời gian kết thúc chưa.
     */
    public function isEnded(): bool
    {
        $raw = mb_strtoupper(trim((string) ($this->getRawOriginal('TrangThai') ?? $this->TrangThai)), 'UTF-8');

        return in_array($raw, ['COMPLETED', 'ĐÃ KẾT THÚC'], true);
    }

    /**
     * Kiểm tra phiên họp đã kết thúc hoặc đã hủy/ẩn (không cho phép thay đổi chương trình họp).
     */
    public function isClosedOrCancelled(): bool
    {
        if ($this->isEnded()) {
            return true;
        }

        $raw = mb_strtoupper(trim((string) ($this->getRawOriginal('TrangThai') ?? $this->TrangThai)), 'UTF-8');

        return in_array($raw, ['HỦY', 'ĐÃ HỦY', 'CANCELLED', 'ĐÃ ẨN'], true);
    }

    /**
     * Scope lọc các phiên họp đã kết thúc (`COMPLETED` hoặc `Đã kết thúc`).
     */
    public function scopeEnded($query)
    {
        return $query->whereIn('TrangThai', self::ENDED_STATUSES);
    }

    /**
     * Scope lọc các phiên họp chưa kết thúc và chưa bị hủy/ẩn.
     */
    public function scopeNotEnded($query)
    {
        return $query->whereNotIn('TrangThai', array_merge(self::ENDED_STATUSES, ['Hủy', 'Đã hủy', 'CANCELLED', 'Đã ẩn']));
    }

    /**
     * Kiểm tra phiên họp đã qua ngày tổ chức (`NgayHop < hôm nay`) nhưng vẫn chưa bấm kết thúc.
     */
    public function isOverdueUnended(): bool
    {
        if ($this->isEnded()) {
            return false;
        }

        $rawStatus = mb_strtoupper(trim((string) ($this->getRawOriginal('TrangThai') ?? $this->TrangThai)), 'UTF-8');
        if (in_array($rawStatus, ['HỦY', 'ĐÃ HỦY', 'CANCELLED', 'ĐÃ ẨN'], true)) {
            return false;
        }

        $date = $this->NgayHop ?: $this->ThoiGianBatDau;
        if (! $date) {
            return false;
        }

        return \Carbon\Carbon::parse($date)->startOfDay()->lt(now()->startOfDay());
    }

    /**
     * Scope lọc các phiên họp đã quá ngày tổ chức nhưng chưa chốt kết thúc.
     */
    public function scopeOverdueUnended($query)
    {
        return $query->notEnded()
            ->whereNotNull('NgayHop')
            ->whereDate('NgayHop', '<', now()->toDateString());
    }

    /**
     * Giờ kết thúc dự kiến (ưu tiên cột ThoiGianKetThucDuKien, fallback +2 giờ từ ThoiGianBatDau).
     */
    public function plannedEndTime(): ?Carbon
    {
        if ($this->ThoiGianKetThucDuKien) {
            return Carbon::parse($this->ThoiGianKetThucDuKien);
        }

        if ($this->ThoiGianBatDau) {
            return Carbon::parse($this->ThoiGianBatDau)->addMinutes(self::DEFAULT_DURATION_MINUTES);
        }

        return null;
    }

    /**
     * Mốc kết thúc hiệu lực của phiên họp phục vụ chống xung đột 3 lớp (BR-08):
     * - Đã kết thúc thật -> lấy ThoiGianKetThuc.
     * - Chưa kết thúc -> lấy max(ThoiGianKetThucDuKien / +2h, NOW nếu phiên đang họp lố trong ngày hôm nay).
     */
    public function effectiveEndTime(?Carbon $now = null): ?Carbon
    {
        if ($this->ThoiGianKetThuc) {
            return Carbon::parse($this->ThoiGianKetThuc);
        }

        $plannedEnd = $this->plannedEndTime();
        if (! $plannedEnd) {
            return null;
        }

        $now = $now ? $now->copy() : now();
        $start = $this->ThoiGianBatDau ? Carbon::parse($this->ThoiGianBatDau) : null;

        // [Lớp 2] Nếu phiên đang diễn ra trong ngày hôm nay (đã bắt đầu, chưa kết thúc/chưa hủy) mà lố giờ dự kiến
        // -> tự động trượt mốc bận theo thời điểm hiện tại NOW() để chặn đặt sát nút ngay lúc đang họp lố.
        if (
            ! $this->isClosedOrCancelled()
            && $start
            && $start->isSameDay($now)
            && $start->lte($now)
            && $now->gt($plannedEnd)
        ) {
            return $now;
        }

        return $plannedEnd;
    }

    /**
     * Kiểm tra phiên họp có đang họp lố quá giờ kết thúc dự kiến trong ngày hôm nay mà chưa bấm Kết thúc hay không.
     */
    public function isOverrunningToday(?Carbon $now = null): bool
    {
        if ($this->isClosedOrCancelled() || $this->ThoiGianKetThuc !== null) {
            return false;
        }

        $now = $now ? $now->copy() : now();
        $start = $this->ThoiGianBatDau ? Carbon::parse($this->ThoiGianBatDau) : null;
        $plannedEnd = $this->plannedEndTime();

        return (bool) ($start && $plannedEnd && $start->isSameDay($now) && $start->lte($now) && $now->gt($plannedEnd));
    }

    /**
     * [BR-08 Chuẩn 3 lớp - Lớp 1 & Lớp 2] Tìm phiên họp xung đột thời gian hoặc vi phạm khoảng đệm 30 phút.
     *
     * @return array{
     *   meeting: self,
     *   reason: string,
     *   is_overrunning: bool,
     *   message: string
     * }|null
     */
    public static function findScheduleConflict(
        Carbon $candidateStart,
        Carbon $candidatePlannedEnd,
        ?int $excludeMeetingId = null,
        ?Carbon $now = null
    ): ?array {
        $now = $now ? $now->copy() : now();
        $buffer = self::SCHEDULE_BUFFER_MINUTES;

        $query = static::whereNotIn('TrangThai', self::CANCELLED_OR_HIDDEN_STATUSES)
            ->whereNotNull('ThoiGianBatDau');

        if ($excludeMeetingId !== null) {
            $query->where('MaPhienHop', '!=', $excludeMeetingId);
        }

        // Lọc sơ bộ trong vòng +-1 ngày quanh ngày họp dự kiến để truy vấn gọn và chính xác qua mốc nửa đêm
        $query->whereBetween('ThoiGianBatDau', [
            $candidateStart->copy()->subDay()->startOfDay(),
            $candidatePlannedEnd->copy()->addDay()->endOfDay(),
        ]);

        foreach ($query->orderBy('ThoiGianBatDau')->get() as $existing) {
            $existingStart = Carbon::parse($existing->ThoiGianBatDau);
            $existingEffectiveEnd = $existing->effectiveEndTime($now);
            if (! $existingEffectiveEnd) {
                continue;
            }

            $existingEndWithBuffer = $existingEffectiveEnd->copy()->addMinutes($buffer);
            $candidateEndWithBuffer = $candidatePlannedEnd->copy()->addMinutes($buffer);

            // Công thức kiểm tra chồng lấn kèm khoảng đệm 30 phút chuyển tiếp giữa 2 phiên
            $violatesWithBuffer = $existingStart->lt($candidateEndWithBuffer)
                && $existingEndWithBuffer->gt($candidateStart);

            if (! $violatesWithBuffer) {
                continue;
            }

            $isDirectOverlap = $existingStart->lt($candidatePlannedEnd)
                && $existingEffectiveEnd->gt($candidateStart);
            $isOverrunning = $existing->isOverrunningToday($now);

            $startStr = $existingStart->format('H:i');
            $endStr = $existingEffectiveEnd->format('H:i');
            $dateStr = $existingStart->format('d/m/Y');

            if ($isOverrunning) {
                $safeFrom = $existingEndWithBuffer->format('H:i');
                $plannedStr = $existing->plannedEndTime()?->format('H:i') ?? $endStr;
                $message = "Xung đột lịch họp (BR-08): Phiên họp \"{$existing->TenPhienHop}\" (bắt đầu {$startStr}, dự kiến kết thúc {$plannedStr} ngày {$dateStr}) hiện đang họp quá giờ dự kiến và chưa bấm kết thúc. Vui lòng chọn giờ bắt đầu từ {$safeFrom} trở đi hoặc chốt kết thúc phiên họp trước.";
                $reason = 'overrunning';
            } elseif ($isDirectOverlap) {
                $endLabel = $existing->ThoiGianKetThuc ? $endStr : "dự kiến {$endStr}";
                $message = "Xung đột lịch họp (BR-08): Đã có phiên họp \"{$existing->TenPhienHop}\" diễn ra từ {$startStr} đến {$endLabel} ngày {$dateStr}. Thư ký và Hội đồng trường không thể tham gia 2 cuộc họp trùng thời gian.";
                $reason = 'overlap';
            } else {
                $endLabel = $existing->ThoiGianKetThuc ? $endStr : "dự kiến {$endStr}";
                $message = "Xung đột khoảng đệm lịch họp (BR-08): Phiên họp \"{$existing->TenPhienHop}\" diễn ra từ {$startStr} đến {$endLabel} ngày {$dateStr}. Hai phiên họp cần cách nhau tối thiểu {$buffer} phút chuyển tiếp để chốt kiểm phiếu và chuẩn bị phiên tiếp theo.";
                $reason = 'buffer';
            }

            return [
                'meeting' => $existing,
                'reason' => $reason,
                'is_overrunning' => $isOverrunning,
                'message' => $message,
            ];
        }

        return null;
    }

    /**
     * [Lớp 3] Tìm các phiên họp sắp diễn ra bị lấn giờ hoặc vi phạm khoảng đệm 30 phút
     * khi phiên họp hiện tại kết thúc thực tế muộn hơn dự kiến.
     *
     * @return Collection<int, self>
     */
    public function findOverlappedUpcomingMeetings(Carbon $actualEnd): Collection
    {
        $cutoff = $actualEnd->copy()->addMinutes(self::SCHEDULE_BUFFER_MINUTES);
        $meetingStart = $this->ThoiGianBatDau ? Carbon::parse($this->ThoiGianBatDau) : $actualEnd->copy()->startOfDay();

        return static::notEnded()
            ->where('MaPhienHop', '!=', $this->MaPhienHop)
            ->whereNotNull('ThoiGianBatDau')
            ->where('ThoiGianBatDau', '>=', $meetingStart)
            ->where('ThoiGianBatDau', '<', $cutoff)
            ->orderBy('ThoiGianBatDau')
            ->get();
    }

    /**
     * Tự động đóng và chốt kết quả toàn bộ cổng biểu quyết đang mở thuộc phiên họp này.
     */
    public function closeOpenVotes(string $endDateTime): int
    {
        $openVotes = NoiDungBieuQuyet::with(['chuongTrinhHop.phienHop.thamDu.thanhVienHdt', 'ketQuaBieuQuyet'])
            ->whereHas('chuongTrinhHop', fn ($q) => $q->where('MaPhienHop', $this->MaPhienHop))
            ->whereIn('TrangThai', ['OPENING', 'Đang mở biểu quyết', 'Đang mở'])
            ->get();

        foreach ($openVotes as $openVote) {
            $stats = $openVote->calculateStats();
            $finalResult = ($stats['is_tied'] && $stats['tie_decision'] === null)
                ? 'Chờ quyết định'
                : ($stats['is_passed'] ? 'Đã thông qua' : 'Không thông qua');

            $openVote->update([
                'TrangThai' => 'Đã đóng',
                'ThoiGianDong' => $endDateTime,
                'KetQua' => $finalResult,
            ]);
        }

        return $openVotes->count();
    }
}
