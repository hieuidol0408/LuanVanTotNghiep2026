{{--
  Trang Quản lý Vai trò hệ thống RBAC (GET /roles — VaiTroWebController@index).
  Tương ứng lược đồ quan hệ: VAI_TRO(MaVaiTro, TenVaiTro, MoTa).
  Phân quyền: Chỉ ADMIN và CHAIR truy cập.
--}}
@extends('layouts.chinh')

@section('title', 'Quản lý Vai trò hệ thống - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6" style="gap: 14px; flex-wrap: wrap;">
        <div>
            <x-thanh-dieu-huong :items="['Quản trị hệ thống' => route('users.index'), 'Quản lý Vai trò' => null]" />
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">Quản lý Vai trò hệ thống (RBAC)</h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Quản lý danh mục bảng <code>VAI_TRO(MaVaiTro, TenVaiTro, MoTa)</code> dùng cho phân quyền người dùng</p>
        </div>
        <div class="stu-flex stu-items-center stu-gap-2">
            <a href="{{ route('departments.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                <i class="bi bi-building"></i>
                <span>Đơn vị</span>
            </a>
            <a href="{{ route('users.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                <i class="bi bi-people"></i>
                <span>Người dùng</span>
            </a>
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="addRoleModal" style="height: 38px; font-weight: 600;">
                <i class="bi bi-shield-plus"></i>
                <span>Thêm vai trò mới</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="stu-alert stu-alert-danger stu-mb-4" style="padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 4px;">Không thể lưu thông tin Vai trò:</div>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Thống kê nhanh --}}
    <div class="stu-grid stu-grid-cols-3 stu-mb-6" style="gap: 16px;">
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-primary);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Tổng số vai trò</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-primary); margin-top: 4px;">{{ $stats['total'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-success);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Vai trò lõi RBAC</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-success); margin-top: 4px;">{{ $stats['core'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-info, #0284c7);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Vai trò mở rộng</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-info, #0284c7); margin-top: 4px;">{{ $stats['custom'] }}</div>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('roles.index') }}" class="stu-grid" style="grid-template-columns: 1fr auto auto; gap: 14px; align-items: flex-end;">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">Tìm kiếm vai trò</label>
                <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" placeholder="Mã (#VT-...), tên vai trò hoặc mô tả...">
            </div>
            <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px;">Tìm</button>
            <a href="{{ route('roles.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;">Đặt lại</a>
        </form>
    </div>

    {{-- Bảng danh sách Vai trò --}}
    <x-bang-du-lieu>
        <x-slot:thead>
            <tr>
                <th style="width: 85px;">Mã VT</th>
                <th style="width: 210px;">Tên vai trò (<code>TenVaiTro</code>)</th>
                <th>Mô tả chức năng (<code>MoTa</code>)</th>
                <th style="width: 130px;">Tài khoản gán</th>
                <th class="col-actions" style="width: 150px;">Thao tác</th>
            </tr>
        </x-slot:thead>

        @forelse($roles as $r)
            @php
                $isCore = in_array(strtoupper(trim((string) $r->TenVaiTro)), $coreRoleCodes ?? [], true);
            @endphp
            <tr>
                <td class="text-muted fw-semibold">#VT-{{ $r->MaVaiTro }}</td>
                <td>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 12px;">
                        {{ $r->TenVaiTro }}
                    </span>
                    @if($isCore)
                        <div class="small text-muted mt-1" style="font-size: 11px;">Vai trò lõi RBAC</div>
                    @endif
                </td>
                <td>
                    <div class="text-dark" style="font-size: 13px;">{{ $r->MoTa ?: '—' }}</div>
                </td>
                <td style="font-size: 12.5px; color: var(--color-text-muted);">
                    <strong>{{ $r->nguoi_dung_count }}</strong> tài khoản
                </td>
                <td class="col-actions">
                    <div class="stu-table-actions-group">
                        <button type="button" class="stu-btn stu-btn-outline stu-btn-sm" data-modal-open="editRoleModal-{{ $r->MaVaiTro }}">
                            <i class="bi bi-pencil"></i> Sửa
                        </button>
                        @if(! $isCore)
                            <form method="POST" action="{{ route('roles.destroy', $r->MaVaiTro) }}" onsubmit="return confirm('Bạn có chắc muốn ẩn vai trò {{ addslashes($r->TenVaiTro) }}? (Dữ liệu lịch sử vẫn được bảo toàn)');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm">
                                    <i class="bi bi-eye-slash"></i> Ẩn
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-5 text-muted">Chưa có dữ liệu vai trò nào.</td>
            </tr>
        @endforelse
    </x-bang-du-lieu>

    <div class="stu-mt-6" style="width: 100%;">
        {{ $roles->links() }}
    </div>
</div>

{{-- Modal Thêm Vai trò mới (VAI_TRO) --}}
<x-hop-thoai id="addRoleModal" title="Thêm Vai Trò Hệ Thống (VAI_TRO)" size="md">
    <form method="POST" action="{{ route('roles.store') }}">
        @csrf

        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-weight: 700;">
                Tên / Mã vai trò (<code>TenVaiTro</code>) <span style="color: var(--color-danger);">*</span>
            </label>
            <input type="text" name="TenVaiTro" required value="{{ old('TenVaiTro') }}"
                   class="stu-form-control" placeholder="Ví dụ: AUDITOR, SUPERVISOR, GUEST_VIEWER..." style="height: 38px; font-size: 13px;">
        </div>

        <div class="stu-form-group" style="margin-bottom: 18px;">
            <label class="stu-form-label" style="font-weight: 700;">
                Mô tả vai trò (<code>MoTa</code>)
            </label>
            <textarea name="MoTa" rows="3" class="stu-form-control" placeholder="Mô tả phạm vi quyền hạn và nhiệm vụ của vai trò này...">{{ old('MoTa') }}</textarea>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
            <button type="submit" class="stu-btn stu-btn-primary">Lưu vai trò</button>
        </div>
    </form>
</x-hop-thoai>

{{-- Modal Sửa từng Vai trò --}}
@foreach($roles as $r)
    @php
        $isCore = in_array(strtoupper(trim((string) $r->TenVaiTro)), $coreRoleCodes ?? [], true);
    @endphp
    <x-hop-thoai id="editRoleModal-{{ $r->MaVaiTro }}" title="Cập Nhật Vai Trò #VT-{{ $r->MaVaiTro }}" size="md">
        <form method="POST" action="{{ route('roles.update', $r->MaVaiTro) }}">
            @csrf
            @method('PUT')

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Tên / Mã vai trò (<code>TenVaiTro</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <input type="text" name="TenVaiTro" required value="{{ $r->TenVaiTro }}"
                       {{ $isCore ? 'readonly' : '' }}
                       class="stu-form-control" style="height: 38px; font-size: 13px; {{ $isCore ? 'background: var(--color-bg-subtle);' : '' }}">
                @if($isCore)
                    <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px;">
                        Mã vai trò lõi RBAC được bảo vệ cố định để đảm bảo phân quyền hệ thống; bạn có thể cập nhật phần Mô tả bên dưới.
                    </div>
                @endif
            </div>

            <div class="stu-form-group" style="margin-bottom: 18px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Mô tả vai trò (<code>MoTa</code>)
                </label>
                <textarea name="MoTa" rows="3" class="stu-form-control">{{ $r->MoTa }}</textarea>
            </div>

            <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu thay đổi</button>
            </div>
        </form>
    </x-hop-thoai>
@endforeach
@endsection
