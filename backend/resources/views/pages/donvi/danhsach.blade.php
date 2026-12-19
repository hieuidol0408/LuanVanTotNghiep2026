{{--
  Trang Quản lý Đơn vị trực thuộc (GET /departments — DonViWebController@index).
  Tương ứng lược đồ quan hệ: DON_VI(MaDonVi, TenDonVi, TrangThai).
  Phân quyền: Chỉ ADMIN và CHAIR truy cập.
--}}
@extends('layouts.chinh')

@section('title', 'Quản lý Đơn vị trực thuộc - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6" style="gap: 14px; flex-wrap: wrap;">
        <div>
            <x-thanh-dieu-huong :items="['Quản trị hệ thống' => route('users.index'), 'Quản lý Đơn vị' => null]" />
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">Quản lý Đơn vị trực thuộc (Khoa / Phòng / Trung tâm)</h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Quản lý danh mục bảng <code>DON_VI(MaDonVi, TenDonVi, TrangThai)</code> phục vụ phân quyền &amp; giao nhiệm vụ</p>
        </div>
        <div class="stu-flex stu-items-center stu-gap-2">
            <a href="{{ route('roles.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                <i class="bi bi-shield-lock"></i>
                <span>Vai trò</span>
            </a>
            <a href="{{ route('users.index') }}" class="stu-btn stu-btn-outline" style="height: 38px;">
                <i class="bi bi-people"></i>
                <span>Người dùng</span>
            </a>
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="addDepartmentModal" style="height: 38px; font-weight: 600;">
                <i class="bi bi-building-add"></i>
                <span>Thêm đơn vị mới</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="stu-alert stu-alert-danger stu-mb-4" style="padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 4px;">Không thể lưu thông tin Đơn vị:</div>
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
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Tổng số đơn vị</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-primary); margin-top: 4px;">{{ $stats['total'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-success);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Đang hoạt động</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-success); margin-top: 4px;">{{ $stats['active'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-warning);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Ngưng hoạt động</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-warning); margin-top: 4px;">{{ $stats['inactive'] }}</div>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('departments.index') }}" class="stu-filter-bar">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group stu-filter-field-wide">
                <label class="stu-form-label">Tìm kiếm đơn vị</label>
                <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" placeholder="Mã (#DV-...) hoặc tên đơn vị...">
            </div>
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">Trạng thái</label>
                <select name="status" class="stu-form-control">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="Hoạt động" {{ request('status') === 'Hoạt động' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="Ngưng hoạt động" {{ request('status') === 'Ngưng hoạt động' ? 'selected' : '' }}>Ngưng hoạt động</option>
                </select>
            </div>
            <div class="stu-filter-actions">
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px;">Lọc</button>
                <a href="{{ route('departments.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;">Đặt lại</a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách Đơn vị --}}
    <x-bang-du-lieu>
        <x-slot:thead>
            <tr>
                <th style="width: 85px;">Mã ĐV</th>
                <th>Tên đơn vị (<code>TenDonVi</code>)</th>
                <th style="width: 150px;">Trạng thái (<code>TrangThai</code>)</th>
                <th style="width: 240px;">Liên kết dữ liệu</th>
                <th class="col-actions" style="width: 150px;">Thao tác</th>
            </tr>
        </x-slot:thead>

        @forelse($departments as $d)
            <tr>
                <td class="text-muted fw-semibold">#DV-{{ $d->MaDonVi }}</td>
                <td>
                    <div class="fw-bold text-dark">{{ $d->TenDonVi }}</div>
                </td>
                <td>
                    @if($d->TrangThai === 'Hoạt động')
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-check-circle me-1"></i> Hoạt động
                        </span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border">
                            <i class="bi bi-pause-circle me-1"></i> {{ $d->TrangThai ?: 'Ngưng hoạt động' }}
                        </span>
                    @endif
                </td>
                <td style="font-size: 12px; color: var(--color-text-muted);">
                    <span>{{ $d->nguoi_dung_count }} tài khoản</span>
                    &bull;
                    <span>{{ $d->ho_so_trinh_count }} hồ sơ</span>
                    &bull;
                    <span>{{ $d->phan_cong_nhiem_vu_count }} phân công</span>
                </td>
                <td class="col-actions">
                    <div class="stu-table-actions-group">
                        <button type="button" class="stu-btn stu-btn-outline stu-btn-sm" data-modal-open="editDepartmentModal-{{ $d->MaDonVi }}">
                            <i class="bi bi-pencil"></i> Sửa
                        </button>
                        <form method="POST" action="{{ route('departments.destroy', $d->MaDonVi) }}" onsubmit="return confirm('Bạn có chắc muốn ẩn đơn vị {{ addslashes($d->TenDonVi) }} khỏi danh sách? (Dữ liệu lịch sử vẫn được bảo toàn)');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm">
                                <i class="bi bi-eye-slash"></i> Ẩn
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-5 text-muted">Chưa có dữ liệu đơn vị nào.</td>
            </tr>
        @endforelse
    </x-bang-du-lieu>

    <div class="stu-mt-6" style="width: 100%;">
        {{ $departments->links() }}
    </div>
</div>

{{-- Modal Thêm Đơn vị mới (DON_VI) --}}
<x-hop-thoai id="addDepartmentModal" title="Thêm Đơn Vị Trực Thuộc (DON_VI)" size="md">
    <form method="POST" action="{{ route('departments.store') }}">
        @csrf

        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-weight: 700;">
                Tên đơn vị (<code>TenDonVi</code>) <span style="color: var(--color-danger);">*</span>
            </label>
            <input type="text" name="TenDonVi" required value="{{ old('TenDonVi') }}"
                   class="stu-form-control" placeholder="Ví dụ: Khoa Công nghệ Thực phẩm, Phòng Kế hoạch - Tài chính..." style="height: 38px; font-size: 13px;">
        </div>

        <div class="stu-form-group" style="margin-bottom: 18px;">
            <label class="stu-form-label" style="font-weight: 700;">
                Trạng thái (<code>TrangThai</code>) <span style="color: var(--color-danger);">*</span>
            </label>
            <select name="TrangThai" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                <option value="Hoạt động" {{ old('TrangThai', 'Hoạt động') === 'Hoạt động' ? 'selected' : '' }}>Hoạt động</option>
                <option value="Ngưng hoạt động" {{ old('TrangThai') === 'Ngưng hoạt động' ? 'selected' : '' }}>Ngưng hoạt động</option>
            </select>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
            <button type="submit" class="stu-btn stu-btn-primary">Lưu đơn vị</button>
        </div>
    </form>
</x-hop-thoai>

{{-- Modal Sửa từng Đơn vị --}}
@foreach($departments as $d)
    <x-hop-thoai id="editDepartmentModal-{{ $d->MaDonVi }}" title="Cập Nhật Đơn Vị #DV-{{ $d->MaDonVi }}" size="md">
        <form method="POST" action="{{ route('departments.update', $d->MaDonVi) }}">
            @csrf
            @method('PUT')

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Tên đơn vị (<code>TenDonVi</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <input type="text" name="TenDonVi" required value="{{ $d->TenDonVi }}"
                       class="stu-form-control" style="height: 38px; font-size: 13px;">
            </div>

            <div class="stu-form-group" style="margin-bottom: 18px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Trạng thái (<code>TrangThai</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <select name="TrangThai" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                    <option value="Hoạt động" {{ $d->TrangThai === 'Hoạt động' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="Ngưng hoạt động" {{ $d->TrangThai !== 'Hoạt động' ? 'selected' : '' }}>Ngưng hoạt động</option>
                </select>
            </div>

            <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu thay đổi</button>
            </div>
        </form>
    </x-hop-thoai>
@endforeach
@endsection
