{{--
  Trang Quản lý Chương trình họp Hội đồng trường (GET /agendas — ChuongTrinhHopWebController@index).
  Công dụng: Gắn nội dung chương trình (nhập trực tiếp NoiDung + tùy chọn MaHoSo) vào Phiên họp (1 Phiên họp -> N Chương trình),
  chống trùng thứ tự (ThuTu), và có nút "Tạo biểu quyết" trực tiếp từ từng mục chương trình họp.
--}}
@extends('layouts.chinh')

@section('title', 'Chương trình họp - Hội đồng trường STU')

@section('header_title')
    <x-thanh-dieu-huong :items="[
        ['title' => 'Quản lý phiên họp', 'url' => route('meetings.index')],
        ['title' => 'Chương trình họp']
    ]" />
@endsection

@section('content')
<div class="stu-page-header">
    <div class="stu-page-title-group">
        <h1>Chương trình họp Hội Đồng Trường</h1>
        <p>Quản lý và điều hành thứ tự nghị sự, liên kết hồ sơ trình vào các phiên họp theo quy tắc <strong>BR-08</strong>.</p>
    </div>
    <div class="stu-page-actions" style="display: flex; gap: 10px;">
        @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="createAgendaModal" style="height: 38px; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Thêm mục chương trình họp</span>
            </button>
        @endif
        <a href="{{ route('meetings.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px;">
            <i class="bi bi-calendar-event"></i>
            <span>Quản lý phiên họp</span>
        </a>
        <a href="{{ route('submissions.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px;">
            <i class="bi bi-file-earmark-text"></i>
            <span>Hồ sơ trình</span>
        </a>
    </div>
</div>

{{-- KPI Cards --}}
<div class="stu-grid stu-grid-cols-4 stu-mb-6" style="gap: 16px; margin-bottom: 24px;">
    <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-primary); background: var(--color-bg-surface); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Tổng mục nghị sự</div>
        <div style="font-size: 26px; font-weight: 800; color: var(--color-primary); margin-top: 4px;">{{ $totalAgendas }}</div>
    </div>
    <div class="stu-card" style="padding: 18px; border-left: 4px solid #0EA5E9; background: var(--color-bg-surface); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Hồ sơ đã xếp lịch</div>
        <div style="font-size: 26px; font-weight: 800; color: #0EA5E9; margin-top: 4px;">{{ $totalDossiers }}</div>
    </div>
    <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-success); background: var(--color-bg-surface); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Đã thông qua</div>
        <div style="font-size: 26px; font-weight: 800; color: var(--color-success); margin-top: 4px;">{{ $approvedAgendas }}</div>
    </div>
    <div class="stu-card" style="padding: 18px; border-left: 4px solid var(--color-warning); background: var(--color-bg-surface); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="font-size: 12px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Phiên có chương trình</div>
        <div style="font-size: 26px; font-weight: 800; color: var(--color-warning); margin-top: 4px;">{{ $activeMeetingsCount }}</div>
    </div>
</div>

@if($selectedMeeting)
    {{-- Banner thông tin phiên họp đang lọc --}}
    <div class="stu-card" style="padding: 16px 20px; margin-bottom: 20px; background: linear-gradient(135deg, #EFF6FF 0%, #FFFFFF 100%); border-left: 4px solid var(--color-primary); border-radius: 10px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--color-primary); letter-spacing: 0.5px;">
                    Đang xem chương trình của phiên họp
                </div>
                <div style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin-top: 2px;">
                    {{ $selectedMeeting->TenPhienHop }}
                </div>
                <div style="font-size: 12px; color: var(--color-text-muted); margin-top: 4px;">
                    <i class="bi bi-calendar3"></i> {{ $selectedMeeting->ThoiGianBatDau ? date('d/m/Y H:i', strtotime($selectedMeeting->ThoiGianBatDau)) : 'Chưa định ngày' }}
                    &bull; <i class="bi bi-geo-alt"></i> {{ $selectedMeeting->DiaDiem }}
                    &bull; <span class="stu-badge stu-badge-info">{{ $selectedMeeting->HinhThuc }}</span>
                </div>
            </div>
            <div>
                <a href="{{ route('meetings.show', $selectedMeeting->MaPhienHop) }}" class="stu-btn stu-btn-primary" style="height: 36px; padding: 0 16px;">
                    <i class="bi bi-box-arrow-up-right"></i>
                    <span>Chi tiết phiên họp</span>
                </a>
            </div>
        </div>
    </div>
