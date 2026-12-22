<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Vai trò hệ thống — Đại diện cho bảng `vai_tro` (khóa chính: MaVaiTro).
 * Lưu 7 nhóm vai trò (ADMIN, CHAIR, SECRETARY, MEMBER, RECTOR_OFFICE, UNIT_REP, EXECUTING_UNIT) dùng cho RBAC.
 */
class VaiTro extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'vai_tro';
    protected $primaryKey = 'MaVaiTro';
    public $timestamps = false;

    protected $fillable = [
        'TenVaiTro',
        'MoTa',
    ];

    /**
     * Quan hệ: Danh sách tài khoản người dùng thuộc vai trò này (`nguoi_dung`).
     */
    public function nguoiDung(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'MaVaiTro', 'MaVaiTro');
    }
}
