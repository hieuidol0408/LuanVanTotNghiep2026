<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Kết quả biểu quyết — Đại diện cho bảng `ket_qua_bieu_quyet` (khóa chính: MaKetQua).
 * Lưu từng lá phiếu (LuaChon, ThoiDiem) gắn với lượt điểm danh `MaThamDu`, nội dung `MaNoiDung`, và `MaUyQuyen` (NULL nếu bỏ trực tiếp theo BR-09, BR-11).
 */
class KetQuaBieuQuyet extends Model
{
    use SoftDeletes;

    protected $table = 'ket_qua_bieu_quyet';
    protected $primaryKey = 'MaKetQua';
    public $timestamps = false;

    protected $fillable = [
        'LuaChon',
        'ThoiDiem',
        'MaNoiDung',
        'MaThamDu',
        'MaUyQuyen',
    ];

    protected $casts = [
        'ThoiDiem' => 'datetime',
    ];

    /**
     * Quan hệ: Nội dung biểu quyết mà lá phiếu này bỏ cho (`noi_dung_bieu_quyet`).
     */
    public function noiDungBieuQuyet(): BelongsTo
    {
        return $this->belongsTo(NoiDungBieuQuyet::class, 'MaNoiDung', 'MaNoiDung');
    }

    /**
     * Quan hệ: Lượt điểm danh của thành viên HĐT thực hiện bỏ phiếu (`tham_du`).
     */
    public function thamDu(): BelongsTo
    {
        return $this->belongsTo(ThamDu::class, 'MaThamDu', 'MaThamDu');
    }

    /**
     * Quan hệ: Giấy ủy quyền biểu quyết kèm theo nếu là phiếu bỏ thay (`uy_quyen_bieu_quyet`).
     */
    public function uyQuyenBieuQuyet(): BelongsTo
    {
        return $this->belongsTo(UyQuyenBieuQuyet::class, 'MaUyQuyen', 'MaUyQuyen');
    }
}
