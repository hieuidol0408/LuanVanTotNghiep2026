<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Thành viên Hội đồng trường — Đại diện cho bảng `thanh_vien_hdt` (khóa chính: MaThanhVien).
 * Lưu nhiệm kỳ, chức danh HĐT và cờ quyền biểu quyết (`CoQuyenBieuQuyet`) cho người dùng thuộc HĐT (BR-07).
 */
class ThanhVienHdt extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'thanh_vien_hdt';
    protected $primaryKey = 'MaThanhVien';
    public $timestamps = false;

    protected $fillable = [
        'ChucDanh',
        'ChucDanhHoiDongTruong',
        'NhiemKy',
        'NgayBatDauThamGia',
        'NgayBatDau',
        'NgayKetThuc',
        'CoQuyenBieuQuyet',
        'MaNguoiDung',
    ];

    protected $casts = [
        'NgayBatDauThamGia' => 'date',
        'NgayBatDau' => 'date',
        'NgayKetThuc' => 'date',
        'CoQuyenBieuQuyet' => 'integer',
    ];

    /**
     * Lấy chức danh HĐT (ưu tiên `ChucDanh`, dự phòng sang `ChucDanhHoiDongTruong`).
     */
    public function getChucDanhAttribute($value)
    {
        return $value ?? $this->attributes['ChucDanhHoiDongTruong'] ?? null;
    }

    /**
     * Lấy ngày bắt đầu tham gia HĐT (ưu tiên `NgayBatDauThamGia`, dự phòng sang `NgayBatDau`).
     */
    public function getNgayBatDauThamGiaAttribute($value)
    {
        $raw = $value ?? $this->attributes['NgayBatDau'] ?? null;

        return $raw ? \Carbon\Carbon::parse($raw) : null;
    }

    /**
     * Quan hệ: Tài khoản người dùng gắn với thành viên HĐT (`nguoi_dung`).
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Lịch sử điểm danh của thành viên ở các phiên họp (`tham_du`).
     */
    public function thamDu(): HasMany
    {
        return $this->hasMany(ThamDu::class, 'MaThanhVien', 'MaThanhVien');
    }

    /**
     * Quan hệ: Danh sách giấy ủy quyền thành viên này giao cho người khác bỏ phiếu thay (`uy_quyen_bieu_quyet`).
     */
    public function uyQuyenChoNguoiKhac(): HasMany
    {
        return $this->hasMany(UyQuyenBieuQuyet::class, 'MaThanhVienUyQuyen', 'MaThanhVien');
    }

    /**
     * Quan hệ: Danh sách giấy ủy quyền thành viên này nhận từ người khác (`uy_quyen_bieu_quyet`).
     */
    public function nhanUyQuyen(): HasMany
    {
        return $this->hasMany(UyQuyenBieuQuyet::class, 'MaThanhVienNhanUyQuyen', 'MaThanhVien');
    }
}
