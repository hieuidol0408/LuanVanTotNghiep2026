<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model Người dùng — Đại diện cho bảng `nguoi_dung` (khóa chính: MaNguoiDung).
 *
 * Công dụng:
 * - Kế thừa Authenticatable và tích hợp HasApiTokens (Sanctum) để dùng làm tài khoản đăng nhập cho cả Web Session và API Token.
 * - Dùng `SoftDeletes` để khi ẩn/xóa tài khoản thì vẫn giữ nguyên lịch sử người tạo hồ sơ, phiên họp, báo cáo.
 */
class NguoiDung extends Authenticatable
{
    use SoftDeletes;

    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'nguoi_dung';
    protected $primaryKey = 'MaNguoiDung';

    protected $fillable = [
        'HoTen',
        'email',
        'MatKhau',
        'TrangThai',
        'MaVaiTro',
        'MaDonVi',
    ];

    protected $hidden = [
        'MatKhau',
        'remember_token',
    ];

    /**
     * Khai báo ép kiểu thuộc tính (tự động băm mật khẩu cột `MatKhau`).
     */
    protected function casts(): array
    {
        return [
            'MatKhau' => 'hashed',
        ];
    }

    /**
     * Tên cột chứa mật khẩu xác thực của Laravel
     */
    public function getAuthPasswordName(): string
    {
        return 'MatKhau';
    }

    /**
     * Trả về chuỗi mật khẩu đã băm phục vụ cơ chế xác thực của Laravel.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->MatKhau;
    }

    /**
     * Bí danh `password` trả về cột `MatKhau` để tương thích với API/Guard.
     */
    public function getPasswordAttribute(): string
    {
        return (string) $this->MatKhau;
    }

    /**
     * Bí danh `department_id` trả về mã đơn vị (`MaDonVi`) dạng số nguyên.
     */
    public function getDepartmentIdAttribute(): int
    {
        return (int) $this->MaDonVi;
    }

    /**
     * Intercept where('role', ...) để tự động truy vấn quan hệ vaiTro(TenVaiTro)
     */
    public function newEloquentBuilder($query)
    {
        return new class($query) extends \Illuminate\Database\Eloquent\Builder {
            /**
             * Ghi đè `where('role', ...)` để tự động lọc qua quan hệ `vaiTro.TenVaiTro`.
             */
            public function where($column, $operator = null, $value = null, $boolean = 'and')
            {
                if ($column === 'role') {
                    $val = func_num_args() === 2 ? $operator : $value;
                    return $this->whereHas('vaiTro', function ($q) use ($val) {
                        $q->where('TenVaiTro', $val);
                    });
                }
                return parent::where($column, $operator, $value, $boolean);
            }
        };
    }

    /**
     * Accessor id để tương thích Sanctum và JSON API
     */
    public function getIdAttribute(): int
    {
        return (int) $this->MaNguoiDung;
    }

    /**
     * Accessor full_name để tương thích giao diện và controller
     */
    public function getFullNameAttribute(): string
    {
        return (string) $this->HoTen;
    }

    /**
     * Accessor role để tương thích với ma trận RBAC
     */
    public function getRoleAttribute(): string
    {
        return $this->vaiTro?->TenVaiTro ?? 'MEMBER';
    }

    /**
     * Accessor trả về trạng thái tài khoản có đang hoạt động hay không (hỗ trợ nhãn tiếng Việt và mã tiếng Anh).
     */
    public function getIsActiveAttribute(): bool
    {
        return in_array($this->TrangThai, ['Hoạt động', 'ACTIVE', 'Cho phép']);
    }

    /**
     * Quan hệ: Vai trò RBAC của tài khoản (`vai_tro`).
     */
    public function vaiTro(): BelongsTo
    {
        return $this->belongsTo(VaiTro::class, 'MaVaiTro', 'MaVaiTro');
    }

    /**
     * Quan hệ: Đơn vị công tác của người dùng (`don_vi`).
     */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'MaDonVi', 'MaDonVi');
    }

    /**
     * Quan hệ bí danh tiếng Anh trỏ tới `donVi()` để tương thích code cũ/API.
     */
    public function department(): BelongsTo
    {
        return $this->donVi();
    }

    /**
     * Quan hệ 1-1: Hồ sơ thành viên Hội đồng trường tương ứng nếu có (`thanh_vien_hdt`).
     */
    public function thanhVienHdt(): HasOne
    {
        return $this->hasOne(ThanhVienHdt::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Danh sách hồ sơ trình do người dùng này tạo/nộp (`ho_so_trinh`).
     */
    public function hoSoTrinh(): HasMany
    {
        return $this->hasMany(HoSoTrinh::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Danh sách tài liệu do người dùng tải lên hệ thống (`tai_lieu`).
     */
    public function taiLieu(): HasMany
    {
        return $this->hasMany(TaiLieu::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    /**
     * Quan hệ: Danh sách báo cáo tiến độ do người dùng lập (`bao_cao`).
     */
    public function baoCao(): HasMany
    {
        return $this->hasMany(BaoCao::class, 'MaNguoiDung', 'MaNguoiDung');
    }
}

if (!class_exists('App\Models\User', false)) {
    class_alias(NguoiDung::class, 'App\Models\User');
}
