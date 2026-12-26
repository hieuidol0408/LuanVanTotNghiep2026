{{--
  Trang Danh sách Thành viên Hội đồng trường STU Khóa IV (GET /members — ThanhVienHdtWebController@index).
  Công dụng: Hiển thị thành viên chính thức, chức danh HĐT, nhiệm kỳ và trạng thái quyền biểu quyết (`CoQuyenBieuQuyet` - BR-07).
--}}
@extends('layouts.chinh')

@section('title', 'Thành viên Hội đồng trường STU - Khóa IV')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6" style="gap: 14px; flex-wrap: wrap;">
        <div>
            <x-thanh-dieu-huong :items="['Thành viên Hội đồng' => null]" />
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">Danh sách Thành viên Hội đồng trường STU</h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Nhiệm kỳ IV (2020 - 2025) - Đại học Công nghệ Sài Gòn (Bảng <code>THANH_VIEN_HDT</code>)</p>
        </div>
        @if(auth()->user() && in_array(auth()->user()->role, ['ADMIN', 'CHAIR', 'SECRETARY']))
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="addMemberHdtModal" style="height: 38px; font-weight: 600;">
                <i class="bi bi-person-plus"></i>
                <span>Thêm thành viên HĐT</span>
            </button>
        @endif
    </div>

    @if ($errors->any())
        <div class="stu-alert stu-alert-danger stu-mb-4" style="padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 4px;">Không thể lưu thông tin Thành viên Hội đồng trường:</div>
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
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Tổng số thành viên</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-primary); margin-top: 4px;">{{ $stats['total'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-success);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Có quyền biểu quyết (BR-07)</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-success); margin-top: 4px;">{{ $stats['voting_eligible'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-warning);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Thường trực Hội đồng</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-warning); margin-top: 4px;">{{ $stats['chair'] }}</div>
        </div>
    </div>

    {{-- Tìm kiếm thành viên --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('members.index') }}" class="stu-grid" style="grid-template-columns: 1fr auto auto; gap: 14px; align-items: flex-end;">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm thành viên</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" style="padding-left: 36px;" placeholder="Mã thành viên (#TV-...), họ tên, chức vụ hoặc email...">
                </div>
            </div>
            <div>
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Tìm</span>
                </button>
            </div>
            <div>
                <a href="{{ route('members.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách thành viên --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <x-bang-du-lieu>
                <x-slot:thead>
                    <tr>
                        <th style="width: 70px;">Mã TV</th>
                        <th>Họ và tên</th>
                        <th>Chức vụ HĐT</th>
                        <th>Nhiệm kỳ &amp; Thời gian</th>
                        <th>Đơn vị công tác</th>
                        <th>Quyền biểu quyết</th>
                        <th>Email liên hệ</th>
                        @if(auth()->user() && in_array(auth()->user()->role, ['ADMIN', 'CHAIR', 'SECRETARY']))
                            <th class="text-end" style="width: 145px;">Thao tác</th>
                        @endif
                    </tr>
                </x-slot:thead>

                @forelse($members as $m)
                    @php
                        $startDate = $m->NgayBatDau ?: $m->NgayBatDauThamGia;
                    @endphp
                    <tr>
                        <td class="text-muted fw-semibold">#TV-{{ $m->MaThanhVien }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $m->nguoiDung?->HoTen ?? 'Thành viên' }}</div>
                        </td>
                        <td>
                            @php
                                $chucVu = $m->ChucDanhHoiDongTruong ?: ($m->ChucDanh ?: 'Ủy viên HĐT');
                            @endphp
                            @if(str_contains($chucVu, 'Chủ tịch'))
                                <span class="badge bg-primary text-white" style="color: #ffffff; padding: 5px 10px; line-height: 1.3; white-space: nowrap;">{{ $chucVu }}</span>
                            @elseif(str_contains($chucVu, 'Phó Chủ tịch') || str_contains($chucVu, 'Thư ký'))
                                <span class="badge bg-info text-white" style="color: #ffffff; padding: 5px 10px; line-height: 1.3; white-space: nowrap;">{{ $chucVu }}</span>
                            @else
                                <span class="badge bg-light text-dark border" style="padding: 5px 10px; line-height: 1.3; white-space: nowrap;">{{ $chucVu }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $m->NhiemKy ?: '—' }}</div>
                            <div class="small text-muted">
                                {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '—' }}
                                &rarr;
                                {{ $m->NgayKetThuc ? \Carbon\Carbon::parse($m->NgayKetThuc)->format('d/m/Y') : 'Nay' }}
                            </div>
                        </td>
                        <td>
                            <div class="text-dark">{{ $m->nguoiDung?->donVi?->TenDonVi ?? 'Hội đồng trường' }}</div>
                        </td>
                        <td>
                            @if($m->CoQuyenBieuQuyet ?? true)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i> Có quyền biểu quyết
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    <i class="bi bi-dash-circle me-1"></i> Không biểu quyết
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-muted">
                                <i class="bi bi-envelope me-1"></i>{{ $m->nguoiDung?->email ?? '--' }}
                            </div>
                        </td>
                        @if(auth()->user() && in_array(auth()->user()->role, ['ADMIN', 'CHAIR', 'SECRETARY']))
                            <td class="text-end">
                                <div class="stu-table-actions-group" style="justify-content: flex-end;">
                                    <button type="button" class="stu-btn stu-btn-outline stu-btn-sm" data-modal-open="editMemberHdtModal-{{ $m->MaThanhVien }}" title="Cập nhật Thành viên HĐT">
                                        <i class="bi bi-pencil"></i> Sửa
                                    </button>
                                    <form method="POST" action="{{ route('members.destroy', $m->MaThanhVien) }}" style="display:inline-block; margin:0;" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn thành viên này khỏi danh sách không? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm" title="Ẩn thành viên (Bảo toàn dữ liệu)">
                                            <i class="bi bi-eye-slash"></i> Ẩn
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ (auth()->user() && in_array(auth()->user()->role, ['ADMIN', 'CHAIR', 'SECRETARY'])) ? 8 : 7 }}" class="text-center py-5 text-muted">
                            Chưa có dữ liệu thành viên.
                        </td>
                    </tr>
                @endforelse
            </x-bang-du-lieu>
        </div>

        <div class="stu-mt-6" style="width: 100%;">
        {{ $members->links() }}
    </div>
    </div>
