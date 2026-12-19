<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    protected $table = 'phien_hop';
    protected $primaryKey = 'MaPhienHop';
    public $timestamps = false;

    protected $fillable = [
        'TenPhienHop',
        'ThoiGianBatDau',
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
        'ThoiGianKetThuc' => 'datetime',
        'NgayHop' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('phien_hop.TrangThai', '!=', 'Đã ẩn');
        });
    }

    public function getHinhThucAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'IN_PERSON', 'IN PERSON' => 'Trực tiếp',
            'ONLINE' => 'Trực tuyến',
            'HYBRID' => 'Kết hợp',
            default => (string) ($value ?: 'Trực tiếp'),
        };
    }

    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'PREPARING' => 'Đang chuẩn bị',
            'SCHEDULED' => 'Sắp diễn ra',
            'ONGOING', 'IN_PROGRESS' => 'Đang diễn ra',
            'COMPLETED' => 'Đã kết thúc',
            'CANCELLED' => 'Hủy',
            default => (string) ($value ?: 'Sắp diễn ra'),
        };
    }

    public function nguoiDung(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function thamDu(): HasMany
    {
        return $this->hasMany(ThamDu::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function khachMoiPhienHop(): HasMany
    {
        return $this->hasMany(KhachMoiPhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function chuongTrinhHop(): HasMany
    {
        return $this->hasMany(ChuongTrinhHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function uyQuyenBieuQuyet(): HasMany
    {
        return $this->hasMany(UyQuyenBieuQuyet::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function nghiQuyet(): HasMany
    {
        return $this->hasMany(NghiQuyet::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_phien_hop', 'MaPhienHop', 'MaTaiLieu');
    }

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

    public function scopeEnded($query)
    {
        return $query->whereIn('TrangThai', self::ENDED_STATUSES);
    }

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
}
