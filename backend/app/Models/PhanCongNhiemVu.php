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

    /**
     * Sự kiện `saving`: gán mặc định tên người phụ trách nếu để trống.
     */
    protected static function booted(): void
    {
        static::saving(function ($model) {
            if (empty($model->TenNguoiPhuTrach)) {
                $model->TenNguoiPhuTrach = 'Người phụ trách đơn vị';
            }
        });
    }

    /**
     * Quan hệ: Nhiệm vụ mà lượt phân công này thuộc về (`nhiem_vu`).
     */
    public function nhiemVu(): BelongsTo
    {
        return $this->belongsTo(NhiemVu::class, 'MaNhiemVu', 'MaNhiemVu');
    }

    /**
     * Quan hệ: Đơn vị được giao chủ trì hoặc phối hợp thực hiện (`don_vi`).
     */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'MaDonVi', 'MaDonVi');
    }

    /**
     * Quan hệ: Danh sách báo cáo tiến độ/minh chứng do phân công này nộp (`bao_cao`).
     */
    public function baoCao(): HasMany
    {
        return $this->hasMany(BaoCao::class, 'MaPhanCong', 'MaPhanCong');
    }
}