@endif

<!-- BỘ LỌC ĐA TIÊU CHÍ -->
<div class="stu-card" style="padding: 18px 24px; margin-bottom: var(--space-6); border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
    <form method="GET" action="{{ route('agendas.index') }}" style="display: grid; grid-template-columns: 2fr 2fr 1.5fr auto auto; gap: 12px; align-items: center;">
        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
        <!-- Ô tìm kiếm -->
        <div style="position: relative;">
            <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input 
                type="text" 
                name="search" 
                placeholder="Tìm mã (#CT-, #HS-..., #PH-...), tiêu đề hồ sơ, ghi chú..." 
                value="{{ request('search') }}" 
                class="stu-form-control"
                style="padding-left: 36px; height: 38px;"
            >
        </div>

        <!-- Lọc theo Phiên họp -->
        <div>
            <select name="meeting_id" class="stu-form-control" style="height: 38px;">
                <option value="ALL">-- Tất cả các phiên họp --</option>
                @foreach($meetings as $m)
                    <option value="{{ $m->MaPhienHop }}" {{ (request('meeting_id') == $m->MaPhienHop) ? 'selected' : '' }}>
                        #{{ $m->MaPhienHop }} - {{ Str::limit($m->TenPhienHop, 45) }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Lọc theo trạng thái xử lý -->
        <div>
            <select name="status" class="stu-form-control" style="height: 38px;">
                <option value="ALL">-- Tất cả trạng thái --</option>
                @foreach(\App\Models\ChuongTrinhHop::STATUSES as $st)
                    <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
        </div>

        <!-- Nút Lọc -->
        <div>
            <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600;">
                <i class="bi bi-funnel"></i>
                <span>Lọc</span>
            </button>
        </div>

        <!-- Nút Đặt lại bộ lọc -->
        <div>
            <a href="{{ route('agendas.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Đặt lại</span>
            </a>
        </div>
    </form>
</div>

<!-- BẢNG DỮ LIỆU CHƯƠNG TRÌNH HỌP -->
<x-bang-du-lieu 
    :headers="['Mã CT', 'Thứ tự', 'Phiên họp', 'Nội dung chương trình', 'Hồ sơ trình liên kết', 'Người đưa vào phiên', 'Trạng thái', 'Ghi chú']"
    :hasActions="true"
    actionTitle="Thao tác"
    :empty="$agendas->isEmpty()"
    emptyTitle="Chưa có mục chương trình họp nào"
    emptyMessage="Không tìm thấy mục chương trình nghị sự nào phù hợp với điều kiện tìm kiếm và bộ lọc."
