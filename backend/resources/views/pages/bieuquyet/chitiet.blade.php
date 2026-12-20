{{--
  Trang Chi tiết Nội dung Biểu quyết & Phòng bỏ phiếu kín (`/votes/{id}` — BieuQuyetWebController@show).
  Công dụng: Hiển thị kết quả kiểm phiếu real-time theo `$voteStats` (từ `calculateStats()`), buồng bỏ phiếu trực tiếp/ủy quyền
  (kiểm tra `$canVoteDirect`, `$hasVotedDirect`), khung quyết định hòa phiếu (`$canDecideTie`), và danh sách đại biểu đủ điều kiện (BR-07).
--}}
@extends('layouts.chinh')

@section('title', 'Nội dung biểu quyết: #BQ-' . str_pad($vote->MaNoiDung, 3, '0', STR_PAD_LEFT))

@section('content')
<style>
    .vote-detail-grid {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 16px;
        align-items: flex-start;
    }
    .vote-option-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 1.5px solid var(--color-border);
        border-radius: var(--radius-md);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        background: var(--color-bg-surface);
    }
    .vote-option-card:hover {
        border-color: var(--color-primary);
        background: var(--color-bg-subtle);
    }
    .vote-option-card:has(input:checked) {
        border-color: var(--color-primary);
        background: #f0f9ff;
    }
    .vote-member-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
        gap: 8px;
        max-height: 175px;
        overflow-y: auto;
    }
    @media (max-width: 1024px) {
        .vote-detail-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="stu-page-container">
    {{-- Breadcrumb --}}
    <x-thanh-dieu-huong :items="['Biểu quyết & Bỏ phiếu' => route('votes.index'), '#BQ-' . str_pad($vote->MaNoiDung, 3, '0', STR_PAD_LEFT) => null]" />

    @php
        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        $isOpening = in_array($vote->TrangThai, ['OPENING', 'Đang mở biểu quyết', 'Đang mở']) || in_array($rawStatus, ['OPENING', 'ĐANG MỞ', 'ĐANG MỞ BIỂU QUYẾT']);
        $isClosed = in_array($vote->TrangThai, ['CLOSED', 'Đã đóng']) || in_array($rawStatus, ['CLOSED', 'ĐÃ ĐÓNG']);
        $isMeetingClosed = (bool) ($meeting && $meeting->isClosedOrCancelled());
    @endphp

    {{-- Header gọn gàng + Dải thông tin phiên họp --}}
    <div class="stu-page-header" style="margin-bottom: 14px;">
        <div class="stu-flex stu-items-start stu-justify-between" style="gap: 12px; flex-wrap: wrap; margin-bottom: 10px;">
            <div style="flex: 1 1 420px; min-width: 0;">
                <div class="stu-flex stu-items-center stu-gap-2" style="flex-wrap: wrap; margin-bottom: 6px;">
                    <span style="font-weight: 800; color: var(--color-primary); font-size: 12px; background: rgba(0, 43, 91, 0.08); padding: 3px 9px; border-radius: var(--radius-sm); letter-spacing: 0.4px;">
                        #BQ-{{ str_pad($vote->MaNoiDung, 3, '0', STR_PAD_LEFT) }}
                    </span>
                    @if($votingType === 'SECRET')
                        <span class="stu-badge stu-badge-light" style="color: #0369a1; border-color: #bae6fd; background: #f0f9ff; font-weight: 600; font-size: 11.5px;">
                            🔒 Bỏ phiếu kín (BR-09)
                        </span>
                    @else
                        <span class="stu-badge stu-badge-light" style="font-weight: 600; font-size: 11.5px;">Biểu quyết công khai</span>
                    @endif

                    @if($isOpening)
                        <span class="stu-badge stu-badge-success" style="font-weight: 700; font-size: 11.5px;">● Đang mở nhận phiếu</span>
                    @elseif($isClosed)
                        <span class="stu-badge stu-badge-neutral" style="font-weight: 600; font-size: 11.5px;">Đã đóng kiểm phiếu</span>
                    @else
                        <span class="stu-badge stu-badge-light" style="font-weight: 600; font-size: 11.5px;">Chưa mở cổng</span>
                    @endif

                    @if($isClosed)
                        @if($voteStats['needs_tie_decision'] ?? false)
                            <span class="stu-badge stu-badge-warning" style="font-weight: 700; font-size: 11.5px;">⚖ Hòa phiếu · Chờ quyết định</span>
                        @elseif($voteStats['is_passed'])
                            <span class="stu-badge stu-badge-success" style="font-weight: 700; font-size: 11.5px; background: #ecfdf5; border-color: #a7f3d0; color: #047857;">✓ Đã thông qua</span>
                        @else
                            <span class="stu-badge stu-badge-danger" style="font-weight: 700; font-size: 11.5px;">✗ Không thông qua</span>
                        @endif
                    @endif
                </div>

                <h1 class="stu-page-title" style="font-size: 19px; font-weight: 800; color: var(--color-primary); margin: 0; line-height: 1.35;">
                    {{ $vote->NoiDung }}
                </h1>
            </div>

            {{-- Các nút điều hành biểu quyết (Chỉ dành cho Chủ tịch & Thư ký HĐT; tuyệt đối không cấp cho ADMIN) --}}
            <div class="stu-flex stu-items-center stu-gap-2" style="flex-wrap: wrap; flex-shrink: 0;">
                @if(! $isMeetingClosed && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                    @if(! $isOpening && ! $isClosed)
                        <form method="POST" action="{{ route('votes.open', $vote->MaNoiDung) }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="stu-btn stu-btn-success" style="height: 34px; padding: 0 12px; font-size: 13px;">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Mở cổng biểu quyết</span>
                            </button>
                        </form>
                    @elseif($isOpening)
                        <form method="POST" action="{{ route('votes.close', $vote->MaNoiDung) }}" style="margin: 0;" onsubmit="return confirm('Bạn có chắc chắn muốn đóng biểu quyết và chốt kết quả kiểm phiếu?');">
                            @csrf
                            <button type="submit" class="stu-btn stu-btn-danger" style="height: 34px; padding: 0 12px; font-size: 13px;">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
                                <span>Đóng & Chốt kiểm phiếu</span>
                            </button>
                        </form>
                    @endif
                @endif

                @if(! $isMeetingClosed && ! $isClosed && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY', 'MEMBER']))
                    <button type="button" class="stu-btn stu-btn-outline" style="height: 34px; padding: 0 12px; font-size: 13px;" data-modal-open="delegationModal">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span>Ủy quyền (BR-04)</span>
                    </button>
                @endif

                <a href="{{ route('votes.index') }}" class="stu-btn stu-btn-ghost" style="height: 34px; padding: 0 12px; font-size: 13px;">
                    Quay lại
                </a>
            </div>
        </div>

        {{-- Dải thông tin ngữ cảnh gọn 1 dòng --}}
        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px 18px; padding: 8px 12px; background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: var(--radius-md); font-size: 12.5px; color: var(--color-text-secondary);">
            <span>
                <strong style="color: var(--color-text-muted);">Phiên họp:</strong>
                @if($meeting)
                    <a href="{{ route('meetings.show', $meeting->MaPhienHop) }}" style="color: var(--color-primary); font-weight: 600; text-decoration: none;">
                        #{{ $meeting->MaPhienHop }} - {{ $meeting->TenPhienHop }}
                    </a>
                @else
                    Phiên họp #{{ $vote->chuongTrinhHop?->MaPhienHop ?? '—' }}
                @endif
            </span>
            @if($vote->chuongTrinhHop)
                <span><strong style="color: var(--color-text-muted);">Chương trình:</strong> #{{ $vote->chuongTrinhHop->ThuTu }} — {{ Str::limit($vote->chuongTrinhHop->NoiDung ?: ($vote->chuongTrinhHop->hoSoTrinh?->TieuDe ?? ''), 55) }}</span>
            @endif
            <span><strong style="color: var(--color-text-muted);">Ngưỡng:</strong> ≥ {{ $passThreshold }}% đại biểu có mặt</span>
            <span><strong style="color: var(--color-text-muted);">Nhiệm kỳ:</strong> Khóa IV (2020 - 2025)</span>
            @if(! empty($voteStats['created_by_name']))
                <span><strong style="color: var(--color-text-muted);">Tạo BQ:</strong> {{ $voteStats['created_by_name'] }}</span>
            @endif
            @if(! empty($voteStats['opened_by_name']))
                <span><strong style="color: var(--color-text-muted);">Mở cổng:</strong> {{ $voteStats['opened_by_name'] }}</span>
            @endif
        </div>
    </div>

    {{-- Thống kê nhanh 4 thẻ KPI gọn --}}
    <div class="stu-grid stu-grid-cols-4" style="gap: 12px; margin-bottom: 16px;">
        <!-- KPI 1: Đại biểu có mặt -->
        <div class="stu-card" style="padding: 12px 14px; border-left: 4px solid var(--color-primary); background: var(--color-bg-surface);">
            <div style="font-size: 10.5px; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Đại biểu có mặt</div>
            <div style="font-size: 21px; font-weight: 800; color: var(--color-primary); margin-top: 2px; display: flex; align-items: baseline; gap: 5px;">
                {{ $quorum['present_count'] ?? $voteStats['present_count'] }} / {{ $quorum['total_count'] ?? 0 }}
                <span style="font-size: 12px; font-weight: 600; color: var(--color-text-muted);">thành viên</span>
            </div>
            @if(! empty($quorum['is_valid']))
                <div style="font-size: 11.5px; color: #16a34a; font-weight: 600; margin-top: 2px;">✓ Đạt túc số ({{ $quorum['percent'] }}%, yêu cầu ≥ 2/3)</div>
            @else
                <div style="font-size: 11.5px; color: #dc2626; font-weight: 600; margin-top: 2px;">⚠ Chưa đủ túc số ({{ $quorum['percent'] ?? 0 }}%, cần ≥ {{ $quorum['required_count'] ?? 0 }}/{{ $quorum['total_count'] ?? 0 }})</div>
            @endif
        </div>

        <!-- KPI 2: Phiếu đã thu -->
        <div class="stu-card" style="padding: 12px 14px; border-left: 4px solid #0284c7; background: var(--color-bg-surface);">
            <div style="font-size: 10.5px; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Tổng phiếu đã thu</div>
            <div style="font-size: 21px; font-weight: 800; color: #0284c7; margin-top: 2px; display: flex; align-items: baseline; gap: 5px;">
                {{ $voteStats['total'] }} / {{ $voteStats['present_count'] }}
                <span style="font-size: 12px; font-weight: 600; color: var(--color-text-muted);">phiếu</span>
            </div>
            <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 2px;">
                Tỷ lệ tham gia: <strong>{{ round(($voteStats['total'] / max($voteStats['present_count'], 1)) * 100, 1) }}%</strong>
            </div>
        </div>

        <!-- KPI 3: Tỷ lệ Tán thành -->
        <div class="stu-card" style="padding: 12px 14px; border-left: 4px solid var(--color-success); background: var(--color-bg-surface);">
            <div style="font-size: 10.5px; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Tỷ lệ Tán thành</div>
            <div style="font-size: 21px; font-weight: 800; color: var(--color-success); margin-top: 2px; display: flex; align-items: baseline; gap: 5px;">
                {{ $voteStats['agree_percent'] }}%
                <span style="font-size: 12px; font-weight: 600; color: var(--color-text-muted);">({{ $voteStats['agree'] }} phiếu)</span>
            </div>
            @if($isClosed && ($voteStats['needs_tie_decision'] ?? false))
                <div style="font-size: 11.5px; color: #d97706; font-weight: 600; margin-top: 2px;">
                    ⚖ Hòa phiếu ({{ $voteStats['agree'] }} - {{ $voteStats['disagree'] }}) · Chờ chốt
                </div>
            @elseif($voteStats['is_passed'])
                <div style="font-size: 11.5px; color: #16a34a; font-weight: 600; margin-top: 2px;">
                    {{ $isClosed ? '✓ Đạt ngưỡng (≥' . $passThreshold . '%)' : '✓ Tạm đạt ngưỡng (≥' . $passThreshold . '%)' }}
                </div>
            @elseif($isClosed)
                <div style="font-size: 11.5px; color: #dc2626; font-weight: 600; margin-top: 2px;">✗ Không đạt ngưỡng quy chế</div>
            @else
                <div style="font-size: 11.5px; color: var(--color-text-muted); font-weight: 600; margin-top: 2px;">⏳ Chờ bỏ phiếu (cần ≥ {{ $passThreshold }}%)</div>
            @endif
        </div>

        <!-- KPI 4: Kết luận biểu quyết -->
        @php
            $needsTieDecision = $isClosed && ($voteStats['needs_tie_decision'] ?? false);
            $kpi4Border = $needsTieDecision ? '#f59e0b' : ($isClosed ? ($voteStats['is_passed'] ? 'var(--color-success)' : 'var(--color-danger)') : ($isOpening ? '#0284c7' : '#94a3b8'));
            $kpi4Color = $needsTieDecision ? '#d97706' : ($isClosed ? ($voteStats['is_passed'] ? 'var(--color-success)' : 'var(--color-danger)') : ($isOpening ? '#0284c7' : '#64748b'));
            $kpi4Title = $needsTieDecision ? 'CHỜ QUYẾT ĐỊNH' : ($isClosed ? ($voteStats['is_passed'] ? 'ĐÃ THÔNG QUA' : 'KHÔNG THÔNG QUA') : ($isOpening ? 'ĐANG BỎ PHIẾU' : 'CHƯA MỞ PHIẾU'));
            $kpi4Sub = $needsTieDecision
                ? "Hòa phiếu ({$voteStats['agree']} - {$voteStats['disagree']}) · Chờ chốt"
                : ($isClosed
                    ? (($voteStats['is_tied'] ?? false) ? 'Đã chốt theo quyết định' : 'Biên bản đã niêm phong')
                    : ($isOpening ? 'Chờ đóng & chốt kiểm phiếu' : 'Chờ phát lệnh mở biểu quyết'));
        @endphp
        <div class="stu-card" style="padding: 12px 14px; border-left: 4px solid {{ $kpi4Border }}; background: var(--color-bg-surface);">
            <div style="font-size: 10.5px; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px;">Kết luận biểu quyết</div>
            <div style="font-size: 17px; font-weight: 800; color: {{ $kpi4Color }}; margin-top: 4px; letter-spacing: -0.2px;">
                {{ $kpi4Title }}
            </div>
            <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 4px;">
                {{ $kpi4Sub }}
            </div>
        </div>
    </div>

    {{-- Bố cục 2 Cột Chính gọn gàng --}}
    <div class="vote-detail-grid">
        {{-- ==================== CỘT TRÁI: KẾT QUẢ KIỂM PHIẾU, THÀNH VIÊN & NGHỊ QUYẾT ==================== --}}
        <div style="display: flex; flex-direction: column; gap: 14px;">
            {{-- Thẻ Kết quả Kiểm phiếu Tổng hợp --}}
            <div class="stu-card" style="padding: 16px 18px; border-top: 3px solid var(--color-primary); background: var(--color-bg-surface);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border);">
                    <h3 style="font-size: 15px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Kết quả Kiểm phiếu Tổng hợp</span>
                    </h3>
                    <span style="font-size: 12px; font-weight: 700; color: var(--color-primary); background: #e6f4ff; padding: 4px 10px; border-radius: var(--radius-full);">
                        Đã thu: <strong>{{ $voteStats['total'] }} / {{ $voteStats['present_count'] }}</strong> phiếu
                    </span>
                </div>

                {{-- 1. Tiến độ Tán thành --}}
                <div style="margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;">
                        <span style="font-size: 13.5px; font-weight: 700; color: #166534;">✓ Tán thành (Đồng ý thông qua)</span>
                        <span style="font-size: 14px; font-weight: 800; color: #16a34a;">
                            {{ $voteStats['agree'] }} phiếu <span style="font-size: 12.5px; font-weight: 600; color: #15803d;">({{ $voteStats['agree_percent'] }}%)</span>
                        </span>
                    </div>
                    <div style="height: 10px; background: var(--color-bg-subtle); border-radius: 999px; overflow: hidden;">
                        <div style="height: 100%; width: {{ min($voteStats['agree_percent'], 100) }}%; background: linear-gradient(90deg, #22c55e, #16a34a); border-radius: 999px; transition: width 0.4s ease;"></div>
                    </div>
                </div>

                {{-- 2. Tiến độ Không tán thành --}}
                <div style="margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;">
                        <span style="font-size: 13.5px; font-weight: 700; color: #991b1b;">✗ Không tán thành (Bác bỏ)</span>
                        <span style="font-size: 13.5px; font-weight: 800; color: #dc2626;">
                            {{ $voteStats['disagree'] }} phiếu <span style="font-size: 12px; font-weight: 600; color: #b91c1c;">({{ $voteStats['disagree_percent'] }}%)</span>
                        </span>
                    </div>
                    <div style="height: 8px; background: var(--color-bg-subtle); border-radius: 999px; overflow: hidden;">
                        <div style="height: 100%; width: {{ min($voteStats['disagree_percent'], 100) }}%; background: #ef4444; border-radius: 999px; transition: width 0.4s ease;"></div>
                    </div>
                </div>

                {{-- 3. Tiến độ Không có ý kiến --}}
                <div style="margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;">
                        <span style="font-size: 13.5px; font-weight: 600; color: var(--color-text-body);">— Không có ý kiến (Phiếu trắng)</span>
                        <span style="font-size: 13.5px; font-weight: 700; color: var(--color-text-muted);">
                            {{ $voteStats['abstain'] }} phiếu <span style="font-size: 12px; font-weight: 500; color: #94a3b8;">({{ $voteStats['abstain_percent'] }}%)</span>
                        </span>
                    </div>
                    <div style="height: 8px; background: var(--color-bg-subtle); border-radius: 999px; overflow: hidden;">
                        <div style="height: 100%; width: {{ min($voteStats['abstain_percent'], 100) }}%; background: #cbd5e1; border-radius: 999px; transition: width 0.4s ease;"></div>
                    </div>
                </div>

                {{-- Khung Kết luận kiểm phiếu (Gọn gàng) --}}
                @if($isClosed && ($voteStats['needs_tie_decision'] ?? false))
                    <div style="padding: 12px 14px; border-radius: var(--radius-md); background: #fffbeb; border: 1.5px solid #fcd34d;">
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #b45309;">
                            ⚖ HÒA PHIẾU ({{ $voteStats['agree'] }} - {{ $voteStats['disagree'] }}) — CHỜ QUYẾT ĐỊNH NGƯỜI MỞ CỔNG
                        </div>
                        <div style="font-size: 12.5px; color: #92400e; margin-top: 4px; line-height: 1.45;">
                            Tổng thu <strong>{{ $voteStats['total'] }}/{{ $voteStats['present_count'] }}</strong> phiếu. Kết quả cuối cùng do <strong>{{ $voteStats['opened_by_name'] ?? 'người mở cổng biểu quyết' }}</strong> quyết định.
                        </div>

                        @if($canDecideTie)
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap;">
                                <form method="POST" action="{{ route('votes.decide-tie', $vote->MaNoiDung) }}" style="margin: 0;" onsubmit="return confirm('Xác nhận quyết định kết quả cuối cùng là ĐÃ THÔNG QUA?');">
                                    @csrf
                                    <input type="hidden" name="decision" value="PASSED">
                                    <button type="submit" class="stu-btn stu-btn-success stu-btn-sm" style="font-weight: 700;">
                                        ✓ Quyết định: ĐÃ THÔNG QUA
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('votes.decide-tie', $vote->MaNoiDung) }}" style="margin: 0;" onsubmit="return confirm('Xác nhận quyết định kết quả cuối cùng là KHÔNG THÔNG QUA?');">
                                    @csrf
                                    <input type="hidden" name="decision" value="REJECTED">
                                    <button type="submit" class="stu-btn stu-btn-danger stu-btn-sm" style="font-weight: 700;">
                                        ✗ Quyết định: KHÔNG THÔNG QUA
                                    </button>
                                </form>
                            </div>
                        @else
                            <div style="margin-top: 8px; padding: 8px 10px; background: rgba(255,255,255,0.75); border: 1px dashed #f59e0b; border-radius: 6px; font-size: 12px; color: #92400e; font-weight: 600;">
                                @if(strtoupper((string) $role) === 'ADMIN')
                                    🔒 Tài khoản <strong>Quản trị hệ thống (ADMIN)</strong> không có quyền quyết định thông qua hay không thông qua. Quyền này thuộc về <strong>{{ $voteStats['opened_by_name'] ?? ($voteStats['created_by_name'] ?? 'Chủ tịch / Thư ký HĐT đã tạo/mở cổng biểu quyết') }}</strong>.
                                @else
                                    ⏳ Đang chờ <strong>{{ $voteStats['opened_by_name'] ?? ($voteStats['created_by_name'] ?? 'người tạo/mở cổng biểu quyết') }}</strong> xác nhận quyết định cuối cùng.
                                @endif
                            </div>
                        @endif
                    </div>
                @elseif($isClosed)
                    <div style="padding: 12px 14px; border-radius: var(--radius-md); background: {{ $voteStats['is_passed'] ? '#f0fdf4' : '#fef2f2' }}; border: 1px solid {{ $voteStats['is_passed'] ? '#86efac' : '#fca5a5' }};">
                        <div style="font-size: 13px; font-weight: 800; color: {{ $voteStats['is_passed'] ? '#14532d' : '#7f1d1d' }};">
                            {{ $voteStats['is_passed'] ? '✓ ĐỦ ĐIỀU KIỆN BAN HÀNH NGHỊ QUYẾT HĐT' : '✗ KHÔNG ĐỦ ĐIỀU KIỆN THÔNG QUA NGHỊ QUYẾT' }}
                        </div>
                        <div style="font-size: 12px; color: {{ $voteStats['is_passed'] ? '#166534' : '#991b1b' }}; margin-top: 3px; line-height: 1.45;">
                            @if(($voteStats['is_tied'] ?? false) && ! empty($voteStats['tie_decision']))
                                Kết quả hòa ({{ $voteStats['agree'] }} - {{ $voteStats['disagree'] }}): <strong>{{ $voteStats['decided_by_name'] ?? $voteStats['opened_by_name'] ?? 'Người điều hành' }}</strong> đã chốt{{ ! empty($voteStats['decided_at']) ? ' lúc ' . $voteStats['decided_at'] : '' }}: <strong>{{ $voteStats['is_passed'] ? 'ĐÃ THÔNG QUA' : 'KHÔNG THÔNG QUA' }}</strong>.
                            @else
                                Tỷ lệ tán thành <strong>{{ $voteStats['agree_percent'] }}%</strong> trên <strong>{{ $voteStats['present_count'] }}</strong> đại biểu có mặt (ngưỡng tối thiểu {{ $passThreshold }}%).
                            @endif
                        </div>
                    </div>
                @elseif($isMeetingClosed)
                    <div style="padding: 10px 12px; border-radius: var(--radius-md); background: #fef2f2; border: 1px solid #fecaca; font-size: 12.5px; color: #991b1b;">
                        <strong>🔒 Phiên họp đã kết thúc hoặc đã hủy:</strong> Không thể mở cổng, đăng ký ủy quyền hoặc tiếp nhận thêm phiếu biểu quyết cho nội dung này.
                    </div>
                @elseif($isOpening)
                    <div style="padding: 10px 12px; border-radius: var(--radius-md); background: #f0f9ff; border: 1px solid #bae6fd; font-size: 12.5px; color: #075985;">
                        <strong>⏳ Đang mở nhận phiếu</strong> ({{ $voteStats['total'] }}/{{ $voteStats['present_count'] }} phiếu · Tán thành tạm thời: <strong>{{ $voteStats['agree_percent'] }}%</strong>, ngưỡng ≥ {{ $passThreshold }}%). Bấm <strong>Đóng &amp; Chốt kiểm phiếu</strong> khi hoàn tất.
                    </div>
                @else
                    <div style="padding: 10px 12px; border-radius: var(--radius-md); background: var(--color-bg-subtle); border: 1px solid var(--color-border); font-size: 12.5px; color: var(--color-text-body);">
                        <strong>🕒 Chưa mở cổng biểu quyết</strong> ({{ $voteStats['present_count'] }} đại biểu có mặt, ngưỡng ≥ {{ $passThreshold }}%). Chủ tịch hoặc Thư ký bấm <strong>Mở cổng biểu quyết</strong> để bắt đầu.
                    </div>
                @endif
            </div>

            {{-- Thành viên đủ điều kiện biểu quyết (dạng lưới gọn 2 cột) --}}
            <div class="stu-card" style="padding: 14px 16px; background: var(--color-bg-surface);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                    <h3 style="font-size: 14px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 7px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Xác định Thành viên Biểu quyết</span>
                    </h3>
                    <span class="stu-badge stu-badge-success" style="font-size: 11px; font-weight: 700;">
                        {{ $voteStats['present_count'] }} đủ điều kiện (BR-07)
                    </span>
                </div>

                @if($meeting && $meeting->thamDu->isNotEmpty())
                    <div class="vote-member-grid">
                        @foreach($meeting->thamDu as $att)
                            @php
                                $mMember = $att->thanhVienHdt;
                                $mName = $mMember?->nguoiDung?->HoTen ?: 'Thành viên #' . $att->MaThanhVien;
                                $hasRight = (bool) ($mMember?->CoQuyenBieuQuyet ?? true);
                                $isPresent = in_array($att->TrangThaiThamDu, ['PRESENT', 'Có mặt']);
                                $isEligible = $hasRight && $isPresent;
                            @endphp
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 6px 10px; background: {{ $isEligible ? '#f0fdf4' : 'var(--color-bg-subtle)' }}; border: 1px solid {{ $isEligible ? '#bbf7d0' : 'var(--color-border)' }}; border-radius: 6px; font-size: 12px;">
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; color: var(--color-text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $mName }}</div>
                                    <div style="font-size: 10.5px; color: var(--color-text-muted);">{{ $mMember?->ChucDanh ?: 'Thành viên HĐT' }}</div>
                                </div>
                                @if($isEligible)
                                    <span class="stu-badge stu-badge-success" style="font-size: 10px; font-weight: 700; flex-shrink: 0;">✓ Đủ ĐK</span>
                                @elseif(!$hasRight)
                                    <span class="stu-badge stu-badge-neutral" style="font-size: 10px; flex-shrink: 0;">Không BQ</span>
                                @else
                                    <span class="stu-badge stu-badge-warning" style="font-size: 10px; flex-shrink: 0;">{{ $att->TrangThaiThamDu ?: 'Vắng' }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 12px; color: var(--color-text-muted); text-align: center; padding: 10px;">
                        Chưa có dữ liệu điểm danh thành viên trong phiên họp này.
                    </div>
                @endif
            </div>

            {{-- Nghị quyết Hội đồng trường liên kết với biểu quyết này --}}
            @include('pages.nghiquyet.thenghiquyetlienket', [
                'resolutions' => $vote->nghiQuyet,
                'unlinkType' => 'voting',
                'targetId' => $vote->MaNoiDung,
                'role' => $role,
                'emptyMessage' => 'Nội dung biểu quyết này chưa được liên kết với Nghị quyết Hội đồng trường nào.',
            ])

            {{-- Ghi chú Bảo mật BR-09 gọn 1 dòng --}}
            <div style="display: flex; align-items: center; gap: 10px; padding: 10px 14px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: var(--radius-md); font-size: 12px; color: #0c4a6e;">
                <svg width="18" height="18" fill="none" stroke="#0369a1" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span><strong>Bảo mật Bỏ phiếu kín (BR-09):</strong> Lá phiếu cá nhân được ẩn danh ở tầng hiển thị và API — không công khai ai chọn phương án nào và chỉ kết xuất số liệu tổng hợp (hệ thống chỉ đối chiếu khóa tham dự nội bộ để chống bỏ phiếu trùng theo BR-11).</span>
            </div>
        </div>

        {{-- ==================== CỘT PHẢI: BUỒNG BỎ PHIẾU & TÀI LIỆU ĐÍNH KÈM ==================== --}}
        <div style="display: flex; flex-direction: column; gap: 14px;">
            {{-- 1. Buồng bỏ phiếu trực tiếp của thành viên --}}
            <div class="stu-card" style="padding: 16px 18px; border-top: 3px solid #0284c7; background: var(--color-bg-surface);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <h3 style="font-size: 15px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Phiếu biểu quyết cá nhân</span>
                    </h3>
                    @if($hasVotedDirect)
                        <span class="stu-badge stu-badge-success" style="font-weight: 600; font-size: 11px;">✓ Đã bỏ phiếu</span>
                    @endif
                </div>

                @if($isMeetingClosed)
                    <div style="padding: 16px 14px; background: #fef2f2; border-radius: var(--radius-md); border: 1px solid #fecaca; text-align: center;">
                        <div style="font-size: 14px; font-weight: 800; color: #991b1b;">🔒 Phiên họp đã kết thúc</div>
                        <div style="font-size: 12px; color: #7f1d1d; margin-top: 4px;">Không thể mở cổng hoặc bỏ phiếu sau khi phiên họp đã kết thúc hoặc bị hủy.</div>
                        @if($hasVotedDirect)
                            <div style="margin-top: 10px; padding: 6px 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-sm); color: #166534; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                                ✓ Lá phiếu của bạn đã được ghi nhận
                            </div>
                        @endif
                    </div>
                @elseif(! $isOpening && ! $isClosed)
                    <div style="padding: 18px 14px; text-align: center; background: var(--color-bg-muted); border-radius: var(--radius-md); color: var(--color-text-muted);">
                        <div style="font-weight: 700; font-size: 13.5px; color: var(--color-text-primary);">🕒 Cổng biểu quyết chưa mở</div>
                        <div style="font-size: 12px; margin-top: 3px;">Vui lòng chờ Chủ tịch hoặc Thư ký mở cổng bỏ phiếu.</div>
                    </div>
                @elseif($isClosed)
                    <div style="padding: 16px 14px; background: var(--color-bg-subtle); border-radius: var(--radius-md); border: 1px solid var(--color-border); text-align: center;">
                        <div style="font-size: 14px; font-weight: 800; color: var(--color-text-primary);">🔒 Phiên biểu quyết đã kết thúc</div>
                        <div style="font-size: 12px; color: var(--color-text-muted); margin-top: 4px;">Cổng nhận phiếu đã đóng và niêm phong dữ liệu.</div>
                        @if($hasVotedDirect)
                            <div style="margin-top: 10px; padding: 6px 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-sm); color: #166534; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                                ✓ Lá phiếu của bạn đã được ghi nhận
                            </div>
                        @endif
                    </div>
                @else
                    {{-- Đang mở nhận phiếu --}}
                    @if(! $canVoteDirect)
                        <div style="padding: 12px 14px; background: #fffbeb; border-radius: var(--radius-md); border: 1px solid #fde68a; color: #92400e; font-size: 12.5px; line-height: 1.5;">
                            <strong>Thông báo quyền biểu quyết:</strong> Chỉ các <strong>Thành viên chính thức HĐT đã điểm danh có mặt</strong> mới có quyền bỏ phiếu.
                        </div>
                    @elseif($hasVotedDirect)
                        <div style="padding: 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-md); color: #166534; font-size: 12.5px; line-height: 1.5;">
                            <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">✓ Hệ thống đã ghi nhận lá phiếu của bạn</div>
                            Tuân thủ <strong>BR-09 (Bỏ phiếu kín)</strong>: Lựa chọn của bạn đã được ghi nhận, ẩn danh trên giao diện tổng hợp và mỗi thành viên chỉ bỏ phiếu một lần.
                        </div>
                    @else
                        {{-- Form bỏ phiếu trực tiếp gọn gàng --}}
                        <form method="POST" action="{{ route('votes.vote', $vote->MaNoiDung) }}">
                            @csrf
                            <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px;">
                                <label class="vote-option-card">
                                    <input type="radio" name="choice" value="Tán thành" required style="width: 16px; height: 16px; accent-color: var(--color-success); flex-shrink: 0;">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-size: 13.5px; font-weight: 700; color: var(--color-success);">✓ TÁN THÀNH (ĐỒNG Ý)</div>
                                        <div style="font-size: 11.5px; color: var(--color-text-muted);">Ủng hộ thông qua nội dung này</div>
                                    </div>
                                </label>

                                <label class="vote-option-card">
                                    <input type="radio" name="choice" value="Không tán thành" style="width: 16px; height: 16px; accent-color: var(--color-danger); flex-shrink: 0;">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-size: 13.5px; font-weight: 700; color: var(--color-danger);">✗ KHÔNG TÁN THÀNH</div>
                                        <div style="font-size: 11.5px; color: var(--color-text-muted);">Không đồng ý thông qua đề xuất</div>
                                    </div>
                                </label>

                                <label class="vote-option-card">
                                    <input type="radio" name="choice" value="Không có ý kiến" style="width: 16px; height: 16px; accent-color: var(--color-neutral); flex-shrink: 0;">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-size: 13.5px; font-weight: 700; color: var(--color-text-muted);">— KHÔNG CÓ Ý KIẾN (PHIẾU TRẮNG)</div>
                                        <div style="font-size: 11.5px; color: var(--color-text-muted);">Không biểu quyết tán thành/bác bỏ</div>
                                    </div>
                                </label>
                            </div>

                            <button type="submit" class="stu-btn stu-btn-primary" style="width: 100%; justify-content: center; height: 38px; font-size: 13.5px; font-weight: 700;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>Xác nhận gửi phiếu biểu quyết</span>
                            </button>
                        </form>
                    @endif
                @endif
            </div>

            {{-- 2. Buồng bỏ phiếu theo ủy quyền hợp lệ (BR-04, BR-11) --}}
            @if(count($validDelegations) > 0)
                <div class="stu-card" style="padding: 14px 16px; border-left: 4px solid var(--color-accent); background: var(--color-bg-surface);">
                    <h3 style="font-size: 14px; font-weight: 800; color: var(--color-primary); margin: 0 0 8px 0; display: flex; align-items: center; gap: 7px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span>Bỏ phiếu Theo Ủy Quyền (BR-04)</span>
                    </h3>

                    @foreach($validDelegations as $del)
                        <div style="background: var(--color-bg-muted); padding: 10px 12px; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 8px;">
                            <div class="stu-flex stu-items-center stu-justify-between" style="margin-bottom: 4px;">
                                <div style="font-size: 13px; font-weight: 700; color: var(--color-text-primary);">
                                    Đại diện: {{ $del['authorizer_name'] }}
                                </div>
                                @if($del['has_voted'])
                                    <span class="stu-badge stu-badge-success" style="font-size: 10.5px;">✓ Đã bỏ phiếu thay</span>
                                @else
                                    <span class="stu-badge stu-badge-warning" style="font-size: 10.5px;">Chờ bỏ phiếu thay</span>
                                @endif
                            </div>
                            <div style="font-size: 11.5px; color: var(--color-text-muted); margin-bottom: 8px;">
                                Phạm vi: <em>{{ $del['scope'] }}</em>
                            </div>

                            @if(! $isMeetingClosed && $isOpening && ! $del['has_voted'])
                                <form method="POST" action="{{ route('votes.vote', $vote->MaNoiDung) }}" class="stu-flex stu-items-center stu-gap-2">
                                    @csrf
                                    <input type="hidden" name="authorization_id" value="{{ $del['auth_id'] }}">
                                    <select name="choice" class="stu-form-control" style="font-size: 12.5px; height: 32px;" required>
                                        <option value="">-- Chọn ý kiến ủy quyền --</option>
                                        <option value="Tán thành">Tán thành</option>
                                        <option value="Không tán thành">Không tán thành</option>
                                        <option value="Không có ý kiến">Không có ý kiến</option>
                                    </select>
                                    <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm" style="white-space: nowrap; height: 32px;">
                                        Gửi phiếu thay
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- 3. Tài liệu đính kèm phục vụ Biểu quyết (Nhiều tệp) --}}
            <div class="stu-card" style="padding: 14px 16px; background: var(--color-bg-surface);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                    <h3 style="font-size: 14px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 7px;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <span>Tài liệu đính kèm ({{ $vote->taiLieu->count() }})</span>
                    </h3>
                </div>

                @if(! $isMeetingClosed && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                    @php
                        $alreadyAttachedIds = $vote->taiLieu->pluck('MaTaiLieu')->map(fn ($v) => (int) $v)->all();
                        $availableMeetingDocs = ($meetingDocs ?? collect())->reject(fn ($d) => in_array((int) $d->MaTaiLieu, $alreadyAttachedIds, true));
                    @endphp
                    <form method="POST" action="{{ route('votes.documents.store', $vote->MaNoiDung) }}" enctype="multipart/form-data" style="margin-bottom: 10px; padding: 8px 10px; background: var(--color-bg-subtle); border: 1px dashed var(--color-border); border-radius: 6px;">
                        @csrf
                        @if($availableMeetingDocs->isNotEmpty())
                            <div style="font-size: 11.5px; font-weight: 700; color: var(--color-primary); margin-bottom: 4px;">
                                Chọn từ tài liệu Phiên họp #{{ $meeting?->MaPhienHop }}:
                            </div>
                            <div style="max-height: 95px; overflow-y: auto; background: #fff; border: 1px solid var(--color-border); border-radius: 5px; padding: 5px 8px; margin-bottom: 6px;">
                                @foreach($availableMeetingDocs as $mDoc)
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 11.5px; padding: 2px 0; cursor: pointer; margin: 0;">
                                        <input type="checkbox" name="meeting_doc_ids[]" value="{{ $mDoc->MaTaiLieu }}">
                                        <span><strong>#TL-{{ $mDoc->MaTaiLieu }}</strong> — {{ $mDoc->TenTaiLieu }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        <div style="display: flex; gap: 6px; align-items: center;">
                            <input type="file" name="files[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg" class="stu-form-control" style="font-size: 11.5px; height: 32px; padding: 3px 8px;">
                            <button type="submit" class="stu-btn stu-btn-primary stu-btn-sm" style="white-space: nowrap; height: 32px;">Gắn / Tải lên</button>
                        </div>
                    </form>
                @endif

                @forelse($vote->taiLieu as $doc)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 10px; border: 1px solid var(--color-border); border-radius: 6px; margin-bottom: 6px; background: var(--color-bg-surface);">
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-size: 12px; font-weight: 600; color: var(--color-text-primary); word-break: break-word;">{{ $doc->TenTaiLieu }}</div>
                            <div style="font-size: 10.5px; color: var(--color-text-muted);">
                                {{ strtoupper($doc->DinhDang ?? 'FILE') }} &bull; {{ round(($doc->DungLuong ?? 0) / 1024, 1) }} KB
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 4px; flex-shrink: 0;">
                            <button type="button"
                                class="stu-btn stu-btn-outline stu-btn-xs btn-view-doc"
                                data-doc-id="{{ $doc->MaTaiLieu }}"
                                data-doc-title="{{ $doc->TenTaiLieu }}"
                                data-doc-ext="{{ strtolower($doc->DinhDang ?? pathinfo($doc->DuongDan, PATHINFO_EXTENSION)) }}"
                                data-doc-url="{{ asset($doc->DuongDan) }}"
                                data-view-url="{{ route('documents.view', $doc->MaTaiLieu) }}"
                                data-preview-url="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                data-download-url="{{ route('documents.download', $doc->MaTaiLieu) }}"
                                style="padding: 2px 7px; font-size: 11px;">
                                Xem
                            </button>
                            <a href="{{ route('documents.download', $doc->MaTaiLieu) }}" class="stu-btn stu-btn-secondary stu-btn-xs" style="padding: 2px 7px; font-size: 11px;">Tải</a>
                            @if(! $isMeetingClosed && in_array(strtoupper((string) $role), ['CHAIR', 'SECRETARY']))
                                <form method="POST" action="{{ route('votes.documents.destroy', [$vote->MaNoiDung, $doc->MaTaiLieu]) }}" onsubmit="return confirm('Bạn có chắc muốn gỡ tài liệu này khỏi nội dung biểu quyết?');" style="margin: 0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="stu-btn stu-btn-danger stu-btn-xs" style="padding: 2px 7px; font-size: 11px;">Gỡ</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="font-size: 12px; color: var(--color-text-muted);">Chưa có tài liệu đính kèm nào.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal Đăng ký Ủy quyền Biểu quyết (BR-04) --}}
<x-hop-thoai id="delegationModal" title="Đăng ký Văn bản Ủy quyền Biểu quyết (BR-04)" size="md">
    <form method="POST" action="{{ route('votes.delegations.store') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="MaPhienHop" value="{{ $meeting?->MaPhienHop ?? 1 }}">

        <div class="stu-form-group stu-mb-4">
            <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">Thành viên ủy quyền (Vắng mặt) <span style="color: var(--color-danger);">*</span></label>
            <select name="MaThanhVienUyQuyen" class="stu-form-control" required>
                <option value="">-- Chọn thành viên ủy quyền --</option>
                @foreach($officialMembers as $m)
                    @php $mTitleLabel = $m->ChucDanhHoiDongTruong ?: ($m->ChucDanh ?: 'Thành viên HĐT'); @endphp
                    <option value="{{ $m->MaThanhVien }}" title="{{ $m->nguoiDung?->HoTen }} ({{ $mTitleLabel }})">
                        {{ \Illuminate\Support\Str::limit($m->nguoiDung?->HoTen, 26) }} ({{ \Illuminate\Support\Str::limit($mTitleLabel, 24) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="stu-form-group stu-mb-4">
            <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">Thành viên nhận ủy quyền (Đại diện) <span style="color: var(--color-danger);">*</span></label>
            <select name="MaThanhVienNhanUyQuyen" class="stu-form-control" required>
                <option value="">-- Chọn người nhận ủy quyền --</option>
                @foreach($officialMembers as $m)
                    @php $mTitleLabel = $m->ChucDanhHoiDongTruong ?: ($m->ChucDanh ?: 'Thành viên HĐT'); @endphp
                    <option value="{{ $m->MaThanhVien }}" title="{{ $m->nguoiDung?->HoTen }} ({{ $mTitleLabel }})">
                        {{ \Illuminate\Support\Str::limit($m->nguoiDung?->HoTen, 26) }} ({{ \Illuminate\Support\Str::limit($mTitleLabel, 24) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="stu-form-group stu-mb-4">
            <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">Phạm vi ủy quyền <span style="color: var(--color-danger);">*</span></label>
            <input type="text" name="PhamViUyQuyen" value="Toàn bộ các nội dung biểu quyết tại phiên họp" class="stu-form-control" required>
        </div>

        <div class="stu-grid stu-grid-cols-2 stu-gap-3 stu-mb-4">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">Ngày lập giấy <span style="color: var(--color-danger);">*</span></label>
                <input type="date" name="NgayUyQuyen" value="{{ date('Y-m-d') }}" class="stu-form-control" required>
            </div>
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">Tập tin đính kèm (nếu có)</label>
                <input type="file" name="file" class="stu-form-control" accept=".pdf,.doc,.docx">
            </div>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-3" style="margin-top: 20px; border-top: 1px solid var(--color-border); padding-top: 16px;">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy</button>
            <button type="submit" class="stu-btn stu-btn-primary">Lưu văn bản ủy quyền</button>
        </div>
    </form>
</x-hop-thoai>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('delegation') === '1' || urlParams.get('modal') === '1') {
            if (window.STUModal) {
                window.STUModal.open('delegationModal');
            }
        }
    });
</script>
@endsection
