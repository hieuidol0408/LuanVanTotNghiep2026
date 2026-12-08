<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Phân công nhiệm vụ — Đại diện cho bảng `phan_cong_nhiem_vu` (khóa chính: MaPhanCong).
 * Gắn một Nhiệm vụ (`MaNhiemVu`) cho Đơn vị thực hiện (`MaDonVi`) với vai trò CHỦ TRÌ hoặc PHỐI HỢP (BR-10).
 */
class PhanCongNhiemVu extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'phan_cong_nhiem_vu';
    protected $primaryKey = 'MaPhanCong';
    public $timestamps = false;

    protected $fillable = [
        'VaiTroThucHien',
        'TrangThaiThucHien',
        'TenNguoiPhuTrach',
        'MaNhiemVu',
        'MaDonVi',
    ];

    protected static function booted(): void
    {
        static::saving(function ($model) {
            if (empty($model->TenNguoiPhuTrach)) {
                $model->TenNguoiPhuTrach = 'Người phụ trách đơn vị';
            }
        });
    }

    public function nhiemVu(): BelongsTo
    {
        return $this->belongsTo(NhiemVu::class, 'MaNhiemVu', 'MaNhiemVu');
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'MaDonVi', 'MaDonVi');
    }

    public function baoCao(): HasMany
    {
        return $this->hasMany(BaoCao::class, 'MaPhanCong', 'MaPhanCong');
    }
}