>
    @foreach($agendas as $agenda)
        @php 
            $dossier = $agenda->hoSoTrinh;
            $meeting = $agenda->phienHop;
            $adder = $agenda->nguoiDung ?? $meeting?->nguoiDung;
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
            <td style="font-weight: 700; color: var(--color-primary); text-align: center; width: 65px;">
                <span class="stu-badge stu-badge-primary" style="font-size: 12px; padding: 4px 8px;">
                    #{{ $agenda->ThuTu }}
                </span>
            </td>
            <td style="max-width: 200px;">
                @if($meeting)
                    <a href="{{ route('meetings.show', $meeting->MaPhienHop) }}" style="font-weight: 600; color: var(--color-primary); display: block;" title="{{ $meeting->TenPhienHop }}">
                        #{{ $meeting->MaPhienHop }} - {{ Str::limit($meeting->TenPhienHop, 40) }}
                    </a>
                    <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 2px;">
                        <i class="bi bi-calendar3"></i> {{ $meeting->ThoiGianBatDau ? date('d/m/Y', strtotime($meeting->ThoiGianBatDau)) : 'Chưa định ngày' }}
                        &bull; {{ $meeting->HinhThuc }}
                    </div>
                @else
                    <span style="color: var(--color-text-muted);">Phiên họp #{{ $agenda->MaPhienHop }}</span>
                @endif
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
                    <a href="{{ route('submissions.show', $dossier->MaHoSo) }}" style="font-weight: 600; color: var(--color-primary); display: block;" title="{{ $dossier->TieuDe }}">
                        {{ $dossier->TieuDe }}
                    </a>
                    <div style="display: flex; gap: 6px; align-items: center; margin-top: 4px; flex-wrap: wrap;">
                        <span style="font-size: 11px; color: var(--color-text-muted);">{{ $dossier->ma_ho_so_hien_thi }}</span>
                        @if($dossier->donVi)
                            <span style="font-size: 11px; color: var(--color-text-muted);">&bull; {{ $dossier->donVi->TenDonVi }}</span>
                        @endif
                    </div>
                @else
                    <span style="font-size: 12px; color: var(--color-text-muted);">Không gắn hồ sơ</span>
                @endif
            </td>
            <td style="font-size: var(--font-size-xs); white-space: nowrap;">
                <div style="font-weight: 600; color: var(--color-text-main);">{{ $adder?->HoTen ?: 'Thư ký Hội đồng trường' }}</div>
                <span class="stu-badge {{ $badgeClass }}" style="font-size: 9.5px; padding: 1px 6px; margin-top: 2px; display: inline-block;">
                    {{ $roleLabel }}
                </span>
            </td>
            <td style="white-space: nowrap;">
                <x-nhan-trang-thai :status="$agenda->TrangThai" />
            </td>
            <td style="font-size: var(--font-size-xs); color: var(--color-text-muted); max-width: 160px;">
                {{ $agenda->GhiChu ?: '-' }}
            </td>
            <td class="col-actions">
                <div class="stu-actions-2x2">
                    {{-- Hàng 1 (Trên): Nút Cập nhật & Nút Xem Phiên họp --}}
                    @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                        <button type="button" class="stu-btn-2x2 btn-update" data-modal-open="editAgendaModal-{{ $agenda->MaChuongTrinh }}" title="Cập nhật thứ tự, trạng thái và ghi chú chương trình họp">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Cập nhật</span>
                        </button>
                    @endif
                    @if($meeting)
                        <a href="{{ route('meetings.show', $meeting->MaPhienHop) }}" class="stu-btn-2x2 btn-view" title="Xem chi tiết phiên họp: {{ $meeting->TenPhienHop }}">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Phiên họp</span>
                        </a>
                    @endif

                    {{-- Hàng 2 (Dưới): Tạo biểu quyết & Nút Ẩn --}}
                    @if(in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                        <a href="{{ route('votes.index', ['create' => 1, 'agenda_id' => $agenda->MaChuongTrinh]) }}" class="stu-btn-2x2 btn-primary" title="Khởi tạo nội dung biểu quyết cho chương trình họp này">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Biểu quyết</span>
                        </a>
                    @elseif($dossier)
                        <a href="{{ route('submissions.show', $dossier->MaHoSo) }}" class="stu-btn-2x2 btn-view" title="Xem hồ sơ trình: {{ $dossier->TieuDe }}">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Hồ sơ</span>
                        </a>
                    @endif
                    @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                        <form method="POST" action="{{ route('agendas.destroy', $agenda->MaChuongTrinh) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn mục chương trình họp này khỏi giao diện? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="stu-btn-2x2 btn-delete" title="Ẩn mục chương trình họp (Bảo toàn dữ liệu)">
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

<div class="stu-mt-6" style="width: 100%;">
        {{ $agendas->links() }}
    </div>

@if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
    {{-- Modal Thêm Mục Chương trình Họp Mới (Đầy đủ các thuộc tính bảng chuong_trinh_hop) --}}
    <x-hop-thoai id="createAgendaModal" title="Thêm Nội Dung Chương Trình Họp (BR-08)" size="md">
        <form method="POST" action="{{ route('agendas.store') }}">
            @csrf
            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                    Phiên họp Hội đồng trường (Mã phiên họp) <span style="color: #dc2626;">*</span>
                </label>
                <select name="MaPhienHop" required class="stu-form-control" style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; height: 38px; font-size: 13px; border-radius: 8px; border: 1.5px solid #CBD5E1; padding-right: 32px; background-color: var(--color-bg-subtle);">
                    <option value="">-- Chọn phiên họp chưa kết thúc --</option>
                    @php
                        $groupedMeetings = collect($openMeetings ?? [])->groupBy(function($m) {
                            $date = $m->NgayHop ?: $m->ThoiGianBatDau;
                            return $date ? date('Y', strtotime($date)) : 'Khác';
                        });
                    @endphp
                    @foreach($groupedMeetings as $yearGroup => $mList)
                        <optgroup label="📅 Các phiên họp năm {{ $yearGroup }} ({{ $mList->count() }} phiên)">
                            @foreach($mList as $m)
                                @php
                                    $meetingDate = $m->NgayHop ?: $m->ThoiGianBatDau;
                                    $dateFormatted = $meetingDate ? \Carbon\Carbon::parse($meetingDate)->format('d/m/Y') : 'Chưa xếp ngày';
                                @endphp
                                <option value="{{ $m->MaPhienHop }}" {{ ($selectedMeeting && $selectedMeeting->MaPhienHop == $m->MaPhienHop) ? 'selected' : '' }}>
                                    #{{ $m->MaPhienHop }} - {{ Str::limit($m->TenPhienHop, 48) }} ({{ $dateFormatted }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                    Nội dung chương trình họp <span class="js-agenda-required-mark" style="color: #dc2626;">*</span>
                </label>
                <textarea name="NoiDung" required minlength="3" rows="2" class="stu-form-control js-agenda-content-input" placeholder="Nhập trực tiếp nội dung vấn đề cần xem xét/thảo luận tại phiên họp...">{{ old('NoiDung') }}</textarea>
            </div>

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                    Hồ sơ trình liên kết (Mã hồ sơ — Tùy chọn)
                </label>
                <select name="MaHoSo" class="stu-form-control js-agenda-dossier-select">
                    <option value="">-- Không gắn hồ sơ trình (chỉ thảo luận theo nội dung) --</option>
                    @foreach($availableDossiers ?? [] as $d)
                        <option value="{{ $d->MaHoSo }}"
                            title="[{{ $d->ma_ho_so_hien_thi }}] {{ $d->TieuDe }} ({{ $d->donVi?->TenDonVi }})"
                            {{ old('MaHoSo') == $d->MaHoSo ? 'selected' : '' }}>
                            [{{ $d->ma_ho_so_hien_thi }}] {{ \Illuminate\Support\Str::limit($d->TieuDe, 38) }}{{ $d->donVi ? ' (' . \Illuminate\Support\Str::limit($d->donVi->TenDonVi, 18) . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Thứ tự xem xét (Tự động nếu để trống)
                    </label>
                    <input type="number" name="ThuTu" min="1" value="{{ old('ThuTu') }}" class="stu-form-control" placeholder="Ví dụ: 1, 2, 3...">
                    <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 3px;">
                        * Ràng buộc: Không trùng thứ tự trong cùng phiên họp
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Trạng thái xử lý
                    </label>
                    <select name="TrangThai" class="stu-form-control">
                        @foreach(\App\Models\ChuongTrinhHop::STATUSES as $st)
                            <option value="{{ $st }}" {{ $st === 'Chưa xem xét' ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="stu-form-group" style="margin-bottom: 20px;">
                <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                    Ghi chú kịch bản / Thời lượng dự kiến
                </label>
                <textarea name="GhiChu" rows="2" class="stu-form-control" placeholder="Ví dụ: Báo cáo 15 phút, thảo luận 20 phút...">{{ old('GhiChu') }}</textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu chương trình họp</button>
            </div>
        </form>
    </x-hop-thoai>

    {{-- Danh sách Modal Cập nhật từng Mục Chương trình Họp --}}
    @foreach($agendas as $agenda)
        <x-hop-thoai id="editAgendaModal-{{ $agenda->MaChuongTrinh }}" title="Cập Nhật Chương Trình Họp #{{ $agenda->MaChuongTrinh }}" size="md">
            <form method="POST" action="{{ route('agendas.update', $agenda->MaChuongTrinh) }}">
                @csrf
                @method('PUT')

                <div style="background: var(--color-bg-subtle); padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;">
                    <div style="color: var(--color-text-muted); margin-bottom: 4px;">
                        <strong>Mã chương trình:</strong> #{{ $agenda->MaChuongTrinh }}
                        &bull; <strong>Phiên họp:</strong> #{{ $agenda->MaPhienHop }} - {{ $agenda->phienHop?->TenPhienHop ?? '' }}
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Nội dung chương trình họp <span class="js-agenda-required-mark" style="color: #dc2626;">*</span>
                    </label>
                    <textarea name="NoiDung" required minlength="3" rows="2" class="stu-form-control js-agenda-content-input">{{ $agenda->NoiDung ?: $agenda->hoSoTrinh?->TieuDe }}</textarea>
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Hồ sơ trình liên kết (Mã hồ sơ — Tùy chọn)
                    </label>
                    <select name="MaHoSo" class="stu-form-control js-agenda-dossier-select">
                        <option value="">-- Không gắn hồ sơ trình --</option>
                        @foreach($availableDossiers ?? [] as $d)
                            <option value="{{ $d->MaHoSo }}"
                                title="[{{ $d->ma_ho_so_hien_thi }}] {{ $d->TieuDe }}"
                                {{ (int) $agenda->MaHoSo === (int) $d->MaHoSo ? 'selected' : '' }}>
                                [{{ $d->ma_ho_so_hien_thi }}] {{ \Illuminate\Support\Str::limit($d->TieuDe, 46) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Thứ tự xem xét <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="number" name="ThuTu" min="1" required value="{{ $agenda->ThuTu }}" class="stu-form-control">
                        <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 3px;">
                            * Ràng buộc: Không được trùng thứ tự với các mục khác trong phiên họp này
                        </div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0;">
                        <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                            Trạng thái xử lý <span style="color: #dc2626;">*</span>
                        </label>
                        <select name="TrangThai" required class="stu-form-control">
                            @foreach(\App\Models\ChuongTrinhHop::STATUSES as $st)
                                <option value="{{ $st }}" {{ $agenda->TrangThai === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 20px;">
                    <label class="stu-form-label" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        Ghi chú điều hành / Kết luận thảo luận
                    </label>
                    <textarea name="GhiChu" rows="3" class="stu-form-control" placeholder="Cập nhật ghi chú điều hành, thời lượng hoặc tóm tắt ý kiến thảo luận...">{{ $agenda->GhiChu }}</textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Đóng</button>
                    <button type="submit" class="stu-btn stu-btn-primary">Lưu cập nhật</button>
                </div>
            </form>
        </x-hop-thoai>
    @endforeach
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-agenda-dossier-select').forEach(function (selectEl) {
            const formEl = selectEl.closest('form');
            const contentInput = formEl ? formEl.querySelector('.js-agenda-content-input') : null;
            const requiredMark = formEl ? formEl.querySelector('.js-agenda-required-mark') : null;
            if (!contentInput) return;

            const defaultPlaceholder = contentInput.getAttribute('placeholder') || '';
            const syncRequiredState = function () {
                const hasDossier = selectEl.value !== '';
                if (hasDossier) {
                    contentInput.removeAttribute('required');
                    contentInput.setAttribute('placeholder', 'Có thể để trống để tự động lấy tiêu đề của hồ sơ trình được chọn...');
                    if (requiredMark) requiredMark.style.display = 'none';
                } else {
                    contentInput.setAttribute('required', 'required');
                    contentInput.setAttribute('placeholder', defaultPlaceholder);
                    if (requiredMark) requiredMark.style.display = '';
                }
            };

            selectEl.addEventListener('change', syncRequiredState);
            syncRequiredState();
        });

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('create') === '1' || urlParams.get('add') === '1' @if($errors->any()) || true @endif) {
            if (window.STUModal) {
                window.STUModal.open('createAgendaModal');
            }
        } else if (urlParams.get('edit_agenda')) {
            if (window.STUModal) {
                window.STUModal.open('editAgendaModal-' + urlParams.get('edit_agenda'));
            }
        } else if (urlParams.get('edit') === '1') {
            @if(isset($agendas) && $agendas->count() > 0)
                if (window.STUModal) {
                    window.STUModal.open('editAgendaModal-{{ $agendas->first()->MaChuongTrinh }}');
                }
            @endif
        }
    });
</script>

@endsection
