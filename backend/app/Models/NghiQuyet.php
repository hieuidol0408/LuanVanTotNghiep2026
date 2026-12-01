<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Nghị quyết HĐT — Đại diện cho bảng `nghi_quyet` (khóa chính: MaNghiQuyet).
 *
 * Công dụng:
 * - Lưu toàn văn Nghị quyết được ban hành từ phiên họp (SoNghiQuyet, TrichYeu, NoiDung, TrangThai: Dự thảo -> Đã ký ban hành -> Đã công bố hiệu lực).
 * - Liên kết N-N với Hồ sơ trình (`nghi_quyet_ho_so`), Nội dung biểu quyết (`nghi_quyet_bieu_quyet`), Tài liệu (`tai_lieu_nghi_quyet`) và phân rã ra nhiều Nhiệm vụ (`nhiemVu`).
 */
class NghiQuyet extends Model
{
    use SoftDeletes;

    protected $table = 'nghi_quyet';
    protected $primaryKey = 'MaNghiQuyet';
    public $timestamps = false;

    protected $fillable = [
        'SoNghiQuyet',
        'NgayBanHanh',
        'TrichYeu',
        'NoiDung',
        'TrangThai',
        'MaPhienHop',
    ];

    protected $casts = [
        'NgayBanHanh' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('nghi_quyet.TrangThai', '!=', 'Đã ẩn');
        });
    }

    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'DRAFT' => 'Dự thảo',
            'SIGNED' => 'Đã ký ban hành',
            'PUBLISHED' => 'Đã công bố',
            default => (string) ($value ?: 'Dự thảo'),
        };
    }

    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function hoSoTrinh(): BelongsToMany
    {
        return $this->belongsToMany(HoSoTrinh::class, 'nghi_quyet_ho_so', 'MaNghiQuyet', 'MaHoSo');
    }

    public function noiDungBieuQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NoiDungBieuQuyet::class, 'nghi_quyet_bieu_quyet', 'MaNghiQuyet', 'MaNoiDung');
    }

    public function nhiemVu(): HasMany
    {
        return $this->hasMany(NhiemVu::class, 'MaNghiQuyet', 'MaNghiQuyet');
    }

    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_nghi_quyet', 'MaNghiQuyet', 'MaTaiLieu');
    }
}
