{{--
  Trang Chi tiết Phiên họp Hội đồng trường 7 Tab (`/meetings/{id}` — PhienHopWebController@show).
  Công dụng: Quản lý toàn bộ nghiệp vụ trong 1 phiên họp qua 7 tab:
  (1) Thông tin chung, (2) Thành viên & Điểm danh (BR-02), (3) Khách mời (BR-03), (4) Chương trình họp (BR-08),
  (5) Tài liệu phiên họp (BR-05), (6) Biểu quyết & Kết quả (BR-09), (7) Nghị quyết ban hành. 
  Chuyển tab lưu vào `?tab=` qua `stu-enterprise.js`.
--}}
@extends('layouts.chinh')

@section('title', $meeting->TenPhienHop . ' - Hội đồng trường STU')

@section('header_title')
    <x-thanh-dieu-huong :items="[
        ['title' => 'Quản lý phiên họp', 'url' => route('meetings.index')],
        ['title' => '#' . $meeting->MaPhienHop]
    ]" />
@endsection

@section('content')
<!-- HEADER PHIÊN HỌP -->
<div class="stu-page-header">
    <div class="stu-page-title-group">
        <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-1);">
            <span class="stu-badge stu-badge-info" style="font-size: 13px;">Phiên #{{ $meeting->MaPhienHop }}</span>
            <x-nhan-trang-thai :status="$meeting->TrangThai" />
        </div>
        <h1>{{ $meeting->TenPhienHop }}</h1>
        <p style="display: flex; align-items: center; gap: var(--space-4); margin-top: 6px; flex-wrap: wrap;">
            <span>📅 Ngày: <strong>{{ $meeting->NgayHop ? date('d/m/Y', strtotime($meeting->NgayHop)) : '' }}</strong></span>
            <span>⏰ Giờ: <strong>{{ $meeting->ThoiGianBatDau ? date('H:i', strtotime($meeting->ThoiGianBatDau)) : '' }} - {{ $meeting->ThoiGianKetThuc ? date('H:i', strtotime($meeting->ThoiGianKetThuc)) : ($meeting->ThoiGianKetThucDuKien ? date('H:i', strtotime($meeting->ThoiGianKetThucDuKien)) . ' (dự kiến · Chưa kết thúc)' : 'Chưa kết thúc') }}</strong></span>
            <span>📍 Địa điểm: <strong>{{ $meeting->DiaDiem }}</strong> ({{ $meeting->HinhThuc }})</span>
            <span>👤 Người tạo: <strong>{{ $meeting->nguoiDung?->HoTen ?? 'ThS. Nguyễn Thị Thư Ký' }}</strong> (ID: #{{ $meeting->MaNguoiDung ?? 3 }})</span>
        </p>
    </div>
    <div class="stu-page-actions">
        @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
            @if(! $meeting->isEnded())
                <button type="button" class="stu-btn stu-btn-primary" data-modal-open="endMeetingModal">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Kết thúc phiên họp</span>
                </button>
            @endif
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-open="editMeetingModal">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Chỉnh sửa phiên</span>
            </button>
        @endif
        <x-nut-bam variant="outline" href="{{ route('meetings.index') }}">
            <span>Danh sách phiên</span>
        </x-nut-bam>
    </div>
</div>

@if(session('schedule_overrun_conflicts'))
    <div style="margin-bottom: var(--space-4); padding: 14px 18px; border-radius: 10px; border: 1px solid #fecaca; border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b; font-size: 13px; line-height: 1.5;">
        <div style="font-weight: 700; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
            <i class="bi bi-exclamation-triangle-fill" style="color: #dc2626;"></i>
            <span>Cảnh báo lấn lịch phiên họp kế tiếp (Lớp 3 BR-08)</span>
        </div>
        <div style="margin-bottom: 10px;">
            Phiên họp vừa kết thúc thực tế muộn hơn dự kiến và đang lấn giờ (hoặc chưa đủ 30 phút đệm) sang các phiên họp sau. Vui lòng dời giờ bắt đầu của phiên kế tiếp:
        </div>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            @foreach(session('schedule_overrun_conflicts') as $ov)
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #ffffff; border: 1px solid #fca5a5; border-radius: 8px; padding: 8px 12px;">
                    <div>
                        <strong>Phiên #{{ $ov['id'] }}: {{ $ov['name'] }}</strong>
                        <span style="color: #7f1d1d;"> — Đang đặt lúc <strong>{{ $ov['start'] }}</strong> ngày {{ $ov['date'] }} (nên dời sang từ <strong>{{ $ov['suggested_start'] }}</strong> trở đi).</span>
                    </div>
                    <a href="{{ $ov['edit_url'] }}" class="stu-btn stu-btn-danger stu-btn-sm" style="white-space: nowrap;">
                        Dời lịch Phiên #{{ $ov['id'] }} ngay &rarr;
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif

<!-- HỆ THỐNG 7 TABS NGHIỆP VỤ CHUYÊN SÂU -->
@php
    $requestedTab = request('tab') === 'votes' ? 'voting' : request('tab');
    $activeTab = in_array($requestedTab, ['info', 'members', 'guests', 'agenda', 'docs', 'voting', 'resolutions']) ? $requestedTab : 'info';
@endphp
<x-the-chuyen :tabs="[
    ['id' => 'tab-info', 'key' => 'info', 'target' => '#pane-info', 'label' => '1. Thông tin chung', 'active' => $activeTab === 'info'],
    ['id' => 'tab-members', 'key' => 'members', 'target' => '#pane-members', 'label' => '2. Thành viên & Điểm danh', 'badge' => $meeting->thamDu->count(), 'active' => $activeTab === 'members'],
    ['id' => 'tab-guests', 'key' => 'guests', 'target' => '#pane-guests', 'label' => '3. Khách mời', 'badge' => $meeting->khachMoiPhienHop->count(), 'active' => $activeTab === 'guests'],
    ['id' => 'tab-agenda', 'key' => 'agenda', 'target' => '#pane-agenda', 'label' => '4. Chương trình họp', 'badge' => $meeting->chuongTrinhHop->count(), 'active' => $activeTab === 'agenda'],
    ['id' => 'tab-docs', 'key' => 'docs', 'target' => '#pane-docs', 'label' => '5. Tài liệu phiên họp', 'badge' => $meeting->taiLieu->count(), 'active' => $activeTab === 'docs'],
    ['id' => 'tab-voting', 'key' => 'voting', 'target' => '#pane-voting', 'label' => '6. Biểu quyết & Kết quả', 'badge' => $meeting->noiDungBieuQuyet->count(), 'active' => $activeTab === 'voting'],
    ['id' => 'tab-resolutions', 'key' => 'resolutions', 'target' => '#pane-resolutions', 'label' => '7. Nghị quyết ban hành', 'badge' => $resolutions->count(), 'active' => $activeTab === 'resolutions'],
]">

    <!-- ==================== TAB 1: THÔNG TIN CHUNG ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'info' ? 'active' : '' }}" id="pane-info">
        <div class="stu-grid stu-grid-cols-2">
            <div class="stu-card" style="padding: var(--space-6);">
                <h3 class="stu-card-title" style="margin-bottom: var(--space-4);">Chi tiết tổ chức</h3>
                <table class="stu-table" style="font-size: var(--font-size-sm);">
                    <tr>
                        <td style="width: 160px; color: var(--color-text-muted); font-weight: 500;">Mã phiên họp:</td>
                        <td><strong>#{{ $meeting->MaPhienHop }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Tên phiên họp:</td>
                        <td><strong>{{ $meeting->TenPhienHop }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Ngày diễn ra:</td>
                        <td>{{ $meeting->NgayHop ? date('d/m/Y', strtotime($meeting->NgayHop)) : '' }}</td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Khung thời gian:</td>
                        <td>
                            {{ $meeting->ThoiGianBatDau ? date('H:i', strtotime($meeting->ThoiGianBatDau)) : '' }} -
                            @if($meeting->ThoiGianKetThuc)
                                <strong>{{ date('H:i', strtotime($meeting->ThoiGianKetThuc)) }}</strong>
                                @if($meeting->ThoiGianKetThucDuKien)
                                    <span style="font-size: 12px; color: var(--color-text-muted);">(Dự kiến: {{ date('H:i', strtotime($meeting->ThoiGianKetThucDuKien)) }})</span>
                                @endif
                            @elseif($meeting->ThoiGianKetThucDuKien)
                                {{ date('H:i', strtotime($meeting->ThoiGianKetThucDuKien)) }} <span style="font-size: 12px; color: var(--color-text-muted);">(dự kiến · Chưa kết thúc)</span>
                            @else
                                Chưa kết thúc
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Địa điểm:</td>
                        <td>{{ $meeting->DiaDiem }}</td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Hình thức họp:</td>
                        <td><span class="stu-badge stu-badge-info">{{ $meeting->HinhThuc }}</span></td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Người tạo:</td>
                        <td>
                            <strong>{{ $meeting->nguoiDung?->HoTen ?? 'ThS. Nguyễn Thị Thư Ký' }}</strong>
                            <span style="font-size: 11px; color: var(--color-text-muted);">(ID: #{{ $meeting->MaNguoiDung ?? 3 }})</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="color: var(--color-text-muted); font-weight: 500;">Trạng thái:</td>
                        <td><x-nhan-trang-thai :status="$meeting->TrangThai" /></td>
                    </tr>
                </table>
            </div>

            <div class="stu-card" style="padding: var(--space-6);">
                <h3 class="stu-card-title" style="margin-bottom: var(--space-4);">Ghi chú & Kịch bản phiên họp</h3>
                <div style="font-size: var(--font-size-sm); color: var(--color-text-body); line-height: var(--line-height-relaxed); background: var(--color-bg-subtle); padding: var(--space-4); border-radius: var(--radius-md); min-height: 140px;">
                    {!! nl2br(e($meeting->GhiChu ?: 'Chưa có ghi chú hoặc kịch bản chi tiết cho phiên họp này.')) !!}
                </div>

                <div style="margin-top: var(--space-6);">
                    <h4 style="font-size: var(--font-size-sm); font-weight: 600; color: var(--color-text-main); margin-bottom: var(--space-2);">
                        Tổng quan thành phần phiên họp
                    </h4>
                    <div style="display: flex; gap: var(--space-3); flex-wrap: wrap;">
                        <span class="stu-badge stu-badge-neutral">
                            👥 {{ $meeting->thamDu->count() }} Thành viên HĐT
                        </span>
                        <span class="stu-badge stu-badge-neutral">
                            🎟️ {{ $meeting->khachMoiPhienHop->count() }} Khách mời
                        </span>
                        <span class="stu-badge stu-badge-neutral">
                            📑 {{ $meeting->chuongTrinhHop->count() }} Hồ sơ trong chương trình
                        </span>
                        <span class="stu-badge stu-badge-neutral">
                            🗳️ {{ $meeting->noiDungBieuQuyet->count() }} Nội dung biểu quyết
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $canManageParticipants = in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']) && ! $meeting->isClosedOrCancelled();
    @endphp

    <!-- ==================== TAB 2: THÀNH VIÊN THAM DỰ & ĐIỂM DANH (BR-02) ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'members' ? 'active' : '' }}" id="pane-members">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4); gap: 12px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                    Danh sách Thành viên Hội đồng trường & Điểm danh
                </h3>
                <p style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                    Tuân thủ <strong>BR-02</strong>: Đảm bảo không trùng lặp thành viên trong cùng một phiên họp.
                    @if($meeting->isClosedOrCancelled())
                        <strong style="color: var(--color-warning-dark, #b45309);"> (Phiên họp đã đóng — khóa chỉnh sửa điểm danh để bảo toàn túc số lịch sử)</strong>
                    @endif
                </p>
            </div>
            @if($canManageParticipants)
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    @if($meeting->thamDu->isNotEmpty())
                        <form method="POST" action="{{ route('meetings.attendance.all', $meeting->MaPhienHop) }}" style="margin: 0;" onsubmit="return confirm('Điểm danh Có mặt cho toàn bộ {{ $meeting->thamDu->count() }} thành viên Hội đồng trường trong phiên này?');">
                            @csrf
                            <button type="submit" class="stu-btn stu-btn-outline stu-btn-sm" style="color: var(--color-success, #15803d); border-color: var(--color-success, #16a34a); display: inline-flex; align-items: center; gap: 5px;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>Điểm danh tất cả Có mặt</span>
                            </button>
                        </form>
                    @endif
                    <x-nut-bam variant="primary" size="sm" data-modal-open="addMemberModal">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Mời thêm thành viên</span>
                    </x-nut-bam>
                </div>
            @endif
        </div>

        <x-bang-du-lieu 
            :headers="['Mã TD', 'Họ và tên', 'Chức danh HĐT', 'Đơn vị', 'Quyền biểu quyết', 'Trạng thái điểm danh', 'Thời điểm xác nhận', 'Ghi chú']"
            :hasActions="$canManageParticipants"
            actionTitle="Thao tác"
            :empty="$meeting->thamDu->isEmpty()"
            emptyTitle="Chưa có thành viên nào"
            emptyMessage="Danh sách mời thành viên đang trống."
        >
            @foreach($meeting->thamDu as $attendee)
                @php
                    $mUser = $attendee->thanhVienHdt?->nguoiDung;
                    $mDept = $mUser?->donVi?->TenDonVi ?: 'Hội đồng trường';
                    $hasVotingRight = (bool) ($attendee->thanhVienHdt?->CoQuyenBieuQuyet ?? true);
                @endphp
                <tr>
                    <td style="font-weight: 700; color: var(--color-text-muted); white-space: nowrap;">
                        #{{ $attendee->MaThamDu }}
                    </td>
                    <td style="font-weight: 600;">
                        {{ $mUser?->HoTen ?: 'Thành viên #' . $attendee->MaThanhVien }}
                    </td>
                    <td style="font-size: var(--font-size-xs);">
                        <span class="stu-badge stu-badge-info">
                            {{ $attendee->thanhVienHdt?->ChucDanh ?: 'Thành viên HĐT' }}
                        </span>
                    </td>
                    <td style="font-size: var(--font-size-xs);">{{ $mDept }}</td>
                    <td style="font-size: var(--font-size-xs);">
                        @if($hasVotingRight)
                            <span class="stu-badge stu-badge-success" style="font-size: 11px; font-weight: 600;">
                                ✓ Có quyền BQ
                            </span>
                        @else
                            <span class="stu-badge stu-badge-neutral" style="font-size: 11px;">
                                Không có quyền BQ
                            </span>
                        @endif
                    </td>
                    <td>
                        <x-nhan-trang-thai :status="$attendee->TrangThaiThamDu" />
                    </td>
                    <td style="font-size: 11px; color: var(--color-text-muted); white-space: nowrap;">
                        @if($attendee->ThoiDiemXacNhan)
                            {{ date('H:i d/m/Y', strtotime($attendee->ThoiDiemXacNhan)) }}
                        @elseif(in_array($attendee->TrangThaiThamDu, ['Có mặt', 'PRESENT'], true))
                            Mặc định khi tạo phiên
                        @else
                            Chưa điểm danh
                        @endif
                    </td>
                    <td style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                        {{ $attendee->GhiChu ?: '-' }}
                    </td>
                    @if($canManageParticipants)
                        @php
                            $hasVotedInMeeting = in_array($attendee->MaThamDu, $votedAttendeeIds ?? [], true);
                            $isAttendanceLockedByVote = $hasVotedInMeeting && in_array($attendee->TrangThaiThamDu, ['Có mặt', 'PRESENT'], true);
                        @endphp
                        <td class="col-actions">
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                @if($isAttendanceLockedByVote)
                                    <span class="stu-badge stu-badge-neutral" style="font-size: 11px; font-weight: 600; white-space: nowrap; cursor: help;" title="Thành viên đã bỏ phiếu biểu quyết trong phiên nên khóa thao tác đổi điểm danh và ẩn để bảo toàn túc số">
                                        🔒 Đã khóa
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('meetings.attendance', [$meeting->MaPhienHop, $attendee->MaThamDu]) }}" style="display: inline-flex; gap: 4px;">
                                        @csrf
                                        <select name="TrangThaiThamDu" onchange="this.form.submit()" class="stu-select" style="padding: 3px 30px 3px 8px; height: 28px; font-size: 11px; width: auto;" title="Cập nhật điểm danh">
                                            <option value="Chờ điểm danh" {{ $attendee->TrangThaiThamDu == 'Chờ điểm danh' ? 'selected' : '' }}>Chờ điểm danh</option>
                                            <option value="Có mặt" {{ $attendee->TrangThaiThamDu == 'Có mặt' ? 'selected' : '' }}>Có mặt</option>
                                            <option value="Vắng" {{ $attendee->TrangThaiThamDu == 'Vắng' ? 'selected' : '' }}>Vắng</option>
                                        </select>
                                    </form>
                                    <form method="POST" action="{{ route('meetings.members.remove', [$meeting->MaPhienHop, $attendee->MaThamDu]) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn thành viên {{ addslashes($mUser?->HoTen ?? 'này') }} khỏi danh sách tham dự phiên họp? (Dữ liệu vẫn được bảo toàn trong hệ thống)');" style="display: inline-block;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="stu-btn stu-btn-outline stu-btn-xs" style="color: var(--color-text-secondary); padding: 3px 8px; font-size: 11px; display: inline-flex; align-items: center; gap: 3px;" title="Ẩn thành viên khỏi phiên họp (Bảo toàn dữ liệu)">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                            <span>Ẩn</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-bang-du-lieu>
    </div>

    <!-- ==================== TAB 3: KHÁCH MỜI (BR-03) ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'guests' ? 'active' : '' }}" id="pane-guests">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4); gap: 12px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                    Danh sách Khách mời tham gia Phiên họp
                </h3>
                <p style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                    Tuân thủ <strong>BR-03</strong>: Phân tách rõ ràng giữa khách mời và thành viên chính thức, chống trùng lặp.
                    @if($meeting->isClosedOrCancelled())
                        <strong style="color: var(--color-warning-dark, #b45309);"> (Phiên họp đã đóng — danh sách khách mời chỉ xem)</strong>
                    @endif
                </p>
            </div>
            @if($canManageParticipants)
                <x-nut-bam variant="primary" size="sm" data-modal-open="addGuestModal">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Mời khách mới</span>
                </x-nut-bam>
            @endif
        </div>

        <x-bang-du-lieu 
            :headers="['Mã mời', 'Họ và tên khách mời', 'Đơn vị công tác', 'Chức vụ', 'Nội dung mời tham gia', 'Trạng thái']"
            :hasActions="$canManageParticipants"
            actionTitle="Thao tác"
            :empty="$meeting->khachMoiPhienHop->isEmpty()"
            emptyTitle="Chưa có khách mời nào"
            emptyMessage="Phiên họp này hiện chưa gửi giấy mời cho khách ngoài Hội đồng trường."
        >
            @foreach($meeting->khachMoiPhienHop as $invite)
                @php $guest = $invite->khachMoi; @endphp
                <tr>
                    <td style="font-weight: 700; color: var(--color-text-muted); white-space: nowrap;">
                        #{{ $invite->MaMoi }}
                    </td>
                    <td style="font-weight: 600;">
                        <div>{{ $guest?->HoTen ?: 'Khách mời' }}</div>
                        @if($guest?->Email || $guest?->SoDienThoai)
                            <div style="font-size: 11px; color: var(--color-text-muted);">
                                {{ collect([$guest?->Email, $guest?->SoDienThoai])->filter()->implode(' · ') }}
                            </div>
                        @endif
                    </td>
                    <td style="font-size: var(--font-size-xs);">{{ $guest?->DonViCongTac ?: '-' }}</td>
                    <td style="font-size: var(--font-size-xs);">{{ $guest?->ChucVu ?: '-' }}</td>
                    <td class="stu-max-w-xs" style="font-size: var(--font-size-xs);">
                        <div class="stu-truncate" title="{{ $invite->NoiDungMoi }}">{{ $invite->NoiDungMoi }}</div>
                    </td>
                    <td>
                        <x-nhan-trang-thai :status="$invite->TrangThaiThamDu" />
                    </td>
                    @if($canManageParticipants)
                        <td class="col-actions">
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                <form method="POST" action="{{ route('meetings.guests.attendance', [$meeting->MaPhienHop, $invite->MaMoi]) }}" style="display: inline-flex; gap: 4px;">
                                    @csrf
                                    <select name="TrangThaiThamDu" onchange="this.form.submit()" class="stu-select" style="padding: 3px 30px 3px 8px; height: 28px; font-size: 11px; width: auto;" title="Cập nhật điểm danh khách mời">
                                        <option value="Đã gửi giấy mời" {{ $invite->TrangThaiThamDu == 'Đã gửi giấy mời' ? 'selected' : '' }}>Đã gửi giấy mời</option>
                                        <option value="Xác nhận tham dự" {{ in_array($invite->TrangThaiThamDu, ['Xác nhận tham dự', 'Xác nhận'], true) ? 'selected' : '' }}>Xác nhận tham dự</option>
                                        <option value="Có mặt" {{ $invite->TrangThaiThamDu == 'Có mặt' ? 'selected' : '' }}>Có mặt</option>
                                        <option value="Vắng" {{ $invite->TrangThaiThamDu == 'Vắng' ? 'selected' : '' }}>Vắng</option>
                                    </select>
                                </form>
                                <form method="POST" action="{{ route('meetings.guests.remove', [$meeting->MaPhienHop, $invite->MaMoi]) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn khách mời {{ addslashes($guest?->HoTen ?? 'này') }} khỏi danh sách phiên họp? (Dữ liệu vẫn được bảo toàn trong hệ thống)');" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="stu-btn stu-btn-outline stu-btn-xs" style="color: var(--color-text-secondary); padding: 3px 8px; font-size: 11px; display: inline-flex; align-items: center; gap: 3px;" title="Ẩn khách mời khỏi phiên họp (Bảo toàn dữ liệu)">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                        <span>Ẩn</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-bang-du-lieu>
    </div>

    <!-- ==================== TAB 4: CHƯƠNG TRÌNH HỌP (BR-08) ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'agenda' ? 'active' : '' }}" id="pane-agenda">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4);">
            <div>
                <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                    Chương trình họp (1 Phiên họp &rarr; Nhiều Nội dung Chương trình)
                </h3>
                <p style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                    Tuân thủ <strong>BR-08</strong>: Nhập nội dung chương trình họp theo thứ tự xem xét, tùy chọn gắn Hồ sơ trình đủ điều kiện và tạo Biểu quyết ngay trong từng mục.
                </p>
            </div>
            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']) && ! $meeting->isEnded())
                <x-nut-bam variant="primary" size="sm" data-modal-open="addAgendaModal">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Thêm nội dung chương trình</span>
                </x-nut-bam>
            @endif
        </div>

        <x-bang-du-lieu 
            :headers="['Mã CT', 'Thứ tự', 'Nội dung chương trình', 'Hồ sơ trình liên kết', 'Người đưa vào phiên', 'Trạng thái xử lý', 'Ghi chú']"
            :hasActions="true"
            actionTitle="Chi tiết"
            :empty="$meeting->chuongTrinhHop->isEmpty()"
            emptyTitle="Chương trình họp đang trống"
            emptyMessage="Chưa có nội dung nào được thêm vào chương trình nghị sự của phiên họp này."
        >
            @foreach($meeting->chuongTrinhHop->sortBy('ThuTu') as $agenda)
                @php 
                    $dossier = $agenda->hoSoTrinh;
                    $adder = $agenda->nguoiDung ?? $meeting->nguoiDung;
                    $adderRole = $adder?->vaiTro?->TenVaiTro ?? ($adder?->role ?? 'Thư ký HĐT');
                    $roleLabel = match(strtoupper(trim((string)$adderRole))) {
                        'CHAIR', 'CHỦ TỊCH HỘI ĐỒNG TRƯỜNG', 'CHỦ TỊCH' => 'Chủ tịch HĐT',
                        'SECRETARY', 'THƯ KÝ HỘI ĐỒNG TRƯỜNG', 'THƯ KÝ' => 'Thư ký HĐT',
                        'ADMIN', 'QUẢN TRỊ VIÊN' => 'Quản trị viên',
                        default => $adderRole ?: 'Thư ký HĐT',
                    };
                    $badgeClass = str_contains($roleLabel, 'Chủ tịch') ? 'stu-badge-primary' : 'stu-badge-info';
                @endphp
                <tr>
                    <td style="font-weight: 700; color: var(--color-text-muted); white-space: nowrap;">
                        #{{ $agenda->MaChuongTrinh }}
                    </td>
                    <td style="font-weight: 700; color: var(--color-primary); text-align: center; width: 60px;">
                        #{{ $agenda->ThuTu }}
                    </td>
                    <td class="stu-max-w-xs">
                        <div style="font-weight: 600; color: var(--color-text-main); line-height: 1.4;">
                            {{ $agenda->NoiDung ?: ($dossier?->TieuDe ?: '—') }}
                        </div>
                        @if($agenda->noiDungBieuQuyet && $agenda->noiDungBieuQuyet->count() > 0)
                            <div style="margin-top: 6px; display: flex; flex-direction: column; gap: 4px;">
                                @foreach($agenda->noiDungBieuQuyet->sortBy('MaNoiDung') as $bq)
                                    @php
                                        $bqResultLabel = $bq->KetQua ?: ($bq->TrangThai ?: 'Chưa mở');
                                        $bqPillStyle = match (true) {
                                            in_array($bq->KetQua, ['Đã thông qua', 'PASSED'], true) => 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
                                            in_array($bq->KetQua, ['Không thông qua', 'REJECTED', 'FAILED'], true) => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
                                            $bq->KetQua === 'Chờ quyết định' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
                                            in_array($bq->TrangThai, ['OPENING', 'Đang mở biểu quyết', 'Đang mở'], true) => 'background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;',
                                            default => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
                                        };
                                    @endphp
                                    <a href="{{ route('votes.show', $bq->MaNoiDung) }}"
                                       title="Xem chi tiết biểu quyết: {{ $bq->NoiDung }}"
                                       style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-decoration: none; width: fit-content; max-width: 100%; {{ $bqPillStyle }}">
                                        <span>#BQ-{{ $bq->MaNoiDung }}</span>
                                        <span>&bull; {{ $bqResultLabel }}</span>
                                        <span style="opacity: 0.75;">&rarr;</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="stu-max-w-xs">
                        @if($dossier)
                            <a href="{{ route('submissions.show', $dossier->MaHoSo) }}" style="font-weight: 600; color: var(--color-primary);" title="{{ $dossier->TieuDe }}">
                                {{ $dossier->TieuDe }}
                            </a>
                            <div style="display: flex; gap: 6px; align-items: center; margin-top: 3px; font-size: 11px; color: var(--color-text-muted); flex-wrap: wrap;">
                                <span>Mã: {{ $dossier->ma_ho_so_hien_thi }}</span>
                                @if($dossier->taiLieu && $dossier->taiLieu->count() > 0)
                                    <span class="stu-badge stu-badge-info" style="font-size: 10px; padding: 1px 6px;">{{ $dossier->taiLieu->count() }} tài liệu</span>
                                @endif
                                @if($dossier->donVi)
                                    <span>&bull; {{ $dossier->donVi->TenDonVi }}</span>
                                @endif
                                @if($dossier->nguoiDung)
                                    <span>&bull; {{ $dossier->nguoiDung->HoTen }}</span>
                                @endif
                            </div>
                        @else
                            <span style="font-size: 12px; color: var(--color-text-muted);">Không gắn hồ sơ</span>
                        @endif
                    </td>
                    <td style="font-size: var(--font-size-xs); min-width: 140px;">
                        <div style="font-weight: 600; color: var(--color-text-main);">
                            {{ $adder?->HoTen ?: 'Thư ký Hội đồng trường' }}
                        </div>
                        <span class="stu-badge {{ $badgeClass }}" style="font-size: 9.5px; padding: 1px 6px; margin-top: 2px; display: inline-block;">
                            {{ $roleLabel }}
                        </span>
                    </td>
                    <td>
                        <x-nhan-trang-thai :status="$agenda->TrangThai" />
                    </td>
                    <td style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                        {{ $agenda->GhiChu ?: '-' }}
                    </td>
                    <td class="col-actions">
                        <div class="stu-btn-group">
                            @if(in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                                <button type="button" class="stu-btn-group-item stu-btn-group-item-primary" onclick="openVotingForAgenda({{ $agenda->MaChuongTrinh }})" title="Tạo nội dung biểu quyết cho chương trình họp này">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Tạo biểu quyết</span>
                                </button>
                            @endif
                            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                                <button type="button" class="stu-btn-group-item" data-modal-open="editMeetingAgendaModal-{{ $agenda->MaChuongTrinh }}" title="Cập nhật nội dung, thứ tự, trạng thái và ghi chú">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Cập nhật</span>
                                </button>
                            @endif
                            @if($dossier)
                                <a href="{{ route('submissions.show', $dossier->MaHoSo) }}" class="stu-btn-group-item" title="Xem hồ sơ trình: {{ $dossier->TieuDe }}">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Hồ sơ</span>
                                </a>
                            @endif
                            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                                <form method="POST" action="{{ route('agendas.destroy', $agenda->MaChuongTrinh) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn mục chương trình họp này khỏi giao diện? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="stu-btn-group-item" title="Ẩn mục chương trình họp (Bảo toàn dữ liệu)">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                        <span>Ẩn</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-bang-du-lieu>
    </div>

    <!-- ==================== TAB 5: TÀI LIỆU PHIÊN HỌP & LIÊN KẾT HỒ SƠ TRÌNH ==================== -->
    @php
        $meetingDossiers = $meetingDossiers ?? collect();
        $meetingDossierIds = $meetingDossiers->pluck('MaHoSo')->map(fn ($v) => (int) $v)->all();
        $attachedMeetingDocIds = $meeting->taiLieu->pluck('MaTaiLieu')->map(fn ($v) => (int) $v)->all();
    @endphp
    <div class="stu-tab-pane {{ $activeTab === 'docs' ? 'active' : '' }}" id="pane-docs">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4); gap: 12px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                    Kho Tài liệu Phiên họp &amp; Nguồn Hồ sơ trình
                </h3>
                <p style="font-size: var(--font-size-xs); color: var(--color-text-muted); margin: 0;">
                    Gắn tài liệu từ các <strong>Hồ sơ trình</strong> trong Chương trình họp hoặc tải tệp mới có liên kết rõ <strong>Mã hồ sơ</strong> (<code>TAI_LIEU_PHIEN_HOP</code> &harr; <code>TAI_LIEU_HO_SO</code>).
                </p>
            </div>
            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                <x-nut-bam variant="primary" size="sm" data-modal-open="uploadDocModal">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Gắn / Tải lên tài liệu họp</span>
                </x-nut-bam>
            @endif
        </div>

        <x-bang-du-lieu 
            :headers="['Tên tài liệu', 'Hồ sơ trình nguồn (Mã HS)', 'Phân loại', 'Định dạng / Ngày tải']"
            :hasActions="true"
            actionTitle="Thao tác"
            :empty="$meeting->taiLieu->isEmpty()"
            emptyTitle="Chưa có tài liệu đính kèm"
            emptyMessage="Chưa có tài liệu nào được gắn từ Hồ sơ trình hoặc tải lên cho phiên họp này."
        >
            @foreach($meeting->taiLieu as $doc)
                @php
                    $linkedDossiers = ($doc->hoSoTrinh ?? collect())->sortByDesc(fn ($hs) => in_array((int) $hs->MaHoSo, $meetingDossierIds, true));
                    $shortFormat = strtoupper(str_replace('application/', '', (string) ($doc->DinhDang ?: pathinfo((string) $doc->DuongDan, PATHINFO_EXTENSION))));
                @endphp
                <tr>
                    <td style="font-weight: 600; max-width: 220px;">
                        <div style="display: flex; align-items: flex-start; gap: 8px;">
                            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: var(--color-primary); flex-shrink: 0; margin-top: 2px;"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span style="word-break: break-word; overflow-wrap: anywhere; line-height: 1.4;">{{ $doc->TenTaiLieu }}</span>
                        </div>
                    </td>
                    <td style="min-width: 195px; max-width: 245px;">
                        @if($linkedDossiers->isNotEmpty())
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                @foreach($linkedDossiers as $hs)
                                    <div>
                                        <a href="{{ route('submissions.show', $hs->MaHoSo) }}"
                                           style="display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 700; color: var(--color-primary); text-decoration: none; white-space: nowrap;"
                                           title="Mở chi tiết Hồ sơ trình: {{ $hs->TieuDe }}">
                                            <span class="stu-badge stu-badge-primary" style="font-size: 10.5px; padding: 1px 7px; white-space: nowrap;">{{ $hs->ma_ho_so_hien_thi }}</span>
                                            <span style="color: var(--color-text-muted); font-weight: 600; white-space: nowrap;">(Mã HS #{{ $hs->MaHoSo }})</span>
                                        </a>
                                        <div style="font-size: 11.5px; color: var(--color-text-secondary); margin-top: 2px; line-height: 1.35;">
                                            {{ \Illuminate\Support\Str::limit($hs->TieuDe, 60) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <span class="stu-badge stu-badge-neutral" style="font-size: 11px; white-space: nowrap;">Tài liệu chung phiên họp</span>
                        @endif
                    </td>
                    <td style="font-size: var(--font-size-xs); white-space: nowrap;">
                        <span class="stu-badge stu-badge-info">{{ $doc->LoaiTaiLieu }}</span>
                    </td>
                    <td style="font-size: 11.5px; color: var(--color-text-muted); white-space: nowrap;">
                        <div style="font-weight: 600; color: var(--color-text-secondary);">
                            {{ $shortFormat }} ({{ round(($doc->DungLuong ?? 0) / 1024, 1) }} KB)
                        </div>
                        @if($doc->NgayTaiLen)
                            <div style="font-size: 11px; margin-top: 2px;">
                                {{ date('d/m/Y H:i', strtotime($doc->NgayTaiLen)) }}
                            </div>
                        @endif
                    </td>
                    <td class="col-actions">
                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                            <button type="button" 
                                    class="stu-btn stu-btn-outline stu-btn-sm btn-view-doc" 
                                    data-doc-id="{{ $doc->MaTaiLieu }}" 
                                    data-doc-title="{{ $doc->TenTaiLieu }}" 
                                    data-doc-ext="{{ strtolower($doc->DinhDang ?? pathinfo($doc->DuongDan, PATHINFO_EXTENSION)) }}" 
                                    data-doc-url="{{ asset($doc->DuongDan) }}" 
                                    data-view-url="{{ route('documents.view', $doc->MaTaiLieu) }}"
                                    data-preview-url="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                    data-download-url="{{ route('documents.download', $doc->MaTaiLieu) }}"
                                    title="Xem trực tiếp trong trình duyệt không cần tải về">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Xem file</span>
                            </button>
                            <x-nut-bam variant="secondary" size="sm" href="{{ route('documents.download', $doc->MaTaiLieu) }}">
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Tải về</span>
                            </x-nut-bam>
                            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                                <form method="POST" action="{{ route('meetings.documents.remove', [$meeting->MaPhienHop, $doc->MaTaiLieu]) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn tài liệu {{ addslashes($doc->TenTaiLieu) }} khỏi phiên họp? (Dữ liệu vẫn được bảo toàn trong hệ thống)');" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="stu-btn stu-btn-outline stu-btn-xs" style="color: var(--color-text-secondary); padding: 4px 8px; font-size: 11px; display: inline-flex; align-items: center; gap: 3px;" title="Ẩn tài liệu (Bảo toàn dữ liệu)">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                        <span>Ẩn</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-bang-du-lieu>
    </div>

    <!-- ==================== TAB 6: NỘI DUNG BIỂU QUYẾT (BR-09 BẢO MẬT BỎ PHIẾU KÍN) ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'voting' ? 'active' : '' }}" id="pane-voting">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-4);">
            <div>
                <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                    Nội dung Biểu quyết &amp; Kiểm phiếu Bảo mật (BR-09)
                </h3>
                <p style="font-size: var(--font-size-xs); color: var(--color-text-muted);">
                    Bảo vệ <strong>nguyên tắc bỏ phiếu kín</strong>: Chỉ hiển thị tổng kết quả kiểm phiếu và tỷ lệ % tán thành; không hiển thị lựa chọn của từng cá nhân trên giao diện và API (hệ thống chỉ đối chiếu khóa tham dự nội bộ để chống bỏ phiếu trùng theo BR-11).
                </p>
            </div>
            @if(! $meeting->isClosedOrCancelled() && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']) && $meeting->chuongTrinhHop->isNotEmpty())
                <x-nut-bam variant="primary" size="sm" data-modal-open="addVotingModal">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tạo nội dung biểu quyết</span>
                </x-nut-bam>
            @endif
        </div>

        @if($meeting->isClosedOrCancelled())
            <div style="margin-bottom: var(--space-4); padding: 12px 16px; border-radius: 10px; border: 1px solid #fecaca; border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b; font-size: 13px; line-height: 1.5; display: flex; align-items: flex-start; gap: 10px;">
                <i class="bi bi-lock-fill" style="color: #dc2626; font-size: 15px; margin-top: 2px; flex-shrink: 0;"></i>
                <span>
                    <strong>Phiên họp đã kết thúc hoặc đã hủy:</strong> Không thể tạo mới, mở cổng hoặc thực hiện bỏ phiếu biểu quyết cho phiên họp này.
                </span>
            </div>
        @endif

        @php
            $eligibleVotersCount = $meeting->thamDu->filter(function ($att) {
                $hasRight = (bool) ($att->thanhVienHdt?->CoQuyenBieuQuyet ?? true);
                $isPresent = in_array($att->TrangThaiThamDu, ['PRESENT', 'Có mặt']);
                return $hasRight && $isPresent;
            })->count();
        @endphp
        <div style="margin-bottom: var(--space-4); padding: 12px 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: space-between; font-size: var(--font-size-xs);">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #dcfce7; color: #16a34a; font-weight: 700;">✓</span>
                <span style="color: #14532d;">
                    <strong>Xác định thành viên biểu quyết (BR-07):</strong> Có <strong>{{ $eligibleVotersCount }} / {{ $meeting->thamDu->count() }}</strong> thành viên đủ điều kiện bỏ phiếu (Thành viên chính thức HĐT có quyền BQ &amp; đã điểm danh có mặt).
                </span>
            </div>
            <span class="stu-badge stu-badge-success" style="font-weight: 700;">
                {{ $eligibleVotersCount }} Cử tri hợp lệ
            </span>
        </div>

        @if($meeting->noiDungBieuQuyet->isEmpty())
            <div class="stu-card" style="padding: var(--space-10); text-align: center;">
                <p style="color: var(--color-text-muted); font-size: var(--font-size-sm);">
                    Phiên họp này chưa khởi tạo nội dung biểu quyết nào.
                </p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: var(--space-4);">
                @foreach($meeting->noiDungBieuQuyet as $vote)
                    @php
                        $summary = $votingSummaries[$vote->MaNoiDung] ?? [
                            'total' => 0,
                            'present_count' => $eligibleVotersCount,
                            'agree' => 0,
                            'agree_percent' => 0,
                            'disagree' => 0,
                            'disagree_percent' => 0,
                            'abstain' => 0,
                            'abstain_percent' => 0,
                            'pass_threshold' => 50,
                            'is_passed' => false,
                        ];
                    @endphp
                    <div class="stu-card" style="padding: var(--space-6);">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: var(--space-4); margin-bottom: var(--space-4);">
                            <div>
                                <div style="display: flex; align-items: center; gap: var(--space-2); margin-bottom: var(--space-1);">
                                    <span style="font-size: 11px; font-weight: 700; color: var(--color-primary);">CÂU HỎI BIỂU QUYẾT #{{ $vote->MaNoiDung }}</span>
                                    <x-nhan-trang-thai :status="$vote->TrangThai" />
                                </div>
                                <h4 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-text-main);">
                                    {{ $vote->NoiDung }}
                                </h4>
                            </div>
                            @if($summary['needs_tie_decision'] ?? false)
                                <span class="stu-badge stu-badge-warning" style="font-size: var(--font-size-sm); padding: 4px 12px; white-space: nowrap;">
                                    {{ $summary['agree_percent'] }}% Tán thành (Hòa phiếu · Chờ QĐ)
                                </span>
                            @else
                                <span class="stu-badge {{ $summary['is_passed'] ? 'stu-badge-success' : 'stu-badge-warning' }}" style="font-size: var(--font-size-sm); padding: 4px 12px; white-space: nowrap;">
                                    {{ $summary['agree_percent'] }}% Tán thành
                                </span>
                            @endif
                        </div>

                        <!-- Tiến độ biểu quyết tổng hợp (Tính trên tổng đại biểu có mặt theo quy chế) -->
                        <div style="margin-bottom: var(--space-4);">
                            <div style="height: 10px; width: 100%; display: flex; border-radius: var(--radius-full); overflow: hidden; background: var(--color-bg-subtle);">
                                @if($summary['total'] > 0)
                                    <div style="width: {{ min($summary['agree_percent'], 100) }}%; background-color: var(--color-success);" title="Tán thành: {{ $summary['agree'] }} ({{ $summary['agree_percent'] }}%)"></div>
                                    <div style="width: {{ min($summary['disagree_percent'], 100) }}%; background-color: var(--color-danger);" title="Không tán thành: {{ $summary['disagree'] }} ({{ $summary['disagree_percent'] }}%)"></div>
                                    <div style="width: {{ min($summary['abstain_percent'], 100) }}%; background-color: var(--color-warning);" title="Không ý kiến: {{ $summary['abstain'] }} ({{ $summary['abstain_percent'] }}%)"></div>
                                @else
                                    <div style="width: 100%; background-color: var(--color-border);"></div>
                                @endif
                            </div>
                        </div>

                        <!-- Kết quả kiểm phiếu 3 phương án bảo mật -->
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: var(--space-4); background: var(--color-bg-subtle); padding: var(--space-3); border-radius: var(--radius-md); font-size: var(--font-size-xs); text-align: center;">
                            <div>
                                <span style="color: var(--color-text-muted);">Tổng số phiếu:</span>
                                <div><strong>{{ $summary['total'] }} / {{ $summary['present_count'] ?? $eligibleVotersCount }}</strong></div>
                            </div>
                            <div>
                                <span style="color: var(--color-success);">Tán thành:</span>
                                <div><strong>{{ $summary['agree'] }}</strong> ({{ $summary['agree_percent'] }}%)</div>
                            </div>
                            <div>
                                <span style="color: var(--color-danger);">Không tán thành:</span>
                                <div><strong>{{ $summary['disagree'] }}</strong> ({{ $summary['disagree_percent'] }}%)</div>
                            </div>
                            <div>
                                <span style="color: var(--color-warning);">Không ý kiến:</span>
                                <div><strong>{{ $summary['abstain'] }}</strong> ({{ $summary['abstain_percent'] }}%)</div>
                            </div>
                        </div>

                        <div style="margin-top: var(--space-3); display: flex; justify-content: flex-end; align-items: center; gap: 8px; flex-wrap: wrap;">
                            @php
                                $isVoteOpening = in_array($vote->TrangThai, ['OPENING', 'Đang mở biểu quyết', 'Đang mở']);
                                $isVoteClosed = in_array($vote->TrangThai, ['CLOSED', 'Đã đóng']);
                            @endphp
                            @if(! $meeting->isClosedOrCancelled() && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                                @if(! $isVoteOpening && ! $isVoteClosed)
                                    <form method="POST" action="{{ route('votes.open', $vote->MaNoiDung) }}" style="display: inline; margin: 0;">
                                        @csrf
                                        <button type="submit" class="stu-btn stu-btn-success stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px; font-weight: 600;">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>Mở biểu quyết</span>
                                        </button>
                                    </form>
                                @elseif($isVoteOpening)
                                    <form method="POST" action="{{ route('votes.close', $vote->MaNoiDung) }}" style="display: inline; margin: 0;" onsubmit="return confirm('Bạn có chắc muốn đóng và chốt kết quả biểu quyết này?');">
                                        @csrf
                                        <button type="submit" class="stu-btn stu-btn-danger stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px; font-weight: 600;">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
                                            <span>Đóng biểu quyết</span>
                                        </button>
                                    </form>
                                @endif
                            @endif
                            <a href="{{ route('votes.show', $vote->MaNoiDung) }}" class="stu-btn {{ ($isVoteOpening && ! $meeting->isClosedOrCancelled()) ? 'stu-btn-primary' : 'stu-btn-outline' }} stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;">
                                <span>{{ ($isVoteOpening && ! $meeting->isClosedOrCancelled()) ? 'Vào phòng bỏ phiếu' : 'Xem chi tiết kiểm phiếu' }} &rarr;</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- ==================== TAB 7: NGHỊ QUYẾT LIÊN QUAN ==================== -->
    <div class="stu-tab-pane {{ $activeTab === 'resolutions' ? 'active' : '' }}" id="pane-resolutions">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: var(--space-4);">
            <h3 style="font-size: var(--font-size-base); font-weight: 700; color: var(--color-primary); margin-bottom: 2px;">
                Nghị quyết được ban hành từ Phiên họp này
            </h3>
            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                @if($meeting->isEnded())
                    <x-nut-bam variant="primary" size="sm" data-modal-open="createMeetingResolutionModal">
                        <i class="bi bi-plus-lg"></i>
                        <span>Lập Nghị quyết cho phiên này</span>
                    </x-nut-bam>
                @else
                    <x-nut-bam variant="danger" size="sm" data-modal-open="endMeetingModal">
                        <i class="bi bi-check2-circle"></i>
                        <span>Kết thúc phiên họp ngay</span>
                    </x-nut-bam>
                @endif
            @endif
        </div>

        @if(! $meeting->isEnded())
            <div style="margin-bottom: var(--space-4); padding: 12px 16px; border-radius: 10px; border: 1px solid #fecaca; border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b; font-size: 13px; line-height: 1.5; display: flex; align-items: flex-start; gap: 10px;">
                <i class="bi bi-exclamation-octagon-fill" style="color: #dc2626; font-size: 16px; margin-top: 2px; flex-shrink: 0;"></i>
                <div>
                    <strong>Phiên họp chưa kết thúc — Không thể ban hành Nghị quyết:</strong>
                    Theo quy chế Hội đồng trường, chỉ sau khi bấm <strong>Kết thúc phiên họp</strong> để chốt thời gian kết thúc thực tế thì hệ thống mới cho phép lập và ban hành Nghị quyết cho phiên họp này.
                </div>
            </div>
        @endif

        <x-bang-du-lieu 
            :headers="['Số hiệu nghị quyết', 'Trích yếu', 'Ngày ban hành', 'Trạng thái hiệu lực']"
            :hasActions="true"
            actionTitle="Thao tác"
            :empty="$resolutions->isEmpty()"
            emptyTitle="Chưa có nghị quyết nào"
            emptyMessage="Phiên họp này chưa ban hành nghị quyết chính thức nào."
        >
            @foreach($resolutions as $res)
                <tr>
                    <td style="font-weight: 700; color: var(--color-primary); white-space: nowrap;">
                        {{ $res->SoNghiQuyet }}
                    </td>
                    <td class="stu-max-w-md">
                        <div style="font-weight: 600;">{{ $res->TrichYeu }}</div>
                    </td>
                    <td style="white-space: nowrap; font-size: var(--font-size-xs);">
                        {{ $res->NgayBanHanh ? $res->NgayBanHanh->format('d/m/Y') : '' }}
                    </td>
                    <td>
                        <x-nhan-trang-thai :status="$res->TrangThai" />
                    </td>
                    <td class="col-actions">
                        <x-nut-bam variant="outline" size="sm" href="{{ url('/resolutions/' . $res->MaNghiQuyet) }}">
                            <span>Xem văn bản</span>
                        </x-nut-bam>
                    </td>
                </tr>
            @endforeach
        </x-bang-du-lieu>
    </div>
</x-the-chuyen>

<!-- ==================== CÁC MODAL THAO TÁC ==================== -->

<!-- Modal 1: Mời thêm thành viên (BR-02) -->
<x-hop-thoai id="addMemberModal" title="Mời Thành viên Hội đồng tham dự" size="md">
    <form method="POST" action="{{ route('meetings.members.add', $meeting->MaPhienHop) }}" id="addMemberForm">
        @csrf
        @if($availableMembers->isNotEmpty())
            <x-bieu-mau.o-chon name="MaThanhVien" label="Chọn thành viên Hội đồng" required hint="Danh sách tự động loại bỏ các thành viên đã có trong phiên (BR-02)">
                @foreach($availableMembers as $m)
                    <option value="{{ $m->MaThanhVien }}">
                        {{ $m->nguoiDung?->HoTen }} ({{ $m->ChucDanh }})
                    </option>
                @endforeach
            </x-bieu-mau.o-chon>

            <x-bieu-mau.o-chon name="TrangThaiThamDu" label="Trạng thái mời ban đầu" required>
                <option value="Chờ điểm danh" selected>Chờ điểm danh</option>
                <option value="Có mặt">Có mặt</option>
                <option value="Vắng">Vắng</option>
            </x-bieu-mau.o-chon>

            <x-bieu-mau.vung-van-ban name="GhiChu" label="Ghi chú" rows="2" placeholder="Nhập ghi chú (nếu có)..." />

            <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
                <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
                <x-nut-bam type="submit" variant="primary">Thêm vào phiên họp</x-nut-bam>
            </div>
        @else
            <div style="padding: 16px; background: #FEF3C7; border: 1px solid #F59E0B; border-radius: 8px; margin-bottom: var(--space-4); color: #92400E; font-size: 13px; line-height: 1.6;">
                <div style="font-weight: 700; margin-bottom: 6px; display: flex; align-items: center; gap: 8px; font-size: 14px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Tất cả thành viên Hội đồng trường đã có mặt trong phiên họp
                </div>
                Hiện tại tất cả thành viên trong Hội đồng trường đều đã được đưa vào danh sách tham dự phiên họp này (tuân thủ quy tắc <strong>BR-02: Chống mời trùng lặp</strong>).
                <div style="margin-top: 8px;">
                    • Để ẩn một thành viên khỏi danh sách tham dự phiên họp, bạn chỉ cần bấm nút <strong>[Ẩn]</strong> tại dòng của thành viên đó trong bảng.<br>
                    • Sau khi ẩn, thành viên đó sẽ tự động xuất hiện lại trong hộp thoại này để có thể mời lại khi cần.
                </div>
            </div>
            <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
                <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
            </div>
        @endif
    </form>
</x-hop-thoai>

<!-- Modal 2: Mời khách tham gia (BR-03) -->
<x-hop-thoai id="addGuestModal" title="Mời Khách tham dự Phiên họp" size="md">
    <form method="POST" action="{{ route('meetings.guests.add', $meeting->MaPhienHop) }}">
        @csrf
        @if(isset($availableGuests) && $availableGuests->isNotEmpty())
            <div style="background: var(--color-bg-subtle, #f8fafc); border: 1px solid var(--color-border, #e2e8f0); border-radius: var(--radius-md, 6px); padding: 12px; margin-bottom: var(--space-4);">
                <div style="font-weight: 600; font-size: var(--font-size-sm); color: var(--color-primary); margin-bottom: 6px;">
                    Cách 1: Chọn khách mời đã có trong danh bạ
                </div>
                <select name="MaKhachMoi" id="select_available_guest" class="stu-select" onchange="handleSelectExistingGuest(this)">
                    <option value="">-- Hoặc nhập mới thông tin bên dưới --</option>
                    @foreach($availableGuests as $g)
                        <option value="{{ $g->MaKhachMoi }}"
                            title="{{ $g->HoTen }}{{ $g->DonViCongTac ? ' - ' . $g->DonViCongTac : '' }}{{ $g->ChucVu ? ' (' . $g->ChucVu . ')' : '' }}"
                            data-hoten="{{ $g->HoTen }}"
                            data-donvi="{{ $g->DonViCongTac }}"
                            data-chucvu="{{ $g->ChucVu }}"
                            data-email="{{ $g->Email }}"
                            data-phone="{{ $g->SoDienThoai }}">
                            {{ \Illuminate\Support\Str::limit($g->HoTen, 24) }}{{ $g->DonViCongTac ? ' - ' . \Illuminate\Support\Str::limit($g->DonViCongTac, 22) : '' }}{{ $g->ChucVu ? ' (' . \Illuminate\Support\Str::limit($g->ChucVu, 18) . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; align-items: center; margin: 12px 0; color: var(--color-text-muted); font-size: 11px;">
                <hr style="flex: 1; border: none; border-top: 1px dashed var(--color-border);">
                <span style="padding: 0 8px; font-weight: 600; text-transform: uppercase;">Cách 2: Nhập thông tin khách mời mới</span>
                <hr style="flex: 1; border: none; border-top: 1px dashed var(--color-border);">
            </div>
        @endif

        <div id="new_guest_fields_wrap">
            <x-bieu-mau.o-nhap name="HoTen" id="guest_hoten" label="Họ và tên khách mời" placeholder="Ví dụ: GS. TS. Nguyễn Văn Chuyên Gia" />
            <div class="stu-grid stu-grid-cols-2">
                <x-bieu-mau.o-nhap name="DonViCongTac" id="guest_donvi" label="Cơ quan / Đơn vị" placeholder="Đại học Quốc gia..." />
                <x-bieu-mau.o-nhap name="ChucVu" id="guest_chucvu" label="Chức vụ" placeholder="Trưởng ban..." />
            </div>
            <div class="stu-grid stu-grid-cols-2">
                <x-bieu-mau.o-nhap type="email" name="Email" id="guest_email" label="Email liên hệ" placeholder="expert@domain.com" />
                <x-bieu-mau.o-nhap type="text" name="SoDienThoai" id="guest_phone" label="Số điện thoại" placeholder="0901234567" />
            </div>
        </div>

        <x-bieu-mau.vung-van-ban name="NoiDungMoi" label="Nội dung mời tham gia" placeholder="Tham gia đóng góp ý kiến về đề án..." required rows="2" />
        <x-bieu-mau.o-chon name="TrangThaiThamDu" label="Trạng thái tham dự" required>
            <option value="Đã gửi giấy mời">Đã gửi giấy mời</option>
            <option value="Xác nhận tham dự">Xác nhận tham dự</option>
            <option value="Có mặt">Có mặt</option>
            <option value="Vắng">Vắng</option>
        </x-bieu-mau.o-chon>

        <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
            <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
            <x-nut-bam type="submit" variant="primary">Xác nhận mời khách</x-nut-bam>
        </div>
    </form>
</x-hop-thoai>

<!-- Modal 3: Đưa hồ sơ vào chương trình họp (BR-08) -->
<x-hop-thoai id="addAgendaModal" title="Thêm Nội Dung Vào Chương Trình Họp" size="lg">
    <form method="POST" action="{{ route('meetings.agenda.add', $meeting->MaPhienHop) }}" style="width: 100%; max-width: 100%; box-sizing: border-box;">
        @csrf
        <div style="background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px;">
            <div style="color: var(--color-text-muted); display: flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>Phiên họp #{{ $meeting->MaPhienHop }} &bull; Cán bộ cập nhật:</span>
            </div>
            <div style="font-weight: 700; color: var(--color-primary);">
                {{ Auth::user()?->HoTen ?? 'Thư ký HĐT' }}
                <span class="stu-badge stu-badge-info" style="font-size: 10px; margin-left: 4px;">{{ in_array($role, ['CHAIR', 'CHỦ TỊCH HỘI ĐỒNG TRƯỜNG']) ? 'Chủ tịch HĐT' : 'Thư ký HĐT' }}</span>
            </div>
        </div>

        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                Nội dung chương trình họp <span id="addAgendaNoiDungRequiredMark" style="color: #dc2626;">*</span>
            </label>
            <textarea id="addAgendaNoiDungInput" name="NoiDung" required minlength="3" rows="2" class="stu-form-control" placeholder="Nhập trực tiếp nội dung vấn đề cần họp và thảo luận trong phiên này...">{{ old('NoiDung') }}</textarea>
        </div>

        <div class="stu-form-group" style="margin-bottom: 16px; width: 100%; max-width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <span>Hồ sơ trình liên kết (Mã hồ sơ — Tùy chọn)</span>
                <span style="font-size: 11px; font-weight: normal; color: var(--color-text-muted); text-transform: none;">Chỉ hiển thị hồ sơ đủ điều kiện chưa thuộc phiên (BR-08)</span>
            </label>

            <div style="position: relative; width: 100%; max-width: 100%; box-sizing: border-box;">
                <select 
                    name="MaHoSo" 
                    id="addAgendaDossierSelect" 
                    class="stu-form-control"
                    style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; height: 42px; font-size: 13.5px; border-radius: 8px; border: 1.5px solid #CBD5E1; padding-right: 36px; background-color: var(--color-bg-subtle);"
                >
                    <option value="">-- Không gắn hồ sơ trình (chỉ thảo luận theo nội dung) --</option>
                    @php
                        $groupedDossiers = ($availableDossiers ?? collect([]))->groupBy(function($item) {
                            return $item->donVi?->TenDonVi ?: 'Đơn vị khác';
                        });
                    @endphp
                    @foreach($groupedDossiers as $unitName => $dossiers)
                        <optgroup label="🏢 {{ $unitName }} ({{ $dossiers->count() }} hồ sơ)">
                            @foreach($dossiers as $d)
                                @php
                                    $dossierCode = $d->ma_ho_so_hien_thi;
                                    $dossierTitle = $d->TieuDe;
                                    $submitter = $d->nguoiDung?->HoTen ?: 'Cán bộ đơn vị';
                                    $unit = $d->donVi?->TenDonVi ?: 'Chưa rõ đơn vị';
                                    $summary = $d->NoiDungTomTat ?: 'Chưa có tóm tắt nội dung';
                                @endphp
                                <option 
                                    value="{{ $d->MaHoSo }}"
                                    data-code="{{ $dossierCode }}"
                                    data-title="{{ $dossierTitle }}"
                                    data-unit="{{ $unit }}"
                                    data-submitter="{{ $submitter }}"
                                    data-summary="{{ $summary }}"
                                >
                                    {{ $dossierCode }}: {{ Str::limit($dossierTitle, 65) }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            {{-- Thẻ Preview chi tiết hồ sơ được chọn --}}
            <div id="addAgendaDossierPreview" style="display: none; margin-top: 10px; padding: 12px 14px; background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; font-size: 13px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; flex-wrap: wrap; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span id="agendaPreviewCodeBadge" style="background: rgba(0, 58, 140, 0.1); color: var(--color-primary); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;"></span>
                        <span id="agendaPreviewUnitBadge" style="background: #E0E7FF; color: #3730A3; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;"></span>
                    </div>
                    <span style="font-size: 11.5px; color: #15803D; font-weight: 600;">✓ Hồ sơ đủ điều kiện đưa vào phiên họp</span>
                </div>
                <div id="agendaPreviewTitle" style="font-weight: 700; color: #166534; line-height: 1.4; margin-bottom: 4px;"></div>
                <div style="display: flex; align-items: center; gap: 12px; font-size: 12px; color: #15803D;">
                    <span id="agendaPreviewSubmitter"></span>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <x-bieu-mau.nhan>Thứ tự xem xét (Tự động tăng nếu để trống)</x-bieu-mau.nhan>
                <input type="number" name="ThuTu" min="1" class="stu-input" placeholder="Ví dụ: 1, 2, 3...">
                <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 4px;">
                    * Không trùng thứ tự trong cùng phiên họp
                </div>
            </div>
            <div class="stu-form-group" style="margin-bottom: 0;">
                <x-bieu-mau.nhan>Trạng thái xử lý</x-bieu-mau.nhan>
                <select name="TrangThai" class="stu-form-control">
                    @foreach(\App\Models\ChuongTrinhHop::STATUSES as $st)
                        <option value="{{ $st }}" {{ $st === 'Chưa xem xét' ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <x-bieu-mau.vung-van-ban name="GhiChu" label="Ghi chú xem xét" rows="2" placeholder="Ghi chú về nội dung trình bày..." />

        <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
            <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
            <x-nut-bam type="submit" variant="primary">Lưu chương trình họp</x-nut-bam>
        </div>
    </form>
</x-hop-thoai>

<!-- Modal 4: Gắn tài liệu từ Hồ sơ trình hoặc Tải lên tài liệu mới cho phiên họp -->
@php
    $hasDossierDocsToPick = $meetingDossiers->contains(fn ($hs) => $hs->taiLieu && $hs->taiLieu->isNotEmpty());
    $defaultDocSource = old('doc_source', $hasDossierDocsToPick ? 'from_dossier' : 'upload_new');
    $meetingDossierDocsPayload = $meetingDossiers->mapWithKeys(function ($hs) use ($attachedMeetingDocIds) {
        return [
            (string) $hs->MaHoSo => [
                'id' => (int) $hs->MaHoSo,
                'code' => $hs->ma_ho_so_hien_thi,
                'title' => $hs->TieuDe,
                'docs' => ($hs->taiLieu ?? collect())->map(fn ($d) => [
                    'id' => (int) $d->MaTaiLieu,
                    'name' => $d->TenTaiLieu,
                    'type' => $d->LoaiTaiLieu ?: 'Tài liệu hồ sơ',
                    'ext' => strtoupper((string) ($d->DinhDang ?: pathinfo((string) $d->DuongDan, PATHINFO_EXTENSION))),
                    'size_kb' => round(($d->DungLuong ?? 0) / 1024, 1),
                    'attached' => in_array((int) $d->MaTaiLieu, $attachedMeetingDocIds, true),
                ])->values()->all(),
            ],
        ];
    })->all();
@endphp
<x-hop-thoai id="uploadDocModal" title="Gắn / Tải Lên Tài Liệu Phiên Họp" size="md">
    <form method="POST" action="{{ route('meetings.documents.upload', $meeting->MaPhienHop) }}" enctype="multipart/form-data" id="modalUploadDocForm">
        @csrf
        <input type="hidden" name="doc_source" id="meetingDocSourceInput" value="{{ $defaultDocSource }}">

        {{-- Thanh chọn 2 chế độ nguồn tài liệu --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 4px; background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 10px; margin-bottom: 16px;">
            <button type="button" id="docModeBtnFromDossier" data-doc-mode="from_dossier"
                    style="padding: 8px 10px; border-radius: 7px; border: 0; font-size: 12.5px; font-weight: 700; cursor: pointer; transition: all 0.15s ease;">
                <i class="bi bi-folder2-open"></i> Chọn từ Hồ sơ trình
            </button>
            <button type="button" id="docModeBtnUploadNew" data-doc-mode="upload_new"
                    style="padding: 8px 10px; border-radius: 7px; border: 0; font-size: 12.5px; font-weight: 700; cursor: pointer; transition: all 0.15s ease;">
                <i class="bi bi-cloud-arrow-up"></i> Tải lên tệp mới
            </button>
        </div>

        {{-- CHẾ ĐỘ 1: CHỌN TÀI LIỆU CÓ SẴN TỪ HỒ SƠ TRÌNH TRONG CHƯƠNG TRÌNH HỌP --}}
        <div id="docPanelFromDossier" style="display: {{ $defaultDocSource === 'from_dossier' ? 'block' : 'none' }};">
            @if($meetingDossiers->isEmpty())
                <div style="padding: 14px; border-radius: 8px; background: var(--color-bg-subtle); border: 1px dashed var(--color-border); font-size: 12.5px; color: var(--color-text-secondary); margin-bottom: 12px;">
                    Phiên họp này chưa gắn <strong>Hồ sơ trình</strong> nào trong Tab <em>4. Chương trình họp</em>. Vui lòng đưa hồ sơ vào chương trình họp trước, hoặc chuyển sang tab <strong>Tải lên tệp mới</strong> để đính tài liệu điều hành chung.
                </div>
            @else
                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Chọn Hồ sơ trình trong Chương trình họp <span style="color: var(--color-danger);">*</span>
                    </label>
                    <select name="MaHoSo" id="fromDossierSelect" class="stu-form-control" style="height: 38px; font-size: 13px;">
                        <option value="">-- Chọn Hồ sơ trình để lấy tài liệu --</option>
                        @foreach($meetingDossiers as $hs)
                            <option value="{{ $hs->MaHoSo }}"
                                title="[Mục #{{ $hs->agenda_order }}] {{ $hs->ma_ho_so_hien_thi }} — {{ $hs->TieuDe }} ({{ $hs->taiLieu->count() }} tệp)"
                                {{ (string) old('MaHoSo') === (string) $hs->MaHoSo ? 'selected' : '' }}>
                                #{{ $hs->agenda_order }} {{ $hs->ma_ho_so_hien_thi }} — {{ \Illuminate\Support\Str::limit($hs->TieuDe, 34) }} ({{ $hs->taiLieu->count() }} tệp)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="stu-form-group" style="margin-bottom: 12px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Tài liệu thuộc hồ sơ đã chọn <span style="color: var(--color-danger);">*</span>
                    </label>
                    <div id="fromDossierDocsContainer" style="border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 12px; background: var(--color-bg-subtle); max-height: 220px; overflow-y: auto; font-size: 12.5px; color: var(--color-text-muted);">
                        Vui lòng chọn một Hồ sơ trình ở trên để xem danh sách tài liệu của hồ sơ đó.
                    </div>
                </div>
            @endif
        </div>

        {{-- CHẾ ĐỘ 2: TẢI LÊN TỆP MỚI CHO PHIÊN HỌP (GẮN KÈM MÃ HỒ SƠ TRÌNH) --}}
        <div id="docPanelUploadNew" style="display: {{ $defaultDocSource === 'upload_new' ? 'block' : 'none' }};">
            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Thuộc Hồ sơ trình (Mã HS)
                </label>
                <select name="MaHoSo" id="uploadNewDossierSelect" class="stu-form-control" style="height: 38px; font-size: 13px;">
                    <option value="">-- Tài liệu chung toàn phiên họp (Kịch bản / Biên bản chung) --</option>
                    @foreach($meetingDossiers as $hs)
                        <option value="{{ $hs->MaHoSo }}"
                            title="[Mục #{{ $hs->agenda_order }}] {{ $hs->ma_ho_so_hien_thi }} — {{ $hs->TieuDe }}"
                            {{ (string) old('MaHoSo') === (string) $hs->MaHoSo ? 'selected' : '' }}>
                            #{{ $hs->agenda_order }} {{ $hs->ma_ho_so_hien_thi }} — {{ \Illuminate\Support\Str::limit($hs->TieuDe, 38) }}
                        </option>
                    @endforeach
                </select>
                <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 4px;">
                    Nếu chọn Hồ sơ trình, tệp tải lên sẽ gắn đồng thời vào <strong>Phiên họp</strong> (<code>TAI_LIEU_PHIEN_HOP</code>) và <strong>Hồ sơ trình</strong> (<code>TAI_LIEU_HO_SO</code>) để biết rõ nguồn mã hồ sơ.
                </div>
            </div>

            <x-bieu-mau.o-nhap name="TenTaiLieu" id="modalDocTitleInput" label="Tên tài liệu" placeholder="Ví dụ: Tờ trình mở ngành / Kịch bản điều hành phiên họp" required />
            <x-bieu-mau.o-chon name="LoaiTaiLieu" id="modalDocTypeSelect" label="Phân loại tài liệu" required>
                <option value="Tài liệu hồ sơ trình">Tài liệu hồ sơ trình</option>
                <option value="Kịch bản họp">Kịch bản họp</option>
                <option value="Dự thảo kết luận">Dự thảo kết luận</option>
                <option value="Tài liệu chung">Tài liệu chung</option>
                <option value="Biên bản họp">Biên bản họp</option>
            </x-bieu-mau.o-chon>
            
            <div class="stu-form-group">
                <x-bieu-mau.nhan required>Tập tin đính kèm (PDF, Word, Excel, PPT - Max 20MB)</x-bieu-mau.nhan>
                <input type="file" name="file" id="modalDocFileInput" class="stu-input" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                <div id="modalDocFormatError" class="stu-form-error" style="display: none; color: var(--color-danger, #ef4444); font-size: 12px; margin-top: 6px; font-weight: 500;"></div>
                <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 4px;">
                    * Định dạng được phép: <strong>.pdf, .doc, .docx, .xls, .xlsx, .ppt, .pptx</strong>. Hệ thống sẽ báo lỗi nếu tải lên tệp khác định dạng.
                </div>
            </div>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
            <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
            <x-nut-bam type="submit" variant="primary" id="modalDocSubmitBtn">Lưu tài liệu</x-nut-bam>
        </div>
    </form>
</x-hop-thoai>

<!-- Modal 5: Khởi tạo nội dung biểu quyết cho phiên họp -->
<x-hop-thoai id="addVotingModal" title="Khởi Tạo Nội Dung Biểu Quyết" size="lg">
    <form method="POST" action="{{ route('votes.store') }}" enctype="multipart/form-data" style="width: 100%; max-width: 100%; box-sizing: border-box;">
        @csrf
        <div class="stu-form-group" style="margin-bottom: 16px; width: 100%; max-width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <span>Chương trình họp liên kết <span style="color: #dc2626;">*</span></span>
                <span style="font-size: 11px; font-weight: normal; color: var(--color-text-muted); text-transform: none;">Thuộc {{ $meeting->TenPhienHop }}</span>
            </label>

            <div style="position: relative; width: 100%; max-width: 100%; box-sizing: border-box;">
                <select 
                    name="MaChuongTrinh" 
                    id="meetingVoteAgendaSelect"
                    required 
                    class="stu-form-control"
                    style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; height: 42px; font-size: 13.5px; border-radius: 8px; border: 1.5px solid #CBD5E1; padding-right: 36px; background-color: var(--color-bg-subtle);"
                >
                    <option value="">-- Chọn nội dung chương trình họp cần biểu quyết --</option>
                    @foreach($meeting->chuongTrinhHop->sortBy('ThuTu') as $agendaItem)
                        @php
                            $agendaContent = $agendaItem->NoiDung ?: ($agendaItem->hoSoTrinh?->TieuDe ?? 'Nội dung chương trình');
                            $dossierCode = $agendaItem->hoSoTrinh?->ma_ho_so_hien_thi ?? ('#CT-' . $agendaItem->MaChuongTrinh);
                            $submitter = $agendaItem->hoSoTrinh?->nguoiDung?->HoTen ?? ($agendaItem->hoSoTrinh?->donVi?->TenDonVi ?? 'Thư ký HĐT');
                        @endphp
                        <option 
                            value="{{ $agendaItem->MaChuongTrinh }}"
                            data-order="{{ $agendaItem->ThuTu }}"
                            data-code="{{ $dossierCode }}"
                            data-title="{{ $agendaContent }}"
                            data-submitter="{{ $submitter }}"
                        >
                            #{{ $agendaItem->ThuTu }} ({{ $dossierCode }}): {{ Str::limit($agendaContent, 75) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Thẻ Preview chi tiết chương trình được chọn --}}
            <div id="meetingVoteAgendaPreview" style="display: none; margin-top: 10px; padding: 12px 14px; background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; font-size: 13px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; flex-wrap: wrap; gap: 6px;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span id="meetingVotePreviewOrderBadge" style="background: #15803D; color: #ffffff; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;"></span>
                        <span id="meetingVotePreviewCodeBadge" style="background: rgba(0, 58, 140, 0.1); color: var(--color-primary); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;"></span>
                    </div>
                </div>
                <div id="meetingVotePreviewTitle" style="font-weight: 600; color: #166534; line-height: 1.4; margin-bottom: 4px;"></div>
                <div style="font-size: 12px; color: #15803D;">
                    <span id="meetingVotePreviewSubmitter"></span>
                </div>
            </div>
        </div>

        <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; max-width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                Câu hỏi / Nội dung biểu quyết <span style="color: #dc2626;">*</span>
            </label>
            <textarea 
                name="NoiDung" 
                id="meetingVoteNoiDungInput"
                required 
                minlength="5" 
                maxlength="255" 
                rows="2"
                class="stu-form-control" 
                placeholder="Ví dụ: Biểu quyết thông qua Đề án kiện toàn cơ cấu tổ chức và nhân sự các đơn vị trực thuộc"
                style="width: 100%; max-width: 100%; box-sizing: border-box; border-radius: 8px; padding: 10px 12px; font-size: 13.5px; line-height: 1.4; resize: vertical;"
            >{{ old('NoiDung') }}</textarea>
            <small style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: block;">
                Nội dung này sẽ được hiển thị trên phiếu biểu quyết điện tử của tất cả thành viên Hội đồng trường.
            </small>
        </div>

        <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; max-width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                Ghi chú (Tùy chọn)
            </label>
            <textarea
                name="GhiChu"
                rows="2"
                maxlength="1000"
                class="stu-form-control"
                placeholder="Ghi chú bổ sung về tiêu chí, phạm vi hoặc lưu ý khi biểu quyết..."
                style="width: 100%; max-width: 100%; box-sizing: border-box; border-radius: 8px; padding: 8px 12px; font-size: 13px; line-height: 1.4; resize: vertical;"
            >{{ old('GhiChu') }}</textarea>
        </div>

        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                Chọn tài liệu thuộc Phiên họp #{{ $meeting->MaPhienHop }} ({{ $meeting->taiLieu->count() }} tài liệu)
            </label>
            @if($meeting->taiLieu->isNotEmpty())
                <div style="max-height: 120px; overflow-y: auto; border: 1px solid var(--color-border); border-radius: 8px; padding: 8px 12px; background: var(--color-bg-subtle);">
                    @foreach($meeting->taiLieu as $mDoc)
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; padding: 3px 0; cursor: pointer; margin: 0;">
                            <input type="checkbox" name="meeting_doc_ids[]" value="{{ $mDoc->MaTaiLieu }}">
                            <span><strong>#TL-{{ $mDoc->MaTaiLieu }}</strong> — {{ $mDoc->TenTaiLieu }} <span style="color: var(--color-text-muted); font-size: 11px;">({{ strtoupper($mDoc->DinhDang ?: 'PDF') }})</span></span>
                        </label>
                    @endforeach
                </div>
            @else
                <div style="padding: 8px 12px; border: 1px dashed var(--color-border); border-radius: 8px; font-size: 12px; color: var(--color-text-muted);">
                    Phiên họp này chưa có tài liệu gắn sẵn. Có thể tải tệp mới ở ô bên dưới.
                </div>
            @endif
        </div>

        <div class="stu-form-group" style="margin-bottom: 20px;">
            <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                Hoặc tải thêm tệp tài liệu mới phục vụ biểu quyết (Tùy chọn)
            </label>
            <input 
                type="file" 
                name="files[]" 
                multiple
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg"
                class="stu-form-control"
                style="height: 38px; font-size: 12px; padding: 6px 12px;"
            >
            <small style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: block;">
                Hỗ trợ đính kèm nhiều tệp tài liệu tham khảo (.pdf, .docx, .xlsx, .pptx, ảnh — tối đa 20MB/tệp).
            </small>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4); border-top: 1px solid var(--color-border); padding-top: 14px;">
            <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
            <x-nut-bam type="submit" variant="primary">Khởi tạo biểu quyết</x-nut-bam>
        </div>
    </form>
</x-hop-thoai>

<!-- Modal 6: Cập nhật từng mục chương trình họp (Đầy đủ thuộc tính bảng chuong_trinh_hop) -->
@if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
    @foreach($meeting->chuongTrinhHop->sortBy('ThuTu') as $agenda)
        <x-hop-thoai id="editMeetingAgendaModal-{{ $agenda->MaChuongTrinh }}" title="Cập Nhật Chương Trình Họp #{{ $agenda->MaChuongTrinh }}" size="md">
            <form method="POST" action="{{ route('agendas.update', $agenda->MaChuongTrinh) }}">
                @csrf
                @method('PUT')

                <div style="background: var(--color-bg-subtle); padding: 12px 14px; border-radius: var(--radius-md); margin-bottom: var(--space-4); font-size: var(--font-size-xs);">
                    <strong style="color: var(--color-primary);">Mã chương trình:</strong> #{{ $agenda->MaChuongTrinh }}
                    &bull; <strong>Phiên họp:</strong> #{{ $meeting->MaPhienHop }}
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Nội dung chương trình họp <span style="color: #dc2626;">*</span>
                    </label>
                    <textarea name="NoiDung" required minlength="3" rows="2" class="stu-form-control">{{ $agenda->NoiDung ?: $agenda->hoSoTrinh?->TieuDe }}</textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                    <div>
                        <x-bieu-mau.o-nhap type="number" name="ThuTu" label="Thứ tự xem xét" :value="$agenda->ThuTu" required />
                        <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 3px;">
                            * Không trùng thứ tự trong cùng phiên họp
                        </div>
                    </div>

                    <x-bieu-mau.o-chon name="TrangThai" label="Trạng thái xử lý" required>
                        @foreach(\App\Models\ChuongTrinhHop::STATUSES as $st)
                            <option value="{{ $st }}" {{ $agenda->TrangThai === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </x-bieu-mau.o-chon>
                </div>

                <x-bieu-mau.vung-van-ban name="GhiChu" label="Ghi chú kịch bản / Kết luận thảo luận" :value="$agenda->GhiChu" rows="3" />

                <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: var(--space-4);">
                    <x-nut-bam variant="secondary" data-modal-close>Đóng</x-nut-bam>
                    <x-nut-bam type="submit" variant="primary">Lưu cập nhật</x-nut-bam>
                </div>
            </form>
        </x-hop-thoai>
    @endforeach

    {{-- Modal Kết thúc phiên họp & Chốt Thời gian kết thúc thực tế --}}
    @if(! $meeting->isEnded())
        <x-hop-thoai id="endMeetingModal" title="Kết Thúc Phiên Họp #{{ $meeting->MaPhienHop }}" size="md">
            <form method="POST" action="{{ route('meetings.end', $meeting->MaPhienHop) }}">
                @csrf
                <div style="background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; font-size: 13px; color: #166534;">
                    Thao tác này sẽ chuyển trạng thái phiên họp sang <strong>Đã kết thúc</strong> và ghi nhận chính thức <strong>Thời gian kết thúc</strong> vào CSDL để làm căn cứ lập Nghị quyết.
                </div>
                <div class="stu-form-group" style="margin-bottom: 16px;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Thời gian kết thúc thực tế</label>
                    <input type="time" name="GioKetThuc" value="{{ old('GioKetThuc', now()->format('H:i')) }}" class="stu-form-control">
                    <small style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: block;">
                        Mặc định lấy thời điểm hiện tại. Sau khi kết thúc, thư ký có thể lập Nghị quyết cho phiên họp này.
                    </small>
                </div>
                <div class="stu-flex stu-justify-end stu-gap-3" style="border-top: 1px solid var(--color-border); padding-top: 14px;">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                    <button type="submit" class="stu-btn stu-btn-primary">Xác nhận kết thúc phiên họp</button>
                </div>
            </form>
        </x-hop-thoai>
    @endif

    {{-- Modal Lập & Ghi nhận Nghị quyết trực tiếp cho phiên họp đã kết thúc --}}
    @if($meeting->isEnded() && in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
        <x-hop-thoai id="createMeetingResolutionModal" title="Ghi Nhận Số Ngày Ban Hành Nghị Quyết" size="lg">
            <form method="POST" action="{{ route('resolutions.store') }}" enctype="multipart/form-data" id="meetingCreateResolutionForm">
                @csrf
                <input type="hidden" name="_form_modal" value="createMeetingResolutionModal">
                <input type="hidden" name="MaPhienHop" value="{{ $meeting->MaPhienHop }}">

                {{-- Thẻ thông tin phiên họp căn cứ (khóa cố định theo phiên hiện tại) --}}
                <div style="background: var(--color-bg-subtle); border: 1px solid #cbd5e1; border-left: 4px solid var(--color-primary); border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 12.5px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 3px;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="background: var(--color-primary); color: #fff; font-weight: 700; font-size: 11px; padding: 2px 7px; border-radius: 4px;">Phiên #{{ $meeting->MaPhienHop }}</span>
                            <span style="background: #dcfce7; color: #166534; font-weight: 600; font-size: 11px; padding: 2px 7px; border-radius: 4px;">Đã kết thúc</span>
                        </div>
                        <span style="color: var(--color-text-muted); font-size: 12px;">
                            📅 {{ $meeting->NgayHop ? date('d/m/Y', strtotime($meeting->NgayHop)) : '--' }}
                            @if($meeting->ThoiGianBatDau)
                                · {{ date('H:i', strtotime($meeting->ThoiGianBatDau)) }}@if($meeting->ThoiGianKetThuc) - {{ date('H:i', strtotime($meeting->ThoiGianKetThuc)) }}@endif
                            @endif
                        </span>
                    </div>
                    <div style="font-weight: 700; color: #1e293b; font-size: 13px;">{{ $meeting->TenPhienHop }}</div>
                </div>

                {{-- 1. Số hiệu Nghị quyết & Ngày ban hành --}}
                <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 14px; margin-bottom: 14px;">
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Số hiệu Nghị quyết <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input
                            type="text"
                            name="SoNghiQuyet"
                            value="{{ old('SoNghiQuyet', '') }}"
                            class="stu-form-control @error('SoNghiQuyet') is-invalid @enderror"
                            placeholder="Ví dụ: 09/NQ-HĐT-{{ date('Y') }} (Nhập thủ công)"
                            required
                            style="height: 38px; font-size: 13px;"
                        >
                        @error('SoNghiQuyet')
                            <div style="color: var(--color-danger); font-size: 11.5px; margin-top: 4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Ngày ký / ban hành <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input
                            type="date"
                            name="NgayBanHanh"
                            value="{{ old('NgayBanHanh', date('Y-m-d')) }}"
                            class="stu-form-control @error('NgayBanHanh') is-invalid @enderror"
                            required
                            style="height: 38px; font-size: 13px;"
                        >
                    </div>
                </div>

                {{-- 2. Trích yếu --}}
                <div class="stu-form-group" style="margin-bottom: 12px;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                        Trích yếu <span style="color: var(--color-danger);">*</span>
                    </label>
                    <textarea
                        name="TrichYeu"
                        rows="2"
                        class="stu-form-control @error('TrichYeu') is-invalid @enderror"
                        placeholder="Ví dụ: Về việc thông qua đề án thành lập Trung tâm Đổi mới Sáng tạo STU..."
                        required
                        style="font-size: 13px;"
                    >{{ old('TrichYeu') }}</textarea>
                    @error('TrichYeu')
                        <div style="color: var(--color-danger); font-size: 11.5px; margin-top: 4px;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- 3. Nội dung nghị quyết --}}
                <div class="stu-form-group" style="margin-bottom: 12px;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                        Nội dung nghị quyết <span style="color: var(--color-danger);">*</span>
                    </label>
                    <textarea
                        name="NoiDung"
                        rows="4"
                        class="stu-form-control @error('NoiDung') is-invalid @enderror"
                        placeholder="QUYẾT NGHỊ:&#10;Điều 1. Thông qua chủ trương...&#10;Điều 2. Giao các đơn vị liên quan tổ chức thực hiện..."
                        required
                        style="font-size: 13px;"
                    >{{ old('NoiDung') }}</textarea>
                    @error('NoiDung')
                        <div style="color: var(--color-danger); font-size: 11.5px; margin-top: 4px;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- 4. Liên kết Hồ sơ trình & Kết quả biểu quyết thuộc đúng phiên họp này --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; padding: 12px; background: var(--color-bg-subtle); border: 1px solid #e2e8f0; border-radius: 8px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: var(--color-primary); text-transform: uppercase; margin-bottom: 6px;">
                            Căn cứ Hồ sơ tờ trình xem xét ({{ $meetingDossiers->count() }})
                        </div>
                        <div style="max-height: 120px; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 8px;">
                            @forelse($meetingDossiers as $d)
                                <label style="display: flex; align-items: flex-start; gap: 6px; font-size: 12px; color: #1e293b; padding: 3px 0; cursor: pointer;">
                                    <input type="checkbox" name="dossier_ids[]" value="{{ $d->MaHoSo }}" {{ in_array($d->MaHoSo, old('dossier_ids', [])) ? 'checked' : '' }} style="margin-top: 2px;">
                                    <span><strong>{{ $d->ma_ho_so_hien_thi }}:</strong> {{ Str::limit($d->TieuDe, 55) }}</span>
                                </label>
                            @empty
                                <div style="font-size: 11.5px; color: var(--color-text-muted); font-style: italic;">Phiên họp chưa có hồ sơ trình liên kết.</div>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: var(--color-primary); text-transform: uppercase; margin-bottom: 6px;">
                            Căn cứ Kết quả biểu quyết ({{ $meeting->noiDungBieuQuyet->count() }})
                        </div>
                        <div style="max-height: 120px; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 8px;">
                            @forelse($meeting->noiDungBieuQuyet as $v)
                                <label style="display: flex; align-items: flex-start; gap: 6px; font-size: 12px; color: #1e293b; padding: 3px 0; cursor: pointer;">
                                    <input type="checkbox" name="voting_ids[]" value="{{ $v->MaNoiDung }}" {{ in_array($v->MaNoiDung, old('voting_ids', [])) ? 'checked' : '' }} style="margin-top: 2px;">
                                    <span><strong>#BQ-{{ str_pad($v->MaNoiDung, 3, '0', STR_PAD_LEFT) }}:</strong> {{ Str::limit($v->NoiDung, 55) }}</span>
                                </label>
                            @empty
                                <div style="font-size: 11.5px; color: var(--color-text-muted); font-style: italic;">Phiên họp chưa có nội dung biểu quyết.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- 5. Tệp PDF Nghị quyết đính kèm --}}
                <div class="stu-form-group" style="margin-bottom: 10px;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                        Văn bản Nghị quyết bản scan / ký số (Chỉ nhận tệp .pdf — có thể chọn nhiều tệp)
                    </label>
                    <input
                        type="file"
                        name="files[]"
                        multiple
                        accept=".pdf"
                        class="stu-form-control"
                        style="height: 38px; font-size: 12px; padding: 6px 12px;"
                    >
                    @error('files.*')
                        <div style="color: var(--color-danger); font-size: 11.5px; margin-top: 4px;">{{ $message }}</div>
                    @enderror
                </div>
            </form>

            <x-slot:footer>
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>
                    <span>Hủy bỏ</span>
                </button>
                <button type="submit" form="meetingCreateResolutionForm" class="stu-btn stu-btn-primary" style="font-weight: 600;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>Lưu dự thảo Nghị quyết</span>
                </button>
            </x-slot:footer>
        </x-hop-thoai>
    @endif

    {{-- Modal Chỉnh sửa & Dời lịch phiên họp --}}
    <x-hop-thoai id="editMeetingModal" title="Chỉnh Sửa & Dời Lịch Phiên Họp #{{ $meeting->MaPhienHop }}" size="lg">
        <form method="POST" action="{{ route('meetings.update', $meeting->MaPhienHop) }}" id="editMeetingModalForm">
            @csrf
            @method('PUT')

            <div class="stu-form-group stu-mb-4">
                <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Tên phiên họp <span style="color: var(--color-danger);">*</span></label>
                <input type="text" name="TenPhienHop" value="{{ old('TenPhienHop', $meeting->TenPhienHop) }}" class="stu-form-control" required minlength="5">
            </div>

            <div class="stu-grid {{ $meeting->isEnded() ? 'stu-grid-cols-2' : 'stu-grid-cols-3' }} stu-gap-3 stu-mb-4">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Ngày tổ chức họp <span style="color: var(--color-danger);">*</span></label>
                    <input type="date" name="NgayHop" value="{{ old('NgayHop', $meeting->NgayHop ? date('Y-m-d', strtotime($meeting->NgayHop)) : '') }}" class="stu-form-control" required>
                </div>
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Giờ bắt đầu <span style="color: var(--color-danger);">*</span></label>
                    <input type="time" name="GioBatDau" value="{{ old('GioBatDau', $meeting->ThoiGianBatDau ? date('H:i', strtotime($meeting->ThoiGianBatDau)) : '08:30') }}" class="stu-form-control" required>
                </div>
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Giờ kết thúc dự kiến</label>
                    <input type="time" name="GioKetThucDuKien" value="{{ old('GioKetThucDuKien', $meeting->plannedEndTime()?->format('H:i') ?? '') }}" class="stu-form-control">
                </div>
                @if($meeting->isEnded())
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Giờ kết thúc thực tế (Đã kết thúc)</label>
                        <input type="time" name="GioKetThuc" value="{{ old('GioKetThuc', $meeting->ThoiGianKetThuc ? date('H:i', strtotime($meeting->ThoiGianKetThuc)) : '') }}" class="stu-form-control">
                    </div>
                @endif
            </div>

            <div class="stu-grid stu-grid-cols-2 stu-gap-3 stu-mb-4">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Địa điểm tổ chức <span style="color: var(--color-danger);">*</span></label>
                    <input type="text" name="DiaDiem" value="{{ old('DiaDiem', $meeting->DiaDiem) }}" class="stu-form-control" required>
                </div>
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Hình thức tổ chức <span style="color: var(--color-danger);">*</span></label>
                    <select name="HinhThuc" class="stu-form-control" required>
                        <option value="Trực tiếp" {{ old('HinhThuc', $meeting->HinhThuc) == 'Trực tiếp' ? 'selected' : '' }}>Trực tiếp (Tại STU)</option>
                        <option value="Trực tuyến" {{ old('HinhThuc', $meeting->HinhThuc) == 'Trực tuyến' ? 'selected' : '' }}>Trực tuyến (Zoom/Teams)</option>
                        <option value="Kết hợp" {{ old('HinhThuc', $meeting->HinhThuc) == 'Kết hợp' ? 'selected' : '' }}>Kết hợp (Hybrid)</option>
                    </select>
                </div>
            </div>

            <div class="stu-form-group stu-mb-4">
                <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Trạng thái phiên họp <span style="color: var(--color-danger);">*</span></label>
                <select name="TrangThai" class="stu-form-control" required>
                    <option value="Đang chuẩn bị" {{ old('TrangThai', $meeting->TrangThai) == 'Đang chuẩn bị' ? 'selected' : '' }}>Đang chuẩn bị</option>
                    <option value="Sắp diễn ra" {{ old('TrangThai', $meeting->TrangThai) == 'Sắp diễn ra' ? 'selected' : '' }}>Sắp diễn ra</option>
                    <option value="Đang diễn ra" {{ old('TrangThai', $meeting->TrangThai) == 'Đang diễn ra' ? 'selected' : '' }}>Đang diễn ra</option>
                    <option value="Đã diễn ra" {{ old('TrangThai', $meeting->TrangThai) == 'Đã diễn ra' ? 'selected' : '' }}>Đã diễn ra</option>
                    <option value="Đã kết thúc" {{ old('TrangThai', $meeting->TrangThai) == 'Đã kết thúc' ? 'selected' : '' }}>Đã kết thúc</option>
                    <option value="Hủy" {{ old('TrangThai', $meeting->TrangThai) == 'Hủy' ? 'selected' : '' }}>Hủy phiên họp</option>
                </select>
            </div>

            <div class="stu-form-group stu-mb-5">
                <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">Ghi chú &amp; Kịch bản phiên họp</label>
                <textarea name="GhiChu" rows="3" class="stu-form-control" placeholder="Ghi chú nội dung, kịch bản hoặc lý do điều chỉnh lịch...">{{ old('GhiChu', $meeting->GhiChu) }}</textarea>
            </div>

            <div class="stu-flex stu-justify-end stu-gap-3" style="border-top: 1px solid var(--color-border); padding-top: 16px;">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary" style="padding: 10px 24px;">Lưu thay đổi</button>
            </div>
        </form>
    </x-hop-thoai>
@endif

<script>
    function handleSelectExistingGuest(selectElem) {
        const selectedOption = selectElem.options[selectElem.selectedIndex];
        const hoTenInput = document.getElementById('guest_hoten');
        const donViInput = document.getElementById('guest_donvi');
        const chucVuInput = document.getElementById('guest_chucvu');
        const emailInput = document.getElementById('guest_email');
        const phoneInput = document.getElementById('guest_phone');
        if (selectElem.value && selectedOption) {
            if (hoTenInput) hoTenInput.value = selectedOption.getAttribute('data-hoten') || '';
            if (donViInput) donViInput.value = selectedOption.getAttribute('data-donvi') || '';
            if (chucVuInput) chucVuInput.value = selectedOption.getAttribute('data-chucvu') || '';
            if (emailInput) emailInput.value = selectedOption.getAttribute('data-email') || '';
            if (phoneInput) phoneInput.value = selectedOption.getAttribute('data-phone') || '';
        } else {
            if (hoTenInput) hoTenInput.value = '';
            if (donViInput) donViInput.value = '';
            if (chucVuInput) chucVuInput.value = '';
            if (emailInput) emailInput.value = '';
            if (phoneInput) phoneInput.value = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Kiểm tra và bẫy lỗi định dạng file modal tải tài liệu họp
        const modalDocInput = document.getElementById('modalDocFileInput');
        const modalDocErr = document.getElementById('modalDocFormatError');
        const allowedDocExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

        if (modalDocInput) {
            modalDocInput.addEventListener('change', function () {
                if (modalDocErr) modalDocErr.style.display = 'none';
                if (!this.files || this.files.length === 0) return;
                const file = this.files[0];
                const fileName = file.name;
                const ext = fileName.split('.').pop().toLowerCase();

                if (!allowedDocExts.includes(ext)) {
                    if (modalDocErr) {
                        modalDocErr.textContent = `Định dạng tập tin ".${ext}" không được hỗ trợ! Vui lòng chỉ tải lên các tệp tài liệu: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).`;
                        modalDocErr.style.display = 'block';
                    }
                    this.value = '';
                    return;
                }

                if (file.size > 20 * 1024 * 1024) {
                    if (modalDocErr) {
                        modalDocErr.textContent = 'Dung lượng tập tin vượt quá 20MB. Vui lòng chọn tệp nhỏ hơn.';
                        modalDocErr.style.display = 'block';
                    }
                    this.value = '';
                    return;
                }

                const docTitleInput = document.getElementById('modalDocTitleInput');
                if (docTitleInput && !docTitleInput.value.trim()) {
                    const baseName = fileName.substring(0, fileName.lastIndexOf('.')) || fileName;
                    docTitleInput.value = baseName;
                }
            });
        }

        // Chuyển đổi 2 chế độ trong Modal Gắn / Tải lên Tài liệu phiên họp (Chọn từ Hồ sơ trình vs Tải tệp mới)
        const meetingDossierDocsMap = @json($meetingDossierDocsPayload ?? []);
        const docSourceInput = document.getElementById('meetingDocSourceInput');
        const btnFromDossier = document.getElementById('docModeBtnFromDossier');
        const btnUploadNew = document.getElementById('docModeBtnUploadNew');
        const panelFromDossier = document.getElementById('docPanelFromDossier');
        const panelUploadNew = document.getElementById('docPanelUploadNew');
        const fromDossierSelect = document.getElementById('fromDossierSelect');
        const fromDossierDocsContainer = document.getElementById('fromDossierDocsContainer');
        const uploadNewDossierSelect = document.getElementById('uploadNewDossierSelect');
        const modalDocTitleInput = document.getElementById('modalDocTitleInput');
        const modalDocTypeSelect = document.getElementById('modalDocTypeSelect');
        const modalDocSubmitBtn = document.getElementById('modalDocSubmitBtn');

        function escapeHtmlText(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function setMeetingDocMode(mode, preselectDossierId) {
            if (!docSourceInput || !panelFromDossier || !panelUploadNew) return;
            const isFromDossier = mode === 'from_dossier';
            docSourceInput.value = isFromDossier ? 'from_dossier' : 'upload_new';

            panelFromDossier.style.display = isFromDossier ? 'block' : 'none';
            panelUploadNew.style.display = isFromDossier ? 'none' : 'block';

            if (btnFromDossier && btnUploadNew) {
                btnFromDossier.style.background = isFromDossier ? 'var(--color-primary)' : 'transparent';
                btnFromDossier.style.color = isFromDossier ? '#ffffff' : 'var(--color-text-secondary)';
                btnUploadNew.style.background = !isFromDossier ? 'var(--color-primary)' : 'transparent';
                btnUploadNew.style.color = !isFromDossier ? '#ffffff' : 'var(--color-text-secondary)';
            }

            if (fromDossierSelect) {
                fromDossierSelect.disabled = !isFromDossier;
                fromDossierSelect.required = isFromDossier;
            }
            if (uploadNewDossierSelect) {
                uploadNewDossierSelect.disabled = isFromDossier;
                if (!isFromDossier && preselectDossierId) {
                    uploadNewDossierSelect.value = String(preselectDossierId);
                }
            }
            if (modalDocTitleInput) {
                modalDocTitleInput.disabled = isFromDossier;
                modalDocTitleInput.required = !isFromDossier;
            }
            if (modalDocTypeSelect) {
                modalDocTypeSelect.disabled = isFromDossier;
                modalDocTypeSelect.required = !isFromDossier;
            }
            if (modalDocInput) {
                modalDocInput.disabled = isFromDossier;
                modalDocInput.required = !isFromDossier;
            }
            if (modalDocSubmitBtn) {
                modalDocSubmitBtn.textContent = isFromDossier ? 'Gắn tài liệu vào phiên họp' : 'Tải lên tài liệu';
            }
        }

        function renderDossierDocuments(dossierId) {
            if (!fromDossierDocsContainer) return;
            const entry = meetingDossierDocsMap[String(dossierId)];
            if (!entry) {
                fromDossierDocsContainer.innerHTML = 'Vui lòng chọn một Hồ sơ trình ở trên để xem danh sách tài liệu của hồ sơ đó.';
                return;
            }
            if (!entry.docs || entry.docs.length === 0) {
                fromDossierDocsContainer.innerHTML =
                    '<div style="color: var(--color-text-secondary); line-height: 1.5;">'
                    + 'Hồ sơ <strong>' + escapeHtmlText(entry.code) + ' (Mã HS #' + entry.id + ')</strong> chưa có tập tin đính kèm nào.'
                    + '<div style="margin-top: 8px;"><button type="button" class="stu-btn stu-btn-outline stu-btn-xs" id="switchUploadForDossierBtn">Tải tệp mới và gắn cho hồ sơ này</button></div>'
                    + '</div>';
                const switchBtn = document.getElementById('switchUploadForDossierBtn');
                if (switchBtn) {
                    switchBtn.addEventListener('click', function () {
                        setMeetingDocMode('upload_new', entry.id);
                    });
                }
                return;
            }

            let html = '<div style="display: flex; flex-direction: column; gap: 8px;">';
            entry.docs.forEach(function (doc) {
                const disabledAttr = doc.attached ? 'disabled checked' : '';
                const badgeHtml = doc.attached
                    ? '<span class="stu-badge stu-badge-success" style="font-size: 10px; padding: 1px 6px;">Đã gắn vào phiên</span>'
                    : '<span class="stu-badge stu-badge-info" style="font-size: 10px; padding: 1px 6px;">' + escapeHtmlText(doc.type) + '</span>';
                html += '<label style="display: flex; align-items: flex-start; gap: 8px; padding: 8px 10px; border-radius: 7px; background: var(--color-bg-surface); border: 1px solid var(--color-border); cursor: ' + (doc.attached ? 'default' : 'pointer') + ';">'
                    + '<input type="checkbox" name="selected_doc_ids[]" value="' + doc.id + '" ' + disabledAttr + ' style="margin-top: 3px;">'
                    + '<div style="flex: 1; min-width: 0;">'
                    + '<div style="font-weight: 600; color: var(--color-text-main); word-break: break-word;">' + escapeHtmlText(doc.name) + '</div>'
                    + '<div style="display: flex; align-items: center; gap: 6px; margin-top: 3px; flex-wrap: wrap; font-size: 11px; color: var(--color-text-muted);">'
                    + badgeHtml
                    + '<span>' + escapeHtmlText(doc.ext) + ' (' + doc.size_kb + ' KB)</span>'
                    + '</div>'
                    + '</div>'
                    + '</label>';
            });
            html += '</div>';
            fromDossierDocsContainer.innerHTML = html;
        }

        if (btnFromDossier && btnUploadNew) {
            btnFromDossier.addEventListener('click', function () { setMeetingDocMode('from_dossier'); });
            btnUploadNew.addEventListener('click', function () { setMeetingDocMode('upload_new'); });
        }
        if (fromDossierSelect) {
            fromDossierSelect.addEventListener('change', function () {
                renderDossierDocuments(this.value);
            });
            if (fromDossierSelect.value) {
                renderDossierDocuments(fromDossierSelect.value);
            }
        }
        if (docSourceInput) {
            setMeetingDocMode(docSourceInput.value || 'upload_new');
        }

        // Handler cho Selection đổi mục chương trình họp trong Modal Biểu quyết
        const meetingVoteSelect = document.getElementById('meetingVoteAgendaSelect');
        const meetingVotePreview = document.getElementById('meetingVoteAgendaPreview');
        const meetingVoteOrderBadge = document.getElementById('meetingVotePreviewOrderBadge');
        const meetingVoteCodeBadge = document.getElementById('meetingVotePreviewCodeBadge');
        const meetingVotePreviewTitle = document.getElementById('meetingVotePreviewTitle');
        const meetingVotePreviewSubmitter = document.getElementById('meetingVotePreviewSubmitter');

        if (meetingVoteSelect && meetingVotePreview) {
            meetingVoteSelect.addEventListener('change', function () {
                const opt = meetingVoteSelect.options[meetingVoteSelect.selectedIndex];
                if (opt && opt.value) {
                    meetingVoteOrderBadge.textContent = 'Thứ tự #' + (opt.dataset.order || '1');
                    meetingVoteCodeBadge.textContent = opt.dataset.code || '#HS';
                    meetingVotePreviewTitle.textContent = opt.dataset.title || '';
                    meetingVotePreviewSubmitter.textContent = '👤 Trình: ' + (opt.dataset.submitter || 'Đơn vị');
                    meetingVotePreview.style.display = 'block';
                } else {
                    meetingVotePreview.style.display = 'none';
                }
            });
        }

        // Handler cho Selection đổi hồ sơ trình trong Modal Đưa vào chương trình họp
        const addAgendaSelect = document.getElementById('addAgendaDossierSelect');
        const addAgendaNoiDungInput = document.getElementById('addAgendaNoiDungInput');
        const addAgendaNoiDungRequiredMark = document.getElementById('addAgendaNoiDungRequiredMark');
        const addAgendaPreview = document.getElementById('addAgendaDossierPreview');
        const agendaPreviewCodeBadge = document.getElementById('agendaPreviewCodeBadge');
        const agendaPreviewUnitBadge = document.getElementById('agendaPreviewUnitBadge');
        const agendaPreviewTitle = document.getElementById('agendaPreviewTitle');
        const agendaPreviewSubmitter = document.getElementById('agendaPreviewSubmitter');

        if (addAgendaSelect) {
            const defaultAgendaPlaceholder = addAgendaNoiDungInput ? (addAgendaNoiDungInput.getAttribute('placeholder') || '') : '';
            const syncAddAgendaRequired = function () {
                const opt = addAgendaSelect.options[addAgendaSelect.selectedIndex];
                const hasDossier = !!(opt && opt.value);

                if (addAgendaNoiDungInput) {
                    if (hasDossier) {
                        addAgendaNoiDungInput.removeAttribute('required');
                        addAgendaNoiDungInput.setAttribute('placeholder', 'Có thể để trống để tự động lấy tiêu đề hồ sơ trình...');
                        if (addAgendaNoiDungRequiredMark) addAgendaNoiDungRequiredMark.style.display = 'none';
                    } else {
                        addAgendaNoiDungInput.setAttribute('required', 'required');
                        addAgendaNoiDungInput.setAttribute('placeholder', defaultAgendaPlaceholder);
                        if (addAgendaNoiDungRequiredMark) addAgendaNoiDungRequiredMark.style.display = '';
                    }
                }

                if (addAgendaPreview) {
                    if (hasDossier) {
                        if (agendaPreviewCodeBadge) agendaPreviewCodeBadge.textContent = opt.dataset.code || '#HS';
                        if (agendaPreviewUnitBadge) agendaPreviewUnitBadge.textContent = '🏢 ' + (opt.dataset.unit || '');
                        if (agendaPreviewTitle) agendaPreviewTitle.textContent = opt.dataset.title || '';
                        if (agendaPreviewSubmitter) agendaPreviewSubmitter.textContent = '👤 Người trình: ' + (opt.dataset.submitter || '');
                        addAgendaPreview.style.display = 'block';
                    } else {
                        addAgendaPreview.style.display = 'none';
                    }
                }
            };

            addAgendaSelect.addEventListener('change', syncAddAgendaRequired);
            syncAddAgendaRequired();
        }

        window.openVotingForAgenda = function (agendaId) {
            if (meetingVoteSelect) {
                meetingVoteSelect.value = String(agendaId);
                meetingVoteSelect.dispatchEvent(new Event('change'));
            }
            if (window.STUModal) {
                window.STUModal.open('addVotingModal');
            }
        };

        const urlParams = new URLSearchParams(window.location.search);
        const modal = urlParams.get('modal');
        const tab = urlParams.get('tab');

        if (tab === 'docs' || urlParams.get('upload_doc') === '1') {
            const docTabBtn = document.querySelector('[data-tab-target="#pane-docs"]');
            if (docTabBtn) docTabBtn.click();
        }

        if (modal && window.STUModal) {
            window.STUModal.open(modal);
        } else if (urlParams.get('edit') === '1' || urlParams.get('chinh_sua') === '1') {
            window.STUModal && window.STUModal.open('editMeetingModal');
        } else if (urlParams.get('add_member') === '1') {
            window.STUModal && window.STUModal.open('addMemberModal');
        } else if (urlParams.get('add_guest') === '1') {
            window.STUModal && window.STUModal.open('addGuestModal');
        } else if (urlParams.get('add_agenda') === '1') {
            window.STUModal && window.STUModal.open('addAgendaModal');
        } else if (urlParams.get('upload_doc') === '1') {
            window.STUModal && window.STUModal.open('uploadDocModal');
        } else if (urlParams.get('add_voting') === '1') {
            window.STUModal && window.STUModal.open('addVotingModal');
        } else if (urlParams.get('add_resolution') === '1' || ({{ $meeting->isEnded() ? 'true' : 'false' }} && {{ (old('_form_modal') === 'createMeetingResolutionModal' || $errors->hasAny(['SoNghiQuyet', 'TrichYeu'])) ? 'true' : 'false' }})) {
            window.STUModal && window.STUModal.open('createMeetingResolutionModal');
        }
    });
</script>
@endsection
