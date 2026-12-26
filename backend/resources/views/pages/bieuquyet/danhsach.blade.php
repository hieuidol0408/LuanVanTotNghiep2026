{{--
  Trang Danh sách Biểu quyết & Bỏ phiếu Hội đồng trường (GET /votes — BieuQuyetWebController@index).
  Công dụng: Lọc vấn đề biểu quyết (#BQ-), thống kê trạng thái (Chưa mở / Đang mở / Đã đóng / Thông qua),
  và Modal khởi tạo nội dung biểu quyết mới (nhập câu hỏi thủ công, chọn Chương trình họp, đính kèm nhiều tài liệu biểu quyết).
  Phân quyền: Chỉ CHAIR / SECRETARY được tạo/mở/đóng cổng; ADMIN bị chặn điều hành & bỏ phiếu.
--}}
@extends('layouts.chinh')

@section('title', 'Quản lý Biểu quyết & Bỏ phiếu - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    {{-- Breadcrumb --}}
    <x-thanh-dieu-huong :items="['Biểu quyết & Bỏ phiếu' => null]" />

    {{-- Header --}}
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6">
        <div>
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">
                Biểu quyết &amp; Bỏ phiếu Hội đồng trường
            </h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">
                Hệ thống kiểm phiếu điện tử bảo mật tuyệt đối (BR-09), hỗ trợ biểu quyết trực tiếp và ủy quyền hợp lệ (BR-04).
            </p>
        </div>
        @if(in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="createVoteModal" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; box-shadow: 0 2px 4px rgba(0, 58, 140, 0.2);">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Tạo nội dung biểu quyết</span>
            </button>
        @endif
    </div>

    {{-- Thông báo session đã hiển thị tập trung ở layout chính --}}

    {{-- Thống kê nhanh 4 thẻ KPI --}}
    <div class="stu-grid stu-grid-cols-4 stu-mb-6" style="gap: 16px;">
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-primary);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Tổng nội dung BQ</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-primary); margin-top: 4px;">{{ $stats['total'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-success);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Đang mở cổng bỏ phiếu</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-success); margin-top: 4px;">{{ $stats['opening'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-neutral);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Đã kết thúc kiểm phiếu</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-text-primary); margin-top: 4px;">{{ $stats['closed'] }}</div>
        </div>
        <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-info);">
            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Nghị quyết thông qua</div>
            <div style="font-size: 26px; font-weight: 800; color: var(--color-info); margin-top: 4px;">{{ $stats['passed'] }}</div>
        </div>
    </div>

    {{-- Bộ lọc tìm kiếm --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('votes.index') }}" class="stu-filter-bar">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            {{-- Từ khóa --}}
            <div class="stu-form-group stu-filter-field-wide">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Mã biểu quyết (#BQ-001), nội dung câu hỏi..." 
                        class="stu-form-control"
                        style="padding-left: 36px;"
                    >
                </div>
            </div>

            {{-- Phiên họp --}}
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Phiên họp</span>
                </label>
                <select name="meeting_id" class="stu-form-control">
                    <option value="">Tất cả phiên họp</option>
                    @foreach($meetings as $m)
                        <option value="{{ $m->MaPhienHop }}" title="#{{ $m->MaPhienHop }} - {{ $m->TenPhienHop }}" {{ request('meeting_id') == $m->MaPhienHop ? 'selected' : '' }}>
                            #{{ $m->MaPhienHop }} - {{ \Illuminate\Support\Str::limit($m->TenPhienHop, 42) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Trạng thái --}}
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Trạng thái</span>
                </label>
                <select name="status" class="stu-form-control">
                    <option value="">Tất cả trạng thái</option>
                    <option value="OPENING" {{ request('status') === 'OPENING' ? 'selected' : '' }}>Đang mở biểu quyết</option>
                    <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Chưa mở</option>
                    <option value="CLOSED" {{ request('status') === 'CLOSED' ? 'selected' : '' }}>Đã đóng</option>
                </select>
            </div>

            {{-- Nút bấm Lọc & Đặt lại --}}
            <div class="stu-filter-actions">
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 16px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('votes.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách nội dung biểu quyết --}}
    <x-bang-du-lieu 
        cardTitle="Danh sách Nội dung biểu quyết (Tổng: {{ $votings->total() }})"
        :headers="['Mã BQ', 'Nội dung biểu quyết', 'Chương trình & Phiên họp', 'Thời gian mở / đóng', 'Trạng thái', 'Kết quả', 'Ghi chú']" 
        :hasActions="true"
        actionTitle="Thao tác"
    >
        @forelse($votings as $v)
            @php
                $meta = json_decode($v->GhiChu ?? '{}', true) ?: [];
                $plainNote = is_array($meta) && array_key_exists('notes', $meta)
                    ? ($meta['notes'] ?: null)
                    : (! str_starts_with(trim((string) $v->GhiChu), '{') ? $v->GhiChu : null);
                $isOpening = in_array($v->TrangThai, ['OPENING', 'Đang mở biểu quyết', 'Đang mở']);
                $isMeetingClosed = (bool) ($v->chuongTrinhHop?->phienHop?->isClosedOrCancelled());
            @endphp
            <tr>
                <td style="font-weight: 700; color: var(--color-primary); white-space: nowrap;">
                    #BQ-{{ str_pad($v->MaNoiDung, 3, '0', STR_PAD_LEFT) }}
                </td>
                <td style="max-width: 320px;">
                    <a href="{{ route('votes.show', $v->MaNoiDung) }}" style="font-weight: 600; color: var(--color-text-primary); text-decoration: none; line-height: 1.5; display: block;" class="hover:text-primary">
                        {{ $v->NoiDung }}
                    </a>
                    @if($v->taiLieu && $v->taiLieu->isNotEmpty())
                        <div style="margin-top: 4px;">
                            <span class="stu-badge stu-badge-info" style="font-size: 10.5px; padding: 1px 7px;">
                                📎 {{ $v->taiLieu->count() }} tệp đính kèm
                            </span>
                        </div>
                    @endif
                    @include('pages.nghiquyet.nhannghiquyetlienket', ['resolutions' => $v->nghiQuyet])
                </td>
                <td style="max-width: 220px; font-size: 12.5px; line-height: 1.4;">
                    @if($v->chuongTrinhHop)
                        <div style="font-weight: 600; color: var(--color-primary);">
                            #CT-{{ $v->MaChuongTrinh }} (Thứ tự #{{ $v->chuongTrinhHop->ThuTu }})
                        </div>
                        <div style="font-size: 11.5px; color: var(--color-text-primary);">
                            {{ Str::limit($v->chuongTrinhHop->NoiDung ?: ($v->chuongTrinhHop->hoSoTrinh?->TieuDe ?? ''), 55) }}
                        </div>
                    @endif
                    <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 2px;">
                        {{ $v->chuongTrinhHop?->phienHop?->TenPhienHop ?? 'Phiên họp #' . ($v->chuongTrinhHop?->MaPhienHop ?? '—') }}
                        {{ $v->chuongTrinhHop?->phienHop?->NgayHop ? '(' . \Carbon\Carbon::parse($v->chuongTrinhHop->phienHop->NgayHop)->format('d/m/Y') . ')' : '' }}
                    </div>
                </td>
                <td style="white-space: nowrap; font-size: 11.5px; line-height: 1.5;">
                    <div>
                        <span style="color: var(--color-text-muted);">Mở:</span>
                        <strong>{{ $v->ThoiGianMo ? \Carbon\Carbon::parse($v->ThoiGianMo)->format('d/m/Y H:i') : 'Chưa mở' }}</strong>
                    </div>
                    <div>
                        <span style="color: var(--color-text-muted);">Đóng:</span>
                        <span>{{ $v->ThoiGianDong ? \Carbon\Carbon::parse($v->ThoiGianDong)->format('d/m/Y H:i') : '—' }}</span>
                    </div>
                </td>
                <td style="text-align: center; white-space: nowrap;">
                    @if($isOpening)
                        <span class="stu-badge stu-badge-success" style="font-weight: 700; animation: pulse 2s infinite;">
                            ● Đang mở biểu quyết
                        </span>
                    @elseif(in_array($v->TrangThai, ['CLOSED', 'Đã đóng']))
                        <span class="stu-badge stu-badge-neutral">Đã đóng</span>
                    @else
                        <span class="stu-badge stu-badge-light">Chưa mở</span>
                    @endif
                </td>
                <td style="text-align: center; white-space: nowrap;">
                    @if(in_array($v->KetQua, ['PASSED', 'Đã thông qua', 'THÔNG QUA']))
                        <span class="stu-badge stu-badge-success">Đã thông qua</span>
                    @elseif(in_array($v->KetQua, ['REJECTED', 'Không thông qua']))
                        <span class="stu-badge stu-badge-danger">Không thông qua</span>
                    @elseif(in_array($v->KetQua, ['TIE_PENDING', 'Chờ quyết định']))
                        <span class="stu-badge stu-badge-warning">Hòa phiếu · Chờ QĐ</span>
                    @else
                        <span style="font-size: 12px; color: var(--color-text-muted);">{{ $v->ketQuaBieuQuyet->count() }} phiếu đã gửi</span>
                    @endif
                </td>
                <td style="max-width: 170px; font-size: 12px; color: var(--color-text-muted);">
                    {{ $plainNote ? Str::limit($plainNote, 70) : '—' }}
                </td>
                <td class="col-actions">
                    <div class="stu-table-actions-group">
                        @if(! $isMeetingClosed && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                            @if(! $isOpening && ! in_array($v->TrangThai, ['CLOSED', 'Đã đóng']))
                                <form method="POST" action="{{ route('votes.open', $v->MaNoiDung) }}" style="display: inline; margin: 0;">
                                    @csrf
                                    <button type="submit" class="stu-btn stu-btn-success stu-btn-sm" title="Mở cổng nhận phiếu biểu quyết">
                                        <span>Mở BQ</span>
                                    </button>
                                </form>
                            @elseif($isOpening)
                                <form method="POST" action="{{ route('votes.close', $v->MaNoiDung) }}" style="display: inline; margin: 0;" onsubmit="return confirm('Bạn có chắc chắn muốn đóng và chốt kết quả biểu quyết này?');">
                                    @csrf
                                    <button type="submit" class="stu-btn stu-btn-danger stu-btn-sm" title="Đóng và chốt kết quả">
                                        <span>Đóng BQ</span>
                                    </button>
                                </form>
                            @endif
                        @endif
                        <a href="{{ route('votes.show', $v->MaNoiDung) }}" class="stu-btn {{ ($isOpening && ! $isMeetingClosed) ? 'stu-btn-primary' : 'stu-btn-outline' }} stu-btn-sm" title="{{ ($isOpening && ! $isMeetingClosed) ? 'Vào phòng bỏ phiếu trực tuyến' : 'Xem kết quả biểu quyết' }}">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ ($isOpening && ! $isMeetingClosed) ? 'Bỏ phiếu' : 'Xem kết quả' }}</span>
                        </a>
                        @if(in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                            <form method="POST" action="{{ route('votes.destroy', $v->MaNoiDung) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn nội dung biểu quyết này khỏi giao diện? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="stu-btn stu-btn-outline stu-btn-sm" style="color: var(--color-text-secondary);" title="Ẩn nội dung biểu quyết (Bảo toàn dữ liệu)">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                    <span>Ẩn</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 48px; color: var(--color-text-muted);">
                    <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="margin: 0 auto 12px; color: var(--color-border);"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div style="font-weight: 600; font-size: 15px;">Chưa có nội dung biểu quyết nào</div>
                    <div style="font-size: 13px; margin-top: 4px;">Các câu hỏi biểu quyết sẽ xuất hiện khi Thư ký khởi tạo trong phiên họp tương ứng.</div>
                </td>
            </tr>
        @endforelse
    </x-bang-du-lieu>

    {{-- Phân trang --}}
    <div class="stu-mt-6" style="width: 100%;">
        {{ $votings->links() }}
    </div>

    {{-- Modal Tạo Nội dung Biểu quyết mới (Chỉ CHAIR & SECRETARY; không cấp cho ADMIN) --}}
    @if(in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
        <x-hop-thoai id="createVoteModal" title="Khởi Tạo Nội Dung Biểu Quyết Mới" size="lg">
            <form method="POST" action="{{ route('votes.store') }}" enctype="multipart/form-data" style="width: 100%; max-width: 100%; box-sizing: border-box;">
                @csrf
                <div class="stu-form-group" style="margin-bottom: 16px; width: 100%; max-width: 100%; box-sizing: border-box;">
                    <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <span>Chương trình họp &amp; Hồ sơ liên kết <span style="color: #dc2626;">*</span></span>
                        <span style="font-size: 11px; font-weight: normal; color: var(--color-text-muted); text-transform: none;">Theo chương trình nghị sự</span>
                    </label>

                    <div style="position: relative; width: 100%; max-width: 100%; box-sizing: border-box;">
                        <select 
                            name="MaChuongTrinh" 
                            id="createVoteAgendaSelect" 
                            required 
                            class="stu-form-control"
                            style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; height: 42px; font-size: 13.5px; border-radius: 8px; border: 1.5px solid #CBD5E1; padding-right: 36px; background-color: var(--color-bg-subtle);"
                        >
                            <option value="">-- Chọn chương trình họp cần biểu quyết --</option>
                            @php
                                $groupedAgendas = ($agendaItems ?? collect([]))->groupBy('MaPhienHop');
                            @endphp
                            @foreach($groupedAgendas as $meetingId => $items)
                                @php
                                    $meetingObj = $items->first()->phienHop;
                                    $mTitle = $meetingObj?->TenPhienHop ?? ('Phiên họp #' . $meetingId);
                                    $mDate = $meetingObj?->NgayHop ? date('d/m/Y', strtotime($meetingObj->NgayHop)) : '';
                                @endphp
                                <optgroup label="🏛️ {{ Str::limit($mTitle, 55) }} {{ $mDate ? "({$mDate})" : '' }}">
                                    @foreach($items as $item)
                                        @php
                                            $agendaContent = $item->NoiDung ?: ($item->hoSoTrinh?->TieuDe ?? 'Nội dung chương trình');
                                            $dossierCode = $item->hoSoTrinh?->ma_ho_so_hien_thi ?? ('#CT-' . $item->MaChuongTrinh);
                                            $submitter = $item->hoSoTrinh?->nguoiDung?->HoTen ?? ($item->hoSoTrinh?->donVi?->TenDonVi ?? 'Thư ký HĐT');
                                        @endphp
                                        <option 
                                            value="{{ $item->MaChuongTrinh }}"
                                            {{ old('MaChuongTrinh', request('agenda_id')) == $item->MaChuongTrinh ? 'selected' : '' }}
                                            data-meeting-id="{{ $meetingId }}"
                                            data-meeting="{{ $mTitle }}"
                                            data-order="{{ $item->ThuTu }}"
                                            data-code="{{ $dossierCode }}"
                                            data-title="{{ $agendaContent }}"
                                            data-submitter="{{ $submitter }}"
                                        >
                                            #{{ $item->ThuTu }} ({{ $dossierCode }}): {{ Str::limit($agendaContent, 75) }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    {{-- Thẻ Preview chi tiết hồ sơ được chọn --}}
                    <div id="createVoteAgendaPreview" style="display: none; margin-top: 10px; padding: 12px 14px; background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; font-size: 13px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; flex-wrap: wrap; gap: 6px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span id="previewOrderBadge" style="background: #15803D; color: #ffffff; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;"></span>
                                <span id="previewCodeBadge" style="background: rgba(0, 58, 140, 0.1); color: var(--color-primary); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;"></span>
                            </div>
                        </div>
                        <div id="previewTitle" style="font-weight: 600; color: #166534; line-height: 1.4; margin-bottom: 4px;"></div>
                        <div style="display: flex; align-items: center; gap: 12px; font-size: 12px; color: #15803D;">
                            <span id="previewMeeting"></span>
                            <span style="opacity: 0.5;">•</span>
                            <span id="previewSubmitter"></span>
                        </div>
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 20px; width: 100%; max-width: 100%; box-sizing: border-box;">
                    <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                        Câu hỏi / Nội dung biểu quyết <span style="color: #dc2626;">*</span>
                    </label>
                    <textarea 
                        name="NoiDung" 
                        id="createVoteNoiDungInput"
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

                <div class="stu-form-group" style="margin-bottom: 16px; width: 100%; max-width: 100%; box-sizing: border-box;">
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

                <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; max-width: 100%; box-sizing: border-box;">
                    <label class="stu-form-label" style="font-weight: 700; color: var(--color-primary); margin-bottom: 6px; display: block;">
                        Chọn tài liệu thuộc Phiên họp của chương trình đã chọn
                    </label>
                    <div id="createVoteMeetingDocsList" style="max-height: 120px; overflow-y: auto; border: 1px solid var(--color-border); border-radius: 8px; padding: 8px 12px; background: var(--color-bg-subtle); font-size: 12px; color: var(--color-text-muted);">
                        Vui lòng chọn chương trình họp ở trên để hiển thị đúng danh sách tài liệu của phiên họp đó.
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 20px; width: 100%; max-width: 100%; box-sizing: border-box;">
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
                        Hỗ trợ tải lên nhiều tệp tài liệu tham khảo (.pdf, .docx, .xlsx, .pptx, ảnh — tối đa 20MB/tệp).
                    </small>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                    <button type="submit" class="stu-btn stu-btn-primary" style="box-shadow: 0 1px 3px rgba(0, 58, 140, 0.2);">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Khởi tạo biểu quyết</span>
                    </button>
                </div>
            </form>
        </x-hop-thoai>

        @php
            $meetingDocsMap = ($meetings ?? collect())->mapWithKeys(function ($m) {
                return [
                    $m->MaPhienHop => ($m->taiLieu ?? collect())->map(function ($d) {
                        return [
                            'id' => $d->MaTaiLieu,
                            'name' => $d->TenTaiLieu,
                            'ext' => strtoupper($d->DinhDang ?: 'PDF'),
                        ];
                    })->values(),
                ];
            });
        @endphp
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const meetingDocsMap = @json($meetingDocsMap);
                const docsListBox = document.getElementById('createVoteMeetingDocsList');
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('create') === '1' @if($errors->any()) || true @endif) {
                    if (window.STUModal) {
                        window.STUModal.open('createVoteModal');
                    }
                }

                function renderMeetingScopedDocs(meetingId) {
                    if (!docsListBox) return;
                    if (!meetingId) {
                        docsListBox.innerHTML = 'Vui lòng chọn chương trình họp ở trên để hiển thị đúng danh sách tài liệu của phiên họp đó.';
                        return;
                    }
                    const docs = meetingDocsMap[meetingId] || [];
                    if (!docs.length) {
                        docsListBox.innerHTML = 'Phiên họp #' + meetingId + ' chưa có tài liệu đính kèm sẵn. Bạn có thể tải tệp mới ở ô bên dưới.';
                        return;
                    }
                    docsListBox.innerHTML = docs.map(function (doc) {
                        const safeName = String(doc.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        return '<label style="display:flex;align-items:center;gap:8px;padding:3px 0;cursor:pointer;color:var(--color-text-main);margin:0;">'
                            + '<input type="checkbox" name="meeting_doc_ids[]" value="' + doc.id + '">'
                            + '<span><strong>#TL-' + doc.id + '</strong> — ' + safeName + ' <span style="color:var(--color-text-muted);font-size:11px;">(' + doc.ext + ')</span></span>'
                            + '</label>';
                    }).join('');
                }

                // Handler cho Selection đổi mục chương trình họp
                const selectAgenda = document.getElementById('createVoteAgendaSelect');
                const previewCard = document.getElementById('createVoteAgendaPreview');
                const orderBadge = document.getElementById('previewOrderBadge');
                const codeBadge = document.getElementById('previewCodeBadge');
                const previewTitle = document.getElementById('previewTitle');
                const previewMeeting = document.getElementById('previewMeeting');
                const previewSubmitter = document.getElementById('previewSubmitter');

                if (selectAgenda && previewCard) {
                    selectAgenda.addEventListener('change', function () {
                        const opt = selectAgenda.options[selectAgenda.selectedIndex];
                        if (opt && opt.value) {
                            orderBadge.textContent = 'Thứ tự #' + (opt.dataset.order || '1');
                            codeBadge.textContent = opt.dataset.code || '#HS';
                            previewTitle.textContent = opt.dataset.title || '';
                            previewMeeting.textContent = '🏛️ ' + (opt.dataset.meeting || '');
                            previewSubmitter.textContent = '👤 Trình: ' + (opt.dataset.submitter || 'Đơn vị');
                            previewCard.style.display = 'block';
                            renderMeetingScopedDocs(opt.dataset.meetingId || '');
                        } else {
                            previewCard.style.display = 'none';
                            renderMeetingScopedDocs('');
                        }
                    });

                    if (selectAgenda.value) {
                        selectAgenda.dispatchEvent(new Event('change'));
                    }
                }
            });
        </script>
    @endif
</div>
@endsection
