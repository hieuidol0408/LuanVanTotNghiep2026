<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Hồ sơ trình — Đại diện cho bảng `ho_so_trinh` (khóa chính: MaHoSo).
 *
 * Công dụng:
 * - Lưu tờ trình, đề án do các đơn vị gửi lên Hội đồng trường xem xét (kèm đơn vị trình, người tạo, tài liệu đính kèm).
 * - Hỗ trợ tự động sinh mã hiển thị `#HS-[Tháng][Năm][STT]` qua Accessor `ma_ho_so_hien_thi` và ẩn mềm qua Global Scope `not_hidden`.
 */
class HoSoTrinh extends Model
{
    use SoftDeletes;

    protected $table = 'ho_so_trinh';
    protected $primaryKey = 'MaHoSo';
    public $timestamps = false;

    public const UNIT_LOCKED_STATUSES = [
        'Đủ điều kiện',
        'Đã xếp lịch',
    ];

    protected $fillable = [
        'TieuDe',
        'NoiDungTomTat',
        'NgayTrinh',
        'LinhVuc',
        'TrangThai',
        'GhiChu',
        'MaDonVi',
        'MaNguoiDung',
    ];

    protected $casts = [
        'NgayTrinh' => 'date',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` để tự động ẩn các hồ sơ trình có trạng thái 'Đã ẩn'.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('ho_so_trinh.TrangThai', '!=', 'Đã ẩn');
        });
    }

    /**
     * Chuẩn hóa trạng thái hồ sơ trình sang nhãn tiếng Việt hiển thị trên giao diện.
     */
    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'DRAFT', 'SUBMITTED', 'PENDING' => 'Mới tạo',
            'APPROVED_FOR_MEETING', 'ELIGIBLE' => 'Đủ điều kiện',
            'SCHEDULED' => 'Đã xếp lịch',
            'NEED_MORE_INFO', 'REVISE' => 'Chờ bổ sung',
            'COMPLETE' => 'Đầy đủ',
            'REJECTED' => 'Từ chối',
            default => (string) ($value ?: 'Mới tạo'),
        };
    }

    /**
     * Tự động sinh Mã số hồ sơ theo quy tắc:
     * #HS- + [2 chữ số tháng] + [2 chữ số cuối của năm] + [Số thứ tự tăng dần trong tháng 2 chữ số bắt đầu từ 01]
     * Ví dụ: Tháng 11/2026 -> #HS-112601, #HS-112602... Sang tháng 12/2026 -> #HS-122601.
     */
    public function getMaHoSoHienThiAttribute(): string
    {
        $date = $this->NgayTrinh ? \Carbon\Carbon::parse($this->NgayTrinh) : now();
        $month = $date->format('m');
        $yearShort = $date->format('y');

        if (! $this->MaHoSo) {
            return self::generateNextCode($date);
        }

        // Tính số thứ tự của hồ sơ này trong cùng tháng và năm của NgayTrinh
        $sequence = self::withoutGlobalScopes()
            ->whereYear('NgayTrinh', $date->year)
            ->whereMonth('NgayTrinh', $date->month)
            ->where('MaHoSo', '<=', $this->MaHoSo)
            ->count();

        if ($sequence < 1) {
            $sequence = 1;
        }

        return sprintf('#HS-%s%s%02d', $month, $yearShort, $sequence);
    }

    /**
     * Dự tính mã hồ sơ tiếp theo khi mở form Tạo mới trong tháng hiện hành
     */
    public static function generateNextCode(?\Carbon\Carbon $date = null): string
    {
        $date = $date ?? now();
        $month = $date->format('m');
        $yearShort = $date->format('y');

        $countInMonth = self::withoutGlobalScopes()
            ->whereYear('NgayTrinh', $date->year)
            ->whereMonth('NgayTrinh', $date->month)
            ->count();

        $nextSeq = $countInMonth + 1;

        return sprintf('#HS-%s%s%02d', $month, $yearShort, $nextSeq);
    }

    /**
     * Quan hệ: Đơn vị trình hồ sơ (`don_vi`).
     */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'MaDonVi', 'MaDonVi');
    }

    /**
     * Quan hệ: Người dùng lập và nộp hồ sơ trình (`nguoi_dung`).
     */
    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Các mục chương trình họp đã đưa hồ sơ trình này vào xem xét (`chuong_trinh_hop`).
     */
    public function chuongTrinhHop(): HasMany
    {
        return $this->hasMany(ChuongTrinhHop::class, 'MaHoSo', 'MaHoSo');
    }

    /**
     * Quan hệ N-N: Các nghị quyết ban hành liên quan đến hồ sơ trình (`nghi_quyet_ho_so`).
     */
    public function nghiQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NghiQuyet::class, 'nghi_quyet_ho_so', 'MaHoSo', 'MaNghiQuyet');
    }

    /**
     * Quan hệ N-N: Danh sách tài liệu đính kèm của hồ sơ trình (`tai_lieu_ho_so`).
     */
    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_ho_so', 'MaHoSo', 'MaTaiLieu');
    }

    /**
     * Kiểm tra hồ sơ đã khóa quyền tự chỉnh sửa đối với đơn vị trình (UNIT_REP).
     */
    public function isLockedForUnit(): bool
    {
        return in_array($this->TrangThai, self::UNIT_LOCKED_STATUSES, true);
    }
}
