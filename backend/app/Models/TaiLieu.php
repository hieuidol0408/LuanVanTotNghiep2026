<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Model Tài liệu số — Đại diện cho bảng `tai_lieu` (khóa chính: MaTaiLieu).
 * Lưu metadata tập tin đính kèm và liên kết N-N với Phiên họp, Hồ sơ trình, Nghị quyết, Báo cáo (BR-05, BR-06).
 */
class TaiLieu extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'tai_lieu';
    protected $primaryKey = 'MaTaiLieu';
    public $timestamps = false;

    protected $fillable = [
        'TenTaiLieu',
        'LoaiTaiLieu',
        'DuongDan',
        'DinhDang',
        'DungLuong',
        'NgayTaiLen',
        'MaNguoiDung',
    ];

    protected $casts = [
        'NgayTaiLen' => 'datetime',
        'DungLuong' => 'integer',
    ];

    /**
     * Quan hệ: Người dùng tải tài liệu lên hệ thống (`nguoi_dung`).
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ N-N: Các phiên họp đính kèm tài liệu này (`tai_lieu_phien_hop`).
     */
    public function phienHop(): BelongsToMany
    {
        return $this->belongsToMany(PhienHop::class, 'tai_lieu_phien_hop', 'MaTaiLieu', 'MaPhienHop');
    }

    /**
     * Quan hệ N-N: Các hồ sơ trình đính kèm tài liệu này (`tai_lieu_ho_so`).
     */
    public function hoSoTrinh(): BelongsToMany
    {
        return $this->belongsToMany(HoSoTrinh::class, 'tai_lieu_ho_so', 'MaTaiLieu', 'MaHoSo');
    }

    /**
     * Quan hệ N-N: Các nghị quyết đính kèm tài liệu này (`tai_lieu_nghi_quyet`).
     */
    public function nghiQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NghiQuyet::class, 'tai_lieu_nghi_quyet', 'MaTaiLieu', 'MaNghiQuyet');
    }

    /**
     * Quan hệ N-N: Các báo cáo tiến độ đính kèm tài liệu minh chứng này (`tai_lieu_bao_cao`).
     */
    public function baoCao(): BelongsToMany
    {
        return $this->belongsToMany(BaoCao::class, 'tai_lieu_bao_cao', 'MaTaiLieu', 'MaBaoCao');
    }

    /**
     * Quan hệ N-N: Các nội dung biểu quyết đính kèm tài liệu này (`tai_lieu_bieu_quyet`).
     */
    public function bieuQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NoiDungBieuQuyet::class, 'tai_lieu_bieu_quyet', 'MaTaiLieu', 'MaNoiDung');
    }
}
