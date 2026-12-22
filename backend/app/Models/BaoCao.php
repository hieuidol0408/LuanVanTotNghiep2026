<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Model Báo cáo tiến độ — Đại diện cho bảng `bao_cao` (khóa chính: MaBaoCao).
 * Lưu tỷ lệ hoàn thành (0-100%), nội dung công việc, khó khăn vướng mắc và kết quả phê duyệt của từng đợt báo cáo (BR-10).
 */
class BaoCao extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'bao_cao';
    protected $primaryKey = 'MaBaoCao';
    public $timestamps = false;

    protected $fillable = [
        'NgayBaoCao',
        'TienDo',
        'NoiDung',
        'NoiDungTienDo',
        'NoiDungKhoKhan',
        'TrangThaiXacNhan',
        'NgayXacNhan',
        'GhiChu',
        'MaPhanCong',
        'MaNguoiDung',
    ];

    /**
     * Lấy nội dung báo cáo (ưu tiên cột `NoiDung`, dự phòng sang `NoiDungTienDo`).
     */
    public function getNoiDungAttribute($value)
    {
        return $value ?? $this->attributes['NoiDungTienDo'] ?? null;
    }

    protected $casts = [
        'NgayBaoCao' => 'date',
        'NgayXacNhan' => 'date',
        'TienDo' => 'integer',
    ];

    /**
     * Quan hệ: Báo cáo thuộc về một lượt phân công nhiệm vụ (`phan_cong_nhiem_vu`).
     */
    public function phanCongNhiemVu(): BelongsTo
    {
        return $this->belongsTo(PhanCongNhiemVu::class, 'MaPhanCong', 'MaPhanCong');
    }

    /**
     * Quan hệ: Người dùng lập báo cáo tiến độ (`nguoi_dung`).
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ N-N: Danh sách tài liệu minh chứng đính kèm báo cáo (`tai_lieu_bao_cao`).
     */
    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_bao_cao', 'MaBaoCao', 'MaTaiLieu');
    }
}
