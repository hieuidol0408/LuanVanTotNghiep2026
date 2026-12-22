<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Nội dung biểu quyết — Đại diện cho bảng `noi_dung_bieu_quyet` (khóa chính: MaNoiDung).
 *
 * Công dụng:
 * - Quản lý các vấn đề được đưa ra bỏ phiếu trong từng mục của Chương trình họp (`MaChuongTrinh`).
 * - Cung cấp hàm `calculateStats()` tính toán thống nhất tỷ lệ phiếu (BR-07, BR-09) và xử lý trường hợp hòa phiếu (tie_decision).
 */
class NoiDungBieuQuyet extends Model
{
    use SoftDeletes;

    /**
     * Chỉ Chủ tịch HĐT (CHAIR) và Thư ký HĐT (SECRETARY) được quyền tạo/mở/đóng cổng biểu quyết
     * và chốt kết quả khi hòa phiếu. Tuyệt đối không cấp quyền này cho Quản trị hệ thống (ADMIN).
     */
    public const MODERATOR_ROLES = ['CHAIR', 'SECRETARY'];

    protected $table = 'noi_dung_bieu_quyet';
    protected $primaryKey = 'MaNoiDung';
    public $timestamps = false;

    protected $fillable = [
        'NoiDung',
        'ThoiGianMo',
        'ThoiGianDong',
        'TrangThai',
        'KetQuaBieuQuyet',
        'KetQua',
        'GhiChu',
        'MaChuongTrinh',
    ];

    protected $casts = [
        'ThoiGianMo' => 'datetime',
        'ThoiGianDong' => 'datetime',
    ];

    /**
     * Khởi tạo Global Scope `not_hidden` để tự động ẩn các nội dung biểu quyết có trạng thái 'Đã ẩn'.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('not_hidden', function ($builder) {
            $builder->where('noi_dung_bieu_quyet.TrangThai', '!=', 'Đã ẩn');
        });
    }

    /**
     * Chuẩn hóa trạng thái biểu quyết sang nhãn tiếng Việt hiển thị trên giao diện.
     */
    public function getTrangThaiAttribute($value): string
    {
        return match (strtoupper(trim((string) $value))) {
            'PENDING' => 'Chưa mở',
            'OPENING' => 'Đang mở',
            'CLOSED' => 'Đã đóng',
            default => (string) ($value ?: 'Chưa mở'),
        };
    }

    /**
     * Quan hệ: Mục chương trình họp gắn với nội dung biểu quyết này (`chuong_trinh_hop`).
     */
    public function chuongTrinhHop(): BelongsTo
    {
        return $this->belongsTo(ChuongTrinhHop::class, 'MaChuongTrinh', 'MaChuongTrinh');
    }

    /**
     * Quan hệ: Danh sách toàn bộ lá phiếu đã bỏ cho nội dung biểu quyết này (`ket_qua_bieu_quyet`).
     */
    public function ketQuaBieuQuyet(): HasMany
    {
        return $this->hasMany(KetQuaBieuQuyet::class, 'MaNoiDung', 'MaNoiDung');
    }

    /**
     * Quan hệ N-N: Các nghị quyết liên kết tới kết quả biểu quyết này (`nghi_quyet_bieu_quyet`).
     */
    public function nghiQuyet(): BelongsToMany
    {
        return $this->belongsToMany(NghiQuyet::class, 'nghi_quyet_bieu_quyet', 'MaNoiDung', 'MaNghiQuyet');
    }

    /**
     * Quan hệ N-N: Danh sách tài liệu tham khảo đính kèm nội dung biểu quyết (`tai_lieu_bieu_quyet`).
     */
    public function taiLieu(): BelongsToMany
    {
        return $this->belongsToMany(TaiLieu::class, 'tai_lieu_bieu_quyet', 'MaNoiDung', 'MaTaiLieu');
    }

    /**
     * Đọc an toàn metadata JSON trong cột GhiChu (giữ nguyên ghi chú văn bản thuần nếu có).
     */
    public function decodeMeta(): array
    {
        $raw = trim((string) ($this->GhiChu ?? ''));
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : ['notes' => $raw];
    }

    /**
     * Kiểm tra vai trò có thẩm quyền điều hành biểu quyết (Chỉ CHAIR hoặc SECRETARY; luôn từ chối ADMIN).
     */
    public static function isModeratorRole(?string $role): bool
    {
        $normalized = strtoupper(trim((string) $role));

        return $normalized !== 'ADMIN' && in_array($normalized, self::MODERATOR_ROLES, true);
    }

    /**
     * Kiểm tra người dùng có quyền quyết định thông qua / không thông qua khi hòa phiếu:
     * - Bắt buộc là CHAIR hoặc SECRETARY (Admin tuyệt đối không có quyền).
     * - Thuộc về chính người đã mở cổng hoặc người đã tạo nội dung biểu quyết.
     */
    public function canUserDecideTie(?object $user): bool
    {
        if (! $user || ! self::isModeratorRole($user->role)) {
            return false;
        }

        $meta = $this->decodeMeta();
        $ownerId = $meta['opened_by_user_id'] ?? ($meta['created_by_user_id'] ?? null);

        if (! $ownerId) {
            return true;
        }

        if ((int) $user->MaNguoiDung === (int) $ownerId) {
            return true;
        }

        // Trường hợp dữ liệu cũ trước đây do ADMIN mở cổng: không cho ADMIN chốt, cho phép CHAIR/SECRETARY xử lý
        $owner = NguoiDung::find($ownerId);
        if ($owner && ! self::isModeratorRole($owner->role)) {
            return true;
        }

        return false;
    }

