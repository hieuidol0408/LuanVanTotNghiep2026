<?php

namespace App\Models;


use App\Models\Concerns\AssignsSequentialId;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Nghị quyết HĐT — Đại diện cho bảng `nghi_quyet` (khóa chính: MaNghiQuyet).
 *
 * Công dụng:
 * - Lưu toàn văn Nghị quyết được ban hành từ phiên họp (SoNghiQuyet, TrichYeu, NoiDung, TrangThai: Dự thảo -> Đã ký ban hành -> Đã công bố hiệu lực).
 * - Liên kết N-N với Hồ sơ trình (`nghi_quyet_ho_so`), Nội dung biểu quyết (`nghi_quyet_bieu_quyet`), Tài liệu (`tai_lieu_nghi_quyet`) và phân rã ra nhiều Nhiệm vụ (`nhiemVu`).
 */
class NghiQuyet extends Model
{
    use AssignsSequentialId;
    use SoftDeletes;

    public $incrementing = false;

    protected $table = 'nghi_quyet';
    protected $primaryKey = 'MaNghiQuyet';
    public $timestamps = false;

    protected $fillable = [
        'SoNghiQuyet',
        'NgayBanHanh',
        'TrichYeu',
        'NoiDung',
        'TrangThai',
        'MaPhienHop',
    ];

    protected $casts = [
        'NgayBanHanh' => 'date',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` để tự động ẩn các nghị quyết có trạng thái 'Đã ẩn'.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('nghi_quyet.TrangThai', '!=', 'Đã ẩn');
        });
    }

    /**
     * Chuẩn hóa trạng thái nghị quyết sang nhãn tiếng Việt hiển thị trên giao diện.
     */
    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'DRAFT' => 'Dự thảo',
            'SIGNED' => 'Đã ký ban hành',
            'PUBLISHED' => 'Đã công bố',
            default => (string) ($value ?: 'Dự thảo'),
        };
    }

    /**
     * Chuẩn hóa mã trạng thái gốc ('DRAFT' | 'SIGNED' | 'PUBLISHED') phục vụ API và kiểm tra quyền.
     */
    public function rawStatusCode(): string
    {
        $raw = strtoupper(trim((string) ($this->getRawOriginal('TrangThai') ?? '')));
        return match ($raw) {
            'DRAFT', 'DỰ THẢO' => 'DRAFT',
            'SIGNED', 'ĐÃ KÝ', 'ĐÃ KÝ BAN HÀNH' => 'SIGNED',
            'PUBLISHED', 'ĐÃ CÔNG BỐ', 'ĐÃ CÔNG BỐ HIỆU LỰC' => 'PUBLISHED',
            default => $raw ?: 'DRAFT',
        };
    }

    /**
     * Quan hệ: Phiên họp làm căn cứ ban hành nghị quyết (`phien_hop`).
     */
    public function phienHop(): BelongsTo
    {
        return $this->belongsTo(PhienHop::class, 'MaPhienHop', 'MaPhienHop');
    }

    /**
     * Quan hệ N-N: Danh sách hồ sơ trình nguồn gốc của nghị quyết (`nghi_quyet_ho_so`).
     */
    public function hoSoTrinh(): BelongsToMany
    {
        return $this->belongsToMany(HoSoTrinh::class, 'nghi_quyet_ho_so', 'MaNghiQuyet', 'MaHoSo');
    }

    /**
     * Quan hệ N-N: Danh sách nội dung biểu quyết đã thông qua nghị quyết (`nghi_quyet_bieu_quyet`).
     */
    public function noiDungBieuQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NoiDungBieuQuyet::class, 'nghi_quyet_bieu_quyet', 'MaNghiQuyet', 'MaNoiDung');
    }

    /**
     * Quan hệ: Danh sách nhiệm vụ được phân rã từ nghị quyết (`nhiem_vu`).
     */
    public function nhiemVu(): HasMany
    {
        return $this->hasMany(NhiemVu::class, 'MaNghiQuyet', 'MaNghiQuyet');
    }

    /**
     * Quan hệ N-N: Danh sách tài liệu/file PDF ban hành đính kèm nghị quyết (`tai_lieu_nghi_quyet`).
     */
    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_nghi_quyet', 'MaNghiQuyet', 'MaTaiLieu');
    }

    /**
     * Chỉ lấy các Nghị quyết thuộc những Phiên họp đã kết thúc.
     * (Quy định phản biện: không hiển thị nghị quyết nếu phiên họp vẫn đang diễn ra/chưa kết thúc).
     */
    public function scopeFromEndedMeetings($query)
    {
        return $query->whereHas('phienHop', fn ($q) => $q->ended());
    }

    /**
     * Tổng hợp tình hình thực hiện các nhiệm vụ phân rã từ Nghị quyết này.
     * Chuỗi truy xuất đúng chuẩn khóa ngoại: NghiQuyet -> nhiemVu -> phanCongNhiemVu -> baoCao.
     */
    public function executionSummary(): array
    {
        $tasks = $this->relationLoaded('nhiemVu')
            ? $this->nhiemVu
            : $this->nhiemVu()->with('phanCongNhiemVu.baoCao')->get();

        $total = $tasks->count();
        $completed = 0;
        $inProgress = 0;
        $assigned = 0;
        $overdue = 0;
        $dueSoon = 0;
        $progressSum = 0;

        foreach ($tasks as $task) {
            // Mỗi nhiệm vụ lấy % tiến độ mới nhất từ báo cáo thông qua bảng phân công
            $progressSum += $task->currentProgress();
            $status = $task->normalizedStatusKey();

            if ($status === 'COMPLETED') {
                $completed++;
            } elseif ($status === 'OVERDUE') {
                $overdue++;
            } elseif ($status === 'IN_PROGRESS') {
                $inProgress++;
            } else {
                $assigned++;
            }

            if ($task->isDueSoon()) {
                $dueSoon++;
            }
        }

        // % tiến độ tổng thể của Nghị quyết = trung bình cộng % tiến độ của các nhiệm vụ con
        $overallProgress = $total > 0 ? round($progressSum / $total, 1) : 0;

        return [
            'total_tasks' => $total,
            'completed_tasks' => $completed,
            'in_progress_tasks' => $inProgress,
            'assigned_tasks' => $assigned,
            'overdue_tasks' => $overdue,
            'due_soon_tasks' => $dueSoon,
            'overall_progress' => $overallProgress,
        ];
    }

    /**
     * Lấy toàn bộ Nghị quyết còn hiệu lực hiển thị (bao gồm cả dự thảo vừa tạo, đã ký và đã công bố)
     * để liên kết làm "Nghị quyết căn cứ ban hành" khi giao hoặc cập nhật nhiệm vụ.
     */
    public static function availableForTaskAssignment(): Collection
    {
        return static::fromEndedMeetings()
            ->orderByDesc('MaNghiQuyet')
            ->get(['MaNghiQuyet', 'SoNghiQuyet', 'TrichYeu', 'TrangThai', 'NgayBanHanh', 'MaPhienHop']);
    }
}
