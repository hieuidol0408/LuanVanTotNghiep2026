{{--
  Trang Quản trị Tài khoản & Phân quyền RBAC (GET /users — NguoiDungWebController@index).
  Phân quyền: Chỉ ADMIN truy cập; cho phép tạo/sửa/khóa tài khoản và gán 7 vai trò & đơn vị công tác.
--}}
@extends('layouts.chinh')

@section('title', 'Quản lý Tài khoản & Phân quyền - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6">
        <div>
            <x-thanh-dieu-huong :items="['Quản lý người dùng' => null]" />
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">Quản trị Người dùng &amp; Phân quyền (RBAC)</h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Danh sách tài khoản và vai trò trong hệ thống Quản lý Hội đồng trường STU</p>
        </div>
        @if(auth()->user() && auth()->user()->role === 'ADMIN')
            <div class="stu-flex stu-items-center stu-gap-2" style="flex-wrap: wrap;">
                <a href="{{ route('departments.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                    <i class="bi bi-building"></i>
                    <span>Đơn vị</span>
                </a>
                <a href="{{ route('roles.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                    <i class="bi bi-shield-lock"></i>
                    <span>Vai trò</span>
                </a>
                <button type="button" class="stu-btn stu-btn-primary" data-modal-open="addUserModal" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; box-shadow: 0 2px 4px rgba(0, 58, 140, 0.2);">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Thêm người dùng mới</span>
                </button>
            </div>
        @endif
    </div>

    @if ($errors->any())
        <div class="stu-alert stu-alert-danger stu-mb-4" style="padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 6px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span>Không thể tạo tài khoản người dùng:</span>
            </div>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bộ lọc --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('users.index') }}" class="stu-filter-bar">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group stu-filter-field-wide">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm người dùng</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" style="padding-left: 36px;" placeholder="Mã (#ND-...), họ tên hoặc email...">
                </div>
            </div>
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Vai trò RBAC</span>
                </label>
                <select name="role_id" class="stu-form-control">
                    <option value="">-- Tất cả vai trò --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->MaVaiTro }}" {{ request('role_id') == $r->MaVaiTro ? 'selected' : '' }}>
                            {{ \App\Support\RolePermissions::label($r->TenVaiTro) }} ({{ $r->TenVaiTro }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Đơn vị công tác</span>
                </label>
                <select name="department_id" class="stu-form-control">
                    <option value="">-- Tất cả đơn vị --</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->MaDonVi }}" {{ request('department_id') == $d->MaDonVi ? 'selected' : '' }}>
                            {{ $d->TenDonVi }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="stu-filter-actions">
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('users.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách người dùng --}}
    <x-bang-du-lieu>
        <x-slot:thead>
            <tr>
                <th style="width: 58px;">Mã</th>
                <th>Họ và tên</th>
                <th>Email đăng nhập</th>
                <th>Vai trò RBAC</th>
                <th>Đơn vị</th>
                <th style="width: 118px;">Trạng thái</th>
                <th class="col-actions" style="width: 132px;">Thao tác</th>
            </tr>
        </x-slot:thead>

        @forelse($users as $u)
            <tr>
                <td class="text-muted fw-semibold" style="white-space: nowrap;">#{{ $u->MaNguoiDung }}</td>
                <td>
                    <div class="fw-bold text-dark">{{ $u->HoTen }}</div>
                    @if($u->thanhVienHdt)
                        <span class="badge bg-light text-primary border small">Thành viên HĐT</span>
                    @endif
                </td>
                <td style="max-width: 210px; word-break: break-word;">
                    <div class="text-dark">{{ $u->email }}</div>
                </td>
                <td style="max-width: 190px;">
                    @php $userRoleCode = $u->vaiTro?->TenVaiTro ?? 'MEMBER'; @endphp
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="white-space: normal; text-align: left; line-height: 1.25;">
                        {{ \App\Support\RolePermissions::label($userRoleCode) }} ({{ $userRoleCode }})
                    </span>
                </td>
                <td style="max-width: 175px;">
                    <div class="text-muted small">{{ $u->donVi?->TenDonVi ?? '--' }}</div>
                </td>
                <td style="white-space: nowrap;">
                    @if($u->is_active)
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-check-circle me-1"></i> Hoạt động
                        </span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                            <i class="bi bi-lock-fill me-1"></i> Khóa
                        </span>
                    @endif
                </td>
                <td class="col-actions">
                    @if(auth()->user() && auth()->user()->role === 'ADMIN')
                        <div class="stu-table-actions-group">
                            <button type="button" class="stu-btn stu-btn-outline stu-btn-sm" data-modal-open="editUserModal-{{ $u->MaNguoiDung }}" title="Cập nhật tài khoản">
                                <i class="bi bi-pencil"></i> Sửa
                            </button>
                            @if(auth()->user()->MaNguoiDung !== $u->MaNguoiDung)
                                <form method="POST" action="{{ route('users.destroy', $u->MaNguoiDung) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn tài khoản {{ $u->HoTen }} khỏi giao diện? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm" title="Ẩn người dùng (Bảo toàn dữ liệu)">
                                        <i class="bi bi-eye-slash"></i> Ẩn
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        <span class="text-muted small">--</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center py-5 text-muted">
                    Không tìm thấy tài khoản người dùng nào.
                </td>
            </tr>
        @endforelse
    </x-bang-du-lieu>

    <div class="stu-mt-6" style="width: 100%;">
        {{ $users->links() }}
    </div>

    {{-- Modal Thêm người dùng mới chỉ dành cho Quản trị viên hệ thống (ADMIN) --}}
    @if(auth()->user() && auth()->user()->role === 'ADMIN')
        <x-hop-thoai id="addUserModal" title="Thêm Người Dùng & Phân Quyền Mới" size="md">
            <form method="POST" action="{{ route('users.store') }}">
                @csrf
                <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Họ và tên người dùng <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="text" name="HoTen" required class="stu-form-control" placeholder="Ví dụ: TS. Nguyễn Văn A" value="{{ old('HoTen') }}">
                </div>

                <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Email STU (Tên đăng nhập) <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="email" name="email" required class="stu-form-control" placeholder="nguyenvana@stu.edu.vn" value="{{ old('email') }}">
                    <small style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: block;">Địa chỉ email dùng để đăng nhập hệ thống và là duy nhất (BR-01).</small>
                </div>

                <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Mật khẩu khởi tạo <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="password" name="password" required minlength="6" class="stu-form-control" placeholder="Tối thiểu 6 ký tự (Mặc định: stu@2026)">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Vai trò RBAC <span style="color: #dc2626;">*</span>
                        </label>
                        <select name="MaVaiTro" id="addUserRoleSelect" required class="stu-form-control">
                            <option value="">-- Chọn vai trò --</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->MaVaiTro }}" data-role-code="{{ strtoupper(trim((string) $r->TenVaiTro)) }}" {{ old('MaVaiTro') == $r->MaVaiTro ? 'selected' : '' }}>
                                    {{ \App\Support\RolePermissions::label($r->TenVaiTro) }} ({{ $r->TenVaiTro }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Đơn vị công tác <span style="color: #dc2626;">*</span>
                        </label>
                        <select name="MaDonVi" id="addUserDeptSelect" required class="stu-form-control">
                            <option value="">-- Chọn đơn vị --</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->MaDonVi }}" data-dept-name="{{ mb_strtolower(trim((string) $d->TenDonVi), 'UTF-8') }}" {{ old('MaDonVi') == $d->MaDonVi ? 'selected' : '' }}>
                                    {{ $d->TenDonVi }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 20px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Trạng thái tài khoản
                    </label>
                    <select name="TrangThai" class="stu-form-control">
                        <option value="Hoạt động" selected>Hoạt động (Cho phép đăng nhập ngay)</option>
                        <option value="Khóa">Khóa tài khoản</option>
                    </select>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                    <button type="submit" class="stu-btn stu-btn-primary" style="box-shadow: 0 1px 3px rgba(0, 58, 140, 0.2);">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Lưu &amp; Tạo tài khoản</span>
                    </button>
                </div>
            </form>
        </x-hop-thoai>

        {{-- Danh sách Modal Chỉnh sửa từng Người dùng --}}
        @foreach($users as $u)
            <x-hop-thoai id="editUserModal-{{ $u->MaNguoiDung }}" title="Cập Nhật Người Dùng: {{ $u->HoTen }}" size="md">
                <form method="POST" action="{{ route('users.update', $u->MaNguoiDung) }}">
                    @csrf
                    @method('PUT')

                    <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Họ và tên <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="text" name="HoTen" required class="stu-form-control" value="{{ old('HoTen', $u->HoTen) }}">
                    </div>

                    <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Email STU (Tên đăng nhập) <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="email" name="email" required class="stu-form-control" value="{{ old('email', $u->email) }}">
                    </div>

                    <div class="stu-form-group stu-mb-4" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Mật khẩu mới (Bỏ trống nếu giữ nguyên)
                        </label>
                        <input type="password" name="password" minlength="6" class="stu-form-control" placeholder="Nhập nếu muốn đổi mật khẩu">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                                Vai trò RBAC <span style="color: #dc2626;">*</span>
                            </label>
                            <select name="MaVaiTro" required class="stu-form-control">
                                @foreach($roles as $r)
                                    <option value="{{ $r->MaVaiTro }}" {{ old('MaVaiTro', $u->MaVaiTro) == $r->MaVaiTro ? 'selected' : '' }}>
                                        {{ \App\Support\RolePermissions::label($r->TenVaiTro) }} ({{ $r->TenVaiTro }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                                Đơn vị công tác <span style="color: #dc2626;">*</span>
                            </label>
                            <select name="MaDonVi" required class="stu-form-control">
                                @foreach($departments as $d)
                                    <option value="{{ $d->MaDonVi }}" {{ old('MaDonVi', $u->MaDonVi) == $d->MaDonVi ? 'selected' : '' }}>
                                        {{ $d->TenDonVi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 20px;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Trạng thái tài khoản
                        </label>
                        <select name="TrangThai" class="stu-form-control">
                            <option value="Hoạt động" {{ old('TrangThai', $u->TrangThai) === 'Hoạt động' ? 'selected' : '' }}>Hoạt động</option>
                            <option value="Khóa" {{ old('TrangThai', $u->TrangThai) === 'Khóa' ? 'selected' : '' }}>Khóa tài khoản</option>
                        </select>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                        <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                        <button type="submit" class="stu-btn stu-btn-primary">Lưu cập nhật</button>
                    </div>
                </form>
            </x-hop-thoai>
        @endforeach

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('create') === '1' || urlParams.get('add') === '1' @if($errors->any()) || !urlParams.get('edit_user') @endif) {
                    if (window.STUModal) {
                        window.STUModal.open('addUserModal');
                    }
                } else if (urlParams.get('edit_user')) {
                    if (window.STUModal) {
                        window.STUModal.open('editUserModal-' + urlParams.get('edit_user'));
                    }
                }

                // Tự động gợi ý Đơn vị công tác khớp với Vai trò RBAC khi tạo tài khoản mới
                const roleSel = document.getElementById('addUserRoleSelect');
                const deptSel = document.getElementById('addUserDeptSelect');
                if (roleSel && deptSel) {
                    const roleDeptKeywords = {
                        CHAIR: ['hội đồng trường'],
                        SECRETARY: ['hội đồng trường'],
                        RECTOR_OFFICE: ['hiệu trưởng'],
                        ADMIN: ['trung tâm cntt', 'công nghệ thông tin']
                    };
                    roleSel.addEventListener('change', function () {
                        const opt = roleSel.options[roleSel.selectedIndex];
                        const code = opt ? (opt.getAttribute('data-role-code') || '').trim() : '';
                        const keywords = roleDeptKeywords[code];
                        if (!keywords) return;
                        for (const kw of keywords) {
                            const match = Array.from(deptSel.options).find((o) =>
                                (o.getAttribute('data-dept-name') || '').includes(kw)
                            );
                            if (match) {
                                deptSel.value = match.value;
                                break;
                            }
                        }
                    });
                }
            });
        </script>
    @endif
</div>
@endsection
