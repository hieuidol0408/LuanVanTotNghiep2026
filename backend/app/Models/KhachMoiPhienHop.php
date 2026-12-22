<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Khách mời phiên họp — Đại diện cho bảng `khach_moi_phien_hop` (khóa chính: MaMoi).
 * Lưu lời mời cụ thể cho từng khách mời trong một phiên họp (nội dung mời và trạng thái tham dự - BR-03).
 */
class KhachMoiPhienHop extends Model
{
    use SoftDeletes;

    protected $table = 'khach_moi_phien_hop';
    protected $primaryKey = 'MaMoi';
    public $timestamps = false;

    protected $fillable = [
        'NoiDungMoi',
        'TrangThaiThamDu',
        'MaKhachMoi',
        'MaPhienHop',
    ];

    /**
     * Quan hệ: Thông tin hồ sơ khách mời được mời dự họp (`khach_moi`).
     */
    public function khachMoi(): BelongsTo
    {
        return $this->belongsTo(KhachMoi::class, 'MaKhachMoi', 'MaKhachMoi');
    }

    /**
     * Quan hệ: Phiên họp mà khách mời được mời tham dự (`phien_hop`).
     */
    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }
}
