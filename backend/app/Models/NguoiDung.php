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

    public function getAuthPassword(): string
    {
        return (string) $this->MatKhau;
    }

    public function getPasswordAttribute(): string
    {
        return (string) $this->MatKhau;
    }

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
     * Accessor is_active
     */
    public function getIsActiveAttribute(): bool
    {
        return in_array($this->TrangThai, ['Hoạt động', 'ACTIVE', 'Cho phép']);
    }

    public function vaiTro(): BelongsTo
    {
        return $this->belongsTo(VaiTro::class, 'MaVaiTro', 'MaVaiTro');
    }

    public function donVi(): BelongsTo
    {
        return $this->belongsTo(DonVi::class, 'MaDonVi', 'MaDonVi');
    }

    public function department(): BelongsTo
    {
        return $this->donVi();
    }

    public function thanhVienHdt(): HasOne
    {
        return $this->hasOne(ThanhVienHdt::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function hoSoTrinh(): HasMany
    {
        return $this->hasMany(HoSoTrinh::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function taiLieu(): HasMany
    {
        return $this->hasMany(TaiLieu::class, 'MaNguoiDung', 'MaNguoiDung');
    }

    public function baoCao(): HasMany
    {
        return $this->hasMany(BaoCao::class, 'MaNguoiDung', 'MaNguoiDung');
    }
}

if (!class_exists('App\Models\User', false)) {
    class_alias(NguoiDung::class, 'App\Models\User');
}
