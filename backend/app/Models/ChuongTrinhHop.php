<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Chương trình họp — Đại diện cho bảng `chuong_trinh_hop` (khóa chính: MaChuongTrinh).
 * Gắn Hồ sơ trình (`MaHoSo`) vào Phiên họp (`MaPhienHop`) theo thứ tự xem xét (`ThuTu`) không trùng lặp (BR-08), có Global Scope `not_hidden`.
 */
class ChuongTrinhHop extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'Chưa xem xét',
        'Đang thảo luận',
        'Đã thông qua',
        'Tạm hoãn',
    ];

    public const ELIGIBLE_DOSSIER_STATUSES = [
        'Đủ điều kiện',
        'Đã xếp lịch',
    ];

    protected $table = 'chuong_trinh_hop';
    protected $primaryKey = 'MaChuongTrinh';
    public $timestamps = false;

    protected $fillable = [
        'ThuTu',
        'TrangThai',
        'NoiDung',
        'GhiChu',
        'MaPhienHop',
        'MaHoSo',
        'MaNguoiDung',
    ];

    protected $casts = [
        'ThuTu' => 'integer',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` để tự động ẩn các mục chương trình họp có trạng thái 'Đã ẩn'.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('chuong_trinh_hop.TrangThai', '!=', 'Đã ẩn');
        });
    }

    /**
     * Chuẩn hóa trạng thái mục chương trình họp sang nhãn tiếng Việt hiển thị trên giao diện.
     */
    public function getTrangThaiAttribute($value): string
    {
        return match (mb_strtoupper(trim((string) $value), 'UTF-8')) {
            'PENDING', 'CHỜ XEM XÉT', 'CHƯA XEM XÉT' => 'Chưa xem xét',
            'DISCUSSING', 'ĐANG THẢO LUẬN' => 'Đang thảo luận',
            'COMPLETED', 'PASSED', 'ĐÃ THÔNG QUA' => 'Đã thông qua',
            'DEFERRED', 'TẠM HOÃN' => 'Tạm hoãn',
            default => (string) ($value ?: 'Chưa xem xét'),
        };
    }

    /**
     * Quan hệ: Mục chương trình họp thuộc về một phiên họp (`phien_hop`).
     */
    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ: Mục chương trình họp gắn với một hồ sơ trình (`ho_so_trinh`, có thể null nếu thảo luận trực tiếp).
     */
    public function hoSoTrinh(): BelongsTo
    {
        return $this->belongsTo(HoSoTrinh::class, 'MaHoSo', 'MaHoSo');
    }

    /**
     * Quan hệ: Người dùng tạo mục chương trình họp (`nguoi_dung`).
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Danh sách nội dung biểu quyết thuộc mục chương trình họp này (`noi_dung_bieu_quyet`).
     */
    public function noiDungBieuQuyet(): HasMany
    {
        return $this->hasMany(NoiDungBieuQuyet::class, 'MaChuongTrinh', 'MaChuongTrinh');
    }

    /**
     * Đồng bộ trạng thái Hồ sơ trình sang "Đã xếp lịch" khi có mục chương trình họp gắn với hồ sơ,
     * hoặc trả về "Đủ điều kiện" nếu hồ sơ không còn xuất hiện trong mục chương trình họp nào.
     */
    public static function syncDossierScheduledStatus(?int $dossierId): void
    {
        if ($dossierId === null) {
            return;
        }

        $dossier = HoSoTrinh::find($dossierId);
        if (! $dossier) {
            return;
        }

        $hasActiveAgenda = static::where('MaHoSo', $dossierId)->exists();
        if ($hasActiveAgenda) {
            if ($dossier->TrangThai === 'Đủ điều kiện') {
                $dossier->update(['TrangThai' => 'Đã xếp lịch']);
            }
            return;
        }

        if ($dossier->TrangThai === 'Đã xếp lịch') {
            $dossier->update(['TrangThai' => 'Đủ điều kiện']);
        }
    }
}
