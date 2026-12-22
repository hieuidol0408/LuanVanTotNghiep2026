<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Ủy quyền biểu quyết — Đại diện cho bảng `uy_quyen_bieu_quyet` (khóa chính: MaUyQuyen).
 * Lưu giấy ủy quyền hợp lệ của thành viên vắng mặt cho thành viên khác bỏ phiếu thay trong phiên họp (BR-04, BR-11).
 */
class UyQuyenBieuQuyet extends Model
{
    use SoftDeletes;

    protected $table = 'uy_quyen_bieu_quyet';
    protected $primaryKey = 'MaUyQuyen';
    public $timestamps = false;

    protected $fillable = [
        'NgayUyQuyen',
        'PhamViUyQuyen',
        'TaiLieuUyQuyen',
        'TrangThai',
        'MaPhienHop',
        'MaThanhVienUyQuyen',
        'MaThanhVienNhanUyQuyen',
    ];

    protected $casts = [
        'NgayUyQuyen' => 'date',
    ];

    /**
     * Quan hệ: Phiên họp áp dụng giấy ủy quyền biểu quyết này (`phien_hop`).
     */
    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Thành viên HĐT thực hiện ủy quyền (bên giao quyền).
     */
    public function thanhVienUyQuyen(): BelongsTo
    {
        return $this->belongsTo(ThanhVienHdt::class, 'MaThanhVienUyQuyen', 'MaThanhVien');
    }

    /**
     * Quan hệ: Thành viên HĐT nhận ủy quyền (bên bỏ phiếu thay).
     */
    public function thanhVienNhanUyQuyen(): BelongsTo
    {
        return $this->belongsTo(ThanhVienHdt::class, 'MaThanhVienNhanUyQuyen', 'MaThanhVien');
    }

    /**
     * Quan hệ: Các lá phiếu đã được bỏ theo giấy ủy quyền này (`ket_qua_bieu_quyet`).
     */
    public function ketQuaBieuQuyet(): HasMany
    {
        return $this->hasMany(KetQuaBieuQuyet::class, 'MaUyQuyen', 'MaUyQuyen');
    }
}
