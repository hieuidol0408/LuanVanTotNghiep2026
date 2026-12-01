<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Chương trình họp — Đại diện cho bảng `chuong_trinh_hop` (khóa chính: MaChuongTrinh).
 * Gắn Hồ sơ trình (`MaHoSo`) vào Phiên họp (`MaPhienHop`) theo thứ tự xem xét (`ThuTu`) không trùng lặp (BR-08), có Global Scope `not_hidden`.
 */
class ChuongTrinhHop extends Model
{
    use SoftDeletes;

    protected $table = 'chuong_trinh_hop';
    protected $primaryKey = 'MaChuongTrinh';
    public $timestamps = false;

    protected $fillable = [
        'ThuTu',
        'TrangThai',
        'GhiChu',
        'MaPhienHop',
        'MaHoSo',
        'MaNguoiDung',
    ];

    protected $casts = [
        'ThuTu' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('chuong_trinh_hop.TrangThai', '!=', 'Đã ẩn');
        });
    }

    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'PENDING' => 'Chưa xem xét',
            'DISCUSSING' => 'Đang thảo luận',
            'COMPLETED', 'PASSED' => 'Đã thông qua',
            default => (string) ($value ?: 'Chưa xem xét'),
        };
    }

    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function hoSoTrinh(): BelongsTo
    {
        return $this->belongsTo(HoSoTrinh::class, 'MaHoSo', 'MaHoSo');
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function noiDungBieuQuyet(): HasMany
    {
        return $this->hasMany(NoiDungBieuQuyet::class, 'MaChuongTrinh', 'MaChuongTrinh');
    }
}