</div>

@if(auth()->user() && in_array(auth()->user()->role, ['ADMIN', 'CHAIR', 'SECRETARY']))
    <datalist id="chucDanhHdtSuggestions">
        <option value="Chủ tịch Hội đồng trường">
        <option value="Phó Chủ tịch Hội đồng trường">
        <option value="Thư ký Hội đồng trường">
        <option value="Thành viên Hội đồng trường">
        <option value="Thành viên Hội đồng trường (Hiệu trưởng)">
    </datalist>

    {{-- Modal Thêm mới Thành viên HĐT (Đầy đủ thuộc tính bảng THANH_VIEN_HDT) --}}
    <x-hop-thoai id="addMemberHdtModal" title="Thêm Thành Viên Hội Đồng Trường (THANH_VIEN_HDT)" size="md">
        <form method="POST" action="{{ route('members.store') }}">
            @csrf

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Tài khoản người dùng (<code>MaNguoiDung</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <select name="MaNguoiDung" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                    <option value="">-- Chọn người dùng bổ nhiệm vào Hội đồng trường --</option>
                    @foreach($availableUsers ?? [] as $u)
                        @php
                            $uRoleLabel = \App\Support\RolePermissions::label($u->vaiTro?->TenVaiTro);
                        @endphp
                        <option value="{{ $u->MaNguoiDung }}"
                            title="#ND-{{ $u->MaNguoiDung }} — {{ $u->HoTen }} ({{ $uRoleLabel }} · {{ $u->email }}{{ $u->donVi ? ' · ' . $u->donVi->TenDonVi : '' }})"
                            {{ (string) old('MaNguoiDung') === (string) $u->MaNguoiDung ? 'selected' : '' }}>
                            #ND-{{ $u->MaNguoiDung }} — {{ \Illuminate\Support\Str::limit($u->HoTen, 24) }} ({{ $uRoleLabel }} · {{ \Illuminate\Support\Str::limit($u->email, 22) }})
                        </option>
                    @endforeach
                </select>
                @if(($availableUsers ?? collect())->isEmpty())
                    <div style="font-size: 11.5px; color: var(--color-warning); margin-top: 4px;">
                        Tất cả tài khoản có vai trò Hội đồng trường (Chủ tịch / Thư ký / Thành viên HĐT) đều đã được bổ nhiệm. Vui lòng tạo thêm tài khoản tại <strong>Quản lý người dùng</strong> trước.
                    </div>
                @endif
            </div>

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Chức danh Hội đồng trường (<code>ChucDanhHoiDongTruong</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <input type="text" name="ChucDanhHoiDongTruong" list="chucDanhHdtSuggestions" required
                       value="{{ old('ChucDanhHoiDongTruong') }}"
                       class="stu-form-control" placeholder="Ví dụ: Thành viên Hội đồng trường, Phó Chủ tịch HĐT..." style="height: 38px; font-size: 13px;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Nhiệm kỳ (<code>NhiemKy</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <input type="text" name="NhiemKy" required value="{{ old('NhiemKy', '2020-2025') }}"
                           class="stu-form-control" placeholder="2020-2025" style="height: 38px; font-size: 13px;">
                </div>

                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Quyền biểu quyết (<code>CoQuyenBieuQuyet</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <select name="CoQuyenBieuQuyet" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                        <option value="1" {{ old('CoQuyenBieuQuyet', '1') == '1' ? 'selected' : '' }}>Có quyền biểu quyết (1)</option>
                        <option value="0" {{ old('CoQuyenBieuQuyet') === '0' ? 'selected' : '' }}>Không có quyền biểu quyết (0)</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Ngày bắt đầu (<code>NgayBatDau</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <input type="date" name="NgayBatDau" required value="{{ old('NgayBatDau', date('Y-m-d')) }}"
                           class="stu-form-control" style="height: 38px; font-size: 13px;">
                </div>

                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Ngày kết thúc (<code>NgayKetThuc</code>)
                    </label>
                    <input type="date" name="NgayKetThuc" value="{{ old('NgayKetThuc') }}"
                           class="stu-form-control" style="height: 38px; font-size: 13px;">
                </div>
            </div>

            <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu Thành viên HĐT</button>
            </div>
        </form>
    </x-hop-thoai>

    {{-- Modal Cập nhật từng Thành viên HĐT --}}
    @foreach($members as $m)
        @php
            $mStart = $m->NgayBatDau ?: $m->NgayBatDauThamGia;
        @endphp
        <x-hop-thoai id="editMemberHdtModal-{{ $m->MaThanhVien }}" title="Cập Nhật Thành Viên HĐT #TV-{{ $m->MaThanhVien }}" size="md">
            <form method="POST" action="{{ route('members.update', $m->MaThanhVien) }}">
                @csrf
                @method('PUT')

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Tài khoản người dùng (<code>MaNguoiDung</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <select name="MaNguoiDung" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                        @php
                            $editUserOptions = $allUsers ?? collect();
                            if ($m->nguoiDung && ! $editUserOptions->contains('MaNguoiDung', (int) $m->MaNguoiDung)) {
                                $editUserOptions = $editUserOptions->concat([$m->nguoiDung]);
                            }
                        @endphp
                        @foreach($editUserOptions as $u)
                            @php
                                $uRoleLabel = \App\Support\RolePermissions::label($u->vaiTro?->TenVaiTro);
                            @endphp
                            <option value="{{ $u->MaNguoiDung }}"
                                title="#ND-{{ $u->MaNguoiDung }} — {{ $u->HoTen }} ({{ $uRoleLabel }} · {{ $u->email }})"
                                {{ (int) $m->MaNguoiDung === (int) $u->MaNguoiDung ? 'selected' : '' }}>
                                #ND-{{ $u->MaNguoiDung }} — {{ \Illuminate\Support\Str::limit($u->HoTen, 24) }} ({{ $uRoleLabel }} · {{ \Illuminate\Support\Str::limit($u->email, 22) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Chức danh Hội đồng trường (<code>ChucDanhHoiDongTruong</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <input type="text" name="ChucDanhHoiDongTruong" list="chucDanhHdtSuggestions" required
                           value="{{ $m->ChucDanhHoiDongTruong ?: $m->ChucDanh }}"
                           class="stu-form-control" style="height: 38px; font-size: 13px;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 700;">
                            Nhiệm kỳ (<code>NhiemKy</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input type="text" name="NhiemKy" required value="{{ $m->NhiemKy }}"
                               class="stu-form-control" style="height: 38px; font-size: 13px;">
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 700;">
                            Quyền biểu quyết (<code>CoQuyenBieuQuyet</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="CoQuyenBieuQuyet" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                            <option value="1" {{ (int) ($m->CoQuyenBieuQuyet ?? 1) === 1 ? 'selected' : '' }}>Có quyền biểu quyết (1)</option>
                            <option value="0" {{ (int) ($m->CoQuyenBieuQuyet ?? 1) === 0 ? 'selected' : '' }}>Không có quyền biểu quyết (0)</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 700;">
                            Ngày bắt đầu (<code>NgayBatDau</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input type="date" name="NgayBatDau" required
                               value="{{ $mStart ? \Carbon\Carbon::parse($mStart)->format('Y-m-d') : '' }}"
                               class="stu-form-control" style="height: 38px; font-size: 13px;">
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 700;">
                            Ngày kết thúc (<code>NgayKetThuc</code>)
                        </label>
                        <input type="date" name="NgayKetThuc"
                               value="{{ $m->NgayKetThuc ? \Carbon\Carbon::parse($m->NgayKetThuc)->format('Y-m-d') : '' }}"
                               class="stu-form-control" style="height: 38px; font-size: 13px;">
                    </div>
                </div>

                <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                    <button type="submit" class="stu-btn stu-btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </x-hop-thoai>
    @endforeach
@endif
@endsection
