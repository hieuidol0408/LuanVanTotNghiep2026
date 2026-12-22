<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Khách mời — Đại diện cho bảng `khach_moi` (khóa chính: MaKhachMoi).
 * Lưu danh bạ chuyên gia, đại diện đơn vị ngoài Hội đồng trường được mời dự thính/tham vấn (BR-03).
 */
class KhachMoi extends Model
{
    use SoftDeletes;

    protected $table = 'khach_moi';
    protected $primaryKey = 'MaKhachMoi';
    public $timestamps = false;

    protected $fillable = [
        'HoTen',
        'ChucVu',
        'DonViCongTac',
        'Email',
        'SoDienThoai',
    ];

    /**
     * Quan hệ: Danh sách các lần khách mời được mời dự phiên họp (`khach_moi_phien_hop`).
     */
    public function khachMoiPhienHop(): HasMany
    {
        return $this->hasMany(KhachMoiPhienHop::class, 'MaKhachMoi', 'MaKhachMoi');
    }
}