    /**
     * Tính toán thống kê kiểm phiếu thống nhất trên toàn hệ thống theo Quy chế (BR-07, BR-09):
     * - Tỷ lệ % luôn tính trên tổng số thành viên chính thức có quyền biểu quyết và có mặt tại phiên họp
     *   (fallback về tổng phiếu đã bỏ nếu phiên họp chưa điểm danh ai có mặt).
     * - Khi số phiếu Tán thành == Không tán thành (> 0) là trường hợp hòa phiếu (is_tied),
     *   kết quả cuối cùng do người mở cổng biểu quyết quyết định (tie_decision: PASSED | REJECTED).
     */
    public function calculateStats(?int $presentOfficialCount = null): array
    {
        $meta = $this->decodeMeta();
        $votingType = $meta['voting_type'] ?? 'SECRET'; // SECRET = bỏ phiếu kín (mặc định), OPEN = công khai
        $passThreshold = (int) ($meta['pass_threshold'] ?? 50); // Ngưỡng % tán thành tối thiểu để thông qua (mặc định >= 50%)

        // Ưu tiên dùng quan hệ đã eager-load để tránh query N+1
        $votes = $this->relationLoaded('ketQuaBieuQuyet')
            ? $this->ketQuaBieuQuyet
            : $this->ketQuaBieuQuyet()->get();

        // Đếm số lượng từng loại lá phiếu (hỗ trợ cả mã tiếng Anh lẫn nhãn tiếng Việt trong DB)
        $totalVotes = $votes->count();
        $agreeVotes = $votes->filter(fn ($v) => in_array($v->LuaChon, ['VOTE_FOR', 'Tán thành']))->count();
        $disagreeVotes = $votes->filter(fn ($v) => in_array($v->LuaChon, ['VOTE_AGAINST', 'Không tán thành']))->count();
        $abstainVotes = $votes->filter(fn ($v) => in_array($v->LuaChon, ['VOTE_ABSTAIN', 'Không có ý kiến', 'Không ý kiến']))->count();

        // Xác định mẫu số: tổng số thành viên HĐT chính thức (CoQuyenBieuQuyet = 1) đã điểm danh "Có mặt" trong phiên họp
        if ($presentOfficialCount === null) {
            $phienHop = $this->chuongTrinhHop?->phienHop;
            if ($phienHop && $phienHop->relationLoaded('thamDu')) {
                $presentOfficialCount = $phienHop->thamDu->filter(function ($att) {
                    $hasRight = (bool) ($att->thanhVienHdt?->CoQuyenBieuQuyet ?? true);
                    $isPresent = in_array($att->TrangThaiThamDu, ['PRESENT', 'Có mặt']);
                    return $hasRight && $isPresent;
                })->count();
            } elseif ($phienHop) {
                $presentOfficialCount = ThamDu::where('MaPhienHop', $phienHop->MaPhienHop)
                    ->whereIn('TrangThaiThamDu', ['PRESENT', 'Có mặt'])
                    ->whereHas('thanhVienHdt', function ($q) {
                        $q->where(function ($sub) {
                            $sub->whereNull('CoQuyenBieuQuyet')
                                ->orWhere('CoQuyenBieuQuyet', 1);
                        });
                    })
                    ->count();
            } else {
                $presentOfficialCount = 0;
            }
        }

        // Quy đổi % theo số đại biểu có mặt (nếu chưa có ai điểm danh có mặt thì lấy tổng số phiếu đã thu làm mẫu số)
        $denominator = $presentOfficialCount > 0 ? $presentOfficialCount : max($totalVotes, 1);
        $agreePercent = $totalVotes > 0 ? round(($agreeVotes / $denominator) * 100, 1) : 0;
        $disagreePercent = $totalVotes > 0 ? round(($disagreeVotes / $denominator) * 100, 1) : 0;
        $abstainPercent = $totalVotes > 0 ? round(($abstainVotes / $denominator) * 100, 1) : 0;

        // Xử lý hòa phiếu (Tán thành == Không tán thành > 0): chưa tự kết luận mà chờ Chủ tọa/người mở cổng chốt
        $isTied = $agreeVotes > 0 && $agreeVotes === $disagreeVotes;
        $tieDecision = $meta['tie_decision'] ?? null; // 'PASSED' | 'REJECTED' | null

        if ($isTied && $tieDecision !== null) {
            $isPassed = $tieDecision === 'PASSED';
        } elseif ($isTied) {
            $isPassed = false; // Đang chờ người chủ trì quyết định hòa phiếu
        } else {
            $isPassed = $agreePercent >= $passThreshold; // Đạt ngưỡng >= passThreshold% thì Thông qua
        }

        return [
            'total' => $totalVotes,
            'present_count' => $presentOfficialCount,
            'agree' => $agreeVotes,
            'agree_percent' => $agreePercent,
            'disagree' => $disagreeVotes,
            'disagree_percent' => $disagreePercent,
            'abstain' => $abstainVotes,
            'abstain_percent' => $abstainPercent,
            'pass_threshold' => $passThreshold,
            'voting_type' => $votingType,
            'is_tied' => $isTied,
            'tie_decision' => $tieDecision,
            'needs_tie_decision' => $isTied && $tieDecision === null,
            'created_by_user_id' => $meta['created_by_user_id'] ?? null,
            'created_by_name' => $meta['created_by_name'] ?? null,
            'opened_by_user_id' => $meta['opened_by_user_id'] ?? null,
            'opened_by_name' => $meta['opened_by_name'] ?? null,
            'decided_by_name' => $meta['decided_by_name'] ?? null,
            'decided_at' => $meta['decided_at'] ?? null,
            'is_passed' => $isPassed,
        ];
    }
}
