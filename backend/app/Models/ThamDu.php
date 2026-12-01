<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Tham dự & Điểm danh — Đại diện cho bảng `tham_du` (khóa chính: MaThamDu).
 * Lưu danh sách thành viên HĐT tham dự phiên họp và trạng thái điểm danh (Có mặt / Vắng / Có xin phép - BR-02).
 */
class ThamDu extends Model
{
    use SoftDeletes;

    protected $table = 'tham_du';
    protected $primaryKey = 'MaThamDu';
    public $timestamps = false;

    protected $fillable = [
        'TrangThaiThamDu',
        'ThoiDiemXacNhan',
        'GhiChu',
        'MaPhienHop',
        'MaThanhVien',
    ];

    protected $casts = [
        'ThoiDiemXacNhan' => 'datetime',
    ];

    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    public function thanhVienHdt(): BelongsTo
    {
        return $this->belongsTo(ThanhVienHdt::class, 'MaThanhVien', 'MaThanhVien');
    }

    public function ketQuaBieuQuyet(): HasMany
    {
        return $this->hasMany(KetQuaBieuQuyet::class, 'MaThamDu', 'MaThamDu');
    }
}
