<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Đơn vị trực thuộc — Đại diện cho bảng `don_vi` (khóa chính: MaDonVi).
 * Lưu danh sách Khoa, Phòng, Trung tâm của STU; dùng để phân quyền dữ liệu cho `UNIT_REP` và `EXECUTING_UNIT`.
 */
class DonVi extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'don_vi';
    protected $primaryKey = 'MaDonVi';
    public $timestamps = false;

    protected $fillable = [
        'TenDonVi',
        'TrangThai',
    ];

    /**
     * Bí danh thuộc tính `name` trả về tên đơn vị (`TenDonVi`) để tương thích API/UI.
     */
    public function getNameAttribute(): string
    {
        return (string) $this->TenDonVi;
    }

    /**
     * Quan hệ: Danh sách tài khoản người dùng thuộc đơn vị (`nguoi_dung`).
     */
    public function nguoiDung(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'MaDonVi', 'MaDonVi');
    }

    /**
     * Quan hệ: Danh sách hồ sơ trình do đơn vị này gửi lên Hội đồng trường (`ho_so_trinh`).
     */
    public function hoSoTrinh(): HasMany
    {
        return $this->hasMany(HoSoTrinh::class, 'MaDonVi', 'MaDonVi');
    }

    /**
     * Quan hệ: Danh sách phân công nhiệm vụ được giao cho đơn vị (`phan_cong_nhiem_vu`).
     */
    public function phanCongNhiemVu(): HasMany
    {
        return $this->hasMany(PhanCongNhiemVu::class, 'MaDonVi', 'MaDonVi');
    }
}
