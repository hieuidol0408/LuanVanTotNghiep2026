{{--
  Trang Bảng Điều Hành Tổng Quan (`/` và `/dashboard` — Render từ BangDieuHanhWebController@index).
  Công dụng: Giao diện Bento 2 tầng gọn và cân đối gồm:
  (1) Thanh Command Bar chào mừng + vai trò + nút tác vụ nhanh,
  (2) Hàng 4 thẻ KPI thời gian thực theo quyền role,
  (3) Tầng trên: Lịch phiên họp dạng thẻ ngày trực quan + Biểu đồ Donut Tiến độ nhiệm vụ,
  (4) Tầng dưới (50/50): Nhiệm vụ ưu tiên theo dõi + Card chuyển Tab (Nghị quyết mới ban hành / Báo cáo tiến độ chờ duyệt).
--}}
@extends('layouts.chinh')

@section('title', 'Bảng Điều Hành Hoạt Động Hội Đồng Trường STU')

@section('header_title')
    <x-thanh-dieu-huong :items="[
        ['title' => 'Bảng điều hành']
    ]" />
@endsection

@section('content')
@php
    $canMeetings = \App\Support\RolePermissions::canAccessModule($role, 'meetings');
    $canSubmissions = \App\Support\RolePermissions::canAccessModule($role, 'submissions');
    $canVotes = \App\Support\RolePermissions::canAccessModule($role, 'votes');
    $canTasks = \App\Support\RolePermissions::canAccessModule($role, 'tasks');
    $canTaskReports = \App\Support\RolePermissions::canAccessModule($role, 'task-reports');
    $canModerateReports = in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE'], true);
    $roleLabel = \App\Support\RolePermissions::label($role);

    $displayName = $user->full_name ?? session('user_name', 'Thành viên Hội đồng');
    $initials = strtoupper(mb_substr(trim((string) $displayName), 0, 1, 'UTF-8') ?: 'H');

    // Tham số Donut chart tiến độ nhiệm vụ
    $totalTasks = max(0, (int) ($kpi['total_tasks'] ?? 0));
    $completedTasks = (int) ($kpi['tasks_completed'] ?? 0);
    $overdueTasks = (int) ($kpi['tasks_overdue'] ?? 0);
    $dueSoonTasks = (int) ($kpi['tasks_due_soon'] ?? 0);
    $onTrackTasks = max(0, $totalTasks - $completedTasks - $overdueTasks - $dueSoonTasks);
    $donutRadius = 50;
    $donutCirc = 2 * pi() * $donutRadius;
    $safeDivisor = max(1, $totalTasks);
    $donutSegments = [
        ['label' => 'Đã hoàn thành', 'count' => $completedTasks, 'color' => '#10B981'],
        ['label' => 'Đang thực hiện', 'count' => $onTrackTasks, 'color' => '#0284C7'],
        ['label' => 'Sắp đến hạn', 'count' => $dueSoonTasks, 'color' => '#F59E0B'],
        ['label' => 'Quá hạn tiến độ', 'count' => $overdueTasks, 'color' => '#EF4444'],
    ];
    $runningOffset = 0;

    $pendingReportBadge = (int) ($kpi['pending_reports'] ?? $pendingReports->count());
@endphp

<div class="stu-dash-shell">
    {{-- 1. THANH CHÀO GỌN & TÁC VỤ NHANH THEO VAI TRÒ --}}
    <div class="stu-dash-topbar">
        <div class="stu-dash-user-cluster">
            <div class="stu-dash-avatar">{{ $initials }}</div>
            <div style="min-width: 0;">
                <h1 class="stu-dash-greeting">Xin chào, {{ $displayName }}</h1>
                <div class="stu-dash-meta">
                    <span class="stu-dash-role-pill">{{ $roleLabel }} ({{ $role }})</span>
                    <span>•</span>
                    <span>Nhiệm kỳ <strong>Khóa IV (2020 - 2025)</strong></span>
                </div>
            </div>
        </div>

        <div class="stu-dash-actions">
            @if(in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN']))
                <x-nut-bam variant="primary" size="sm" href="{{ url('/meetings') }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tạo phiên họp mới</span>
                </x-nut-bam>
            @endif
            @if(in_array($role, ['UNIT_REP', 'ADMIN']))
                <x-nut-bam variant="outline" size="sm" href="{{ url('/submissions') }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Nộp hồ sơ trình</span>
                </x-nut-bam>
            @endif
            @if($role === 'MEMBER')
                <x-nut-bam variant="primary" size="sm" href="{{ route('votes.index') }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Tham gia biểu quyết</span>
                </x-nut-bam>
            @endif
            @if($role === 'RECTOR_OFFICE')
                <x-nut-bam variant="primary" size="sm" href="{{ route('tasks.index', ['create' => 1]) }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Giao nhiệm vụ mới</span>
                </x-nut-bam>
            @endif
            @if($role === 'EXECUTING_UNIT')
                <x-nut-bam variant="primary" size="sm" href="{{ route('task-reports.index') }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Nộp báo cáo tiến độ</span>
                </x-nut-bam>
            @endif
        </div>
    </div>

    @if($canMeetings && isset($overdueUnendedMeetings) && $overdueUnendedMeetings->isNotEmpty())
        <div class="stu-card" style="padding: 14px 18px; margin-bottom: 16px; border-radius: 12px; border: 1px solid #fecaca; border-left: 4px solid #dc2626; background: #fef2f2;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: flex-start; gap: 10px; flex: 1; min-width: 260px;">
                    <i class="bi bi-exclamation-triangle-fill" style="color: #dc2626; font-size: 18px; margin-top: 2px;"></i>
                    <div>
                        <div style="font-size: 13px; font-weight: 800; color: #991b1b;">
                            Cảnh báo phiên họp đã quá ngày nhưng chưa kết thúc ({{ $overdueUnendedMeetings->count() }} phiên)
                        </div>
                        <div style="font-size: 12px; color: #7f1d1d; margin-top: 3px; line-height: 1.5;">
                            @foreach($overdueUnendedMeetings as $om)
                                <span style="display: inline-block; margin-right: 10px;">
                                    <a href="{{ route('meetings.show', $om->MaPhienHop) }}" style="color: #991b1b; font-weight: 700; text-decoration: underline;">
                                        #{{ $om->MaPhienHop }} {{ $om->TenPhienHop }}
                                    </a>
                                    ({{ $om->NgayHop ? date('d/m/Y', strtotime($om->NgayHop)) : '--' }})
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <a href="{{ route('meetings.index') }}" class="stu-btn stu-btn-danger stu-btn-sm" style="white-space: nowrap;">
                    <span>Kiểm tra &amp; Kết thúc phiên</span>
                </a>
            </div>
        </div>
    @endif

    {{-- 2. HÀNG 4 THẺ KPI CỐT LÕI --}}
    <div class="stu-dash-kpi-grid">
        @if($canMeetings)
            <x-the-thong-ke
                title="Tổng số phiên họp"
                :value="$kpi['total_meetings']"
                :subtitle="$kpi['upcoming_meetings'] . ' phiên sắp diễn ra'"
                type="primary"
                link="{{ url('/meetings') }}"
            >
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </x-the-thong-ke>
        @endif

        <x-the-thong-ke
            title="Nghị quyết ban hành"
            :value="$kpi['enacted_resolutions']"
            subtitle="Đầy đủ văn bản ký số"
            type="info"
            link="{{ url('/resolutions') }}"
        >
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
        </x-the-thong-ke>

        @if($canTasks)
            <x-the-thong-ke
                title="Nhiệm vụ đang thực hiện"
                :value="$kpi['tasks_in_progress']"
                :subtitle="'Hoàn thành: ' . $kpi['tasks_completed'] . ($kpi['tasks_overdue'] > 0 ? ' · Quá hạn: ' . $kpi['tasks_overdue'] : '')"
                type="warning"
                link="{{ url('/tasks') }}"
            >
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-the-thong-ke>
        @endif

        @if($role === 'EXECUTING_UNIT')
            <x-the-thong-ke
                title="Tiến độ hoàn thành"
                :value="$kpi['completion_rate'] . '%'"
                :subtitle="$kpi['tasks_completed'] . '/' . $kpi['total_tasks'] . ' nhiệm vụ'"
                type="success"
                link="{{ url('/tasks') }}"
            >
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-the-thong-ke>
        @elseif($canSubmissions)
            <x-the-thong-ke
                :title="$role === 'UNIT_REP' ? 'Hồ sơ đơn vị chờ xử lý' : 'Hồ sơ trình chờ xử lý'"
                :value="$kpi['pending_dossiers']"
                :subtitle="$canTaskReports ? ($kpi['pending_reports'] . ' báo cáo cần duyệt') : 'Theo dõi thẩm định hồ sơ'"
                type="danger"
                link="{{ url('/submissions') }}"
            >
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </x-the-thong-ke>
        @endif
    </div>

    {{-- 3. TẦNG TRÊN: LỊCH PHIÊN HỌP (HOẶC HỒ SƠ / NHIỆM VỤ) + BIỂU ĐỒ DONUT TIẾN ĐỘ --}}
    @if($canMeetings)
        <div class="stu-dash-row-top">
            {{-- Trái: Lịch phiên họp Hội đồng trường dạng danh sách thẻ ngày gọn --}}
            <div class="stu-dash-card">
                <div class="stu-dash-card-header">
                    <div class="stu-dash-card-title-wrap">
                        <span class="stu-dash-card-icon">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <h3 class="stu-dash-card-title">Lịch phiên họp Hội đồng trường</h3>
                    </div>
                    <a href="{{ url('/meetings') }}" class="stu-dash-link">
                        <span>Xem tất cả</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                @if($upcomingMeetings->isEmpty())
                    <div class="stu-empty-state">
                        <div class="stu-empty-title">Chưa có phiên họp nào</div>
                        <div class="stu-empty-desc">Hiện tại chưa có phiên họp mới nào được lập lịch.</div>
                    </div>
                @else
                    <div class="stu-dash-list">
                        @foreach($upcomingMeetings as $meeting)
                            @php
                                $ts = $meeting->ThoiGianBatDau ? strtotime($meeting->ThoiGianBatDau) : null;
                                $dayText = $ts ? date('d', $ts) : '--';
                                $monthText = $ts ? ('T' . date('n', $ts)) : '';
                                $timeText = $ts ? date('H:i', $ts) : '';
                                $formatLabel = $meeting->HinhThuc === 'IN_PERSON'
                                    ? 'Trực tiếp'
                                    : ($meeting->HinhThuc === 'ONLINE' ? 'Trực tuyến' : ($meeting->HinhThuc ?: 'Trực tiếp'));
                            @endphp
                            <div class="stu-dash-item">
                                <div class="stu-dash-item-main">
                                    <div class="stu-dash-date-pill">
                                        <span class="stu-dash-date-day">{{ $dayText }}</span>
                                        <span class="stu-dash-date-mon">{{ $monthText ?: 'HĐT' }}</span>
                                    </div>
                                    <div class="stu-dash-item-info">
                                        <a href="{{ url('/meetings/' . $meeting->MaPhienHop) }}" class="stu-dash-item-title" title="{{ $meeting->TenPhienHop }}">
                                            {{ $meeting->TenPhienHop }}
                                        </a>
                                        <div class="stu-dash-item-sub">
                                            <span>#{{ $meeting->MaPhienHop }}</span>
                                            @if($timeText)
                                                <span>• {{ $timeText }}</span>
                                            @endif
                                            <span>• {{ \Illuminate\Support\Str::limit($meeting->DiaDiem ?: 'Phòng họp A - Cơ sở chính', 28) }}</span>
                                            <span>• {{ $formatLabel }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="stu-dash-item-side">
                                    <x-nhan-trang-thai :status="$meeting->TrangThai" />
                                    <a href="{{ url('/meetings/' . $meeting->MaPhienHop) }}" class="stu-dash-mini-btn">Chi tiết</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Phải: Biểu đồ Donut Tiến độ thực hiện nhiệm vụ (hoặc Nghị quyết nếu role không xem Tasks) --}}
            @if($canTasks)
                <div class="stu-dash-card">
                    <div class="stu-dash-card-header">
                        <div class="stu-dash-card-title-wrap">
                            <span class="stu-dash-card-icon" style="background: var(--stu-green-50); color: var(--color-success);">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                            </span>
                            <h3 class="stu-dash-card-title">Tiến độ thực hiện nhiệm vụ</h3>
                        </div>
                        <span class="stu-badge stu-badge-success">{{ $kpi['completion_rate'] }}% Đạt</span>
                    </div>

                    <div class="stu-dash-donut-body">
                        <div class="stu-dash-donut-ring">
                            <svg width="136" height="136" viewBox="0 0 136 136" style="transform: rotate(-90deg);">
                                <circle cx="68" cy="68" r="{{ $donutRadius }}" fill="none" stroke="var(--color-border-subtle)" stroke-width="15" />
                                @if($totalTasks > 0)
                                    @foreach($donutSegments as $seg)
                                        @if($seg['count'] > 0)
                                            @php $segLen = ($seg['count'] / $safeDivisor) * $donutCirc; @endphp
                                            <circle
                                                cx="68"
                                                cy="68"
                                                r="{{ $donutRadius }}"
                                                fill="none"
                                                stroke="{{ $seg['color'] }}"
                                                stroke-width="15"
                                                stroke-dasharray="{{ number_format($segLen, 2, '.', '') }} {{ number_format($donutCirc, 2, '.', '') }}"
                                                stroke-dashoffset="-{{ number_format($runningOffset, 2, '.', '') }}"
                                            />
                                            @php $runningOffset += $segLen; @endphp
                                        @endif
                                    @endforeach
                                @endif
                            </svg>
                            <div class="stu-dash-donut-center">
                                <span style="font-size: 22px; font-weight: 800; color: var(--color-text-main); line-height: 1.1;">
                                    {{ $kpi['completion_rate'] }}%
                                </span>
                                <span style="font-size: 11px; color: var(--color-text-muted); margin-top: 2px;">
                                    {{ $totalTasks }} nhiệm vụ
                                </span>
                            </div>
                        </div>

                        <div class="stu-dash-metrics-col">
                            @foreach($donutSegments as $seg)
                                <div class="stu-dash-metric-row">
                                    <span class="stu-dash-metric-label">
                                        <span class="stu-dash-dot" style="background: {{ $seg['color'] }};"></span>
                                        <span>{{ $seg['label'] }}</span>
                                    </span>
                                    <strong style="color: {{ $seg['color'] === '#EF4444' && $seg['count'] > 0 ? 'var(--color-danger)' : 'var(--color-text-main)' }};">
                                        {{ $seg['count'] }}
                                    </strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                {{-- Dành cho vai trò không xem Nhiệm vụ (VD: MEMBER): đưa Nghị quyết mới ban hành lên tầng trên cho cân 2 cột --}}
                @include('pages.bangdieuhanh.thenghiquyet', ['recentResolutions' => $recentResolutions])
            @endif
        </div>
    @elseif($role === 'UNIT_REP' && isset($recentDossiers))
        <div class="stu-dash-row-top">
            <div class="stu-dash-card">
                <div class="stu-dash-card-header">
                    <div class="stu-dash-card-title-wrap">
                        <span class="stu-dash-card-icon">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <h3 class="stu-dash-card-title">Hồ sơ trình của đơn vị</h3>
                    </div>
                    <a href="{{ url('/submissions') }}" class="stu-dash-link">
                        <span>Xem tất cả</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                @if($recentDossiers->isEmpty())
                    <div class="stu-empty-state">
                        <div class="stu-empty-title">Chưa có hồ sơ trình nào</div>
                        <div class="stu-empty-desc">Đơn vị của bạn chưa gửi hồ sơ trình nào lên Hội đồng trường.</div>
                    </div>
                @else
                    <div class="stu-dash-list">
                        @foreach($recentDossiers as $hs)
                            <div class="stu-dash-item">
                                <div class="stu-dash-item-main">
                                    <div class="stu-dash-item-info">
                                        <a href="{{ route('submissions.show', $hs->MaHoSo) }}" class="stu-dash-item-title">
                                            {{ $hs->ma_ho_so_hien_thi }}: {{ $hs->TieuDe }}
                                        </a>
                                        <div class="stu-dash-item-sub">
                                            <span>Ngày trình: {{ $hs->NgayTrinh ? \Carbon\Carbon::parse($hs->NgayTrinh)->format('d/m/Y') : '—' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="stu-dash-item-side">
                                    <x-nhan-trang-thai :status="$hs->TrangThai" />
                                    <a href="{{ route('submissions.show', $hs->MaHoSo) }}" class="stu-dash-mini-btn">Xem</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @include('pages.bangdieuhanh.thenghiquyet', ['recentResolutions' => $recentResolutions])
        </div>
    @elseif($canTasks)
        {{-- Dành cho EXECUTING_UNIT: Tầng trên là Nhiệm vụ + Donut Tiến độ --}}
        <div class="stu-dash-row-top">
            @include('pages.bangdieuhanh.thenhiemvu', ['trackedTasks' => $trackedTasks])

            <div class="stu-dash-card">
                <div class="stu-dash-card-header">
                    <div class="stu-dash-card-title-wrap">
                        <span class="stu-dash-card-icon" style="background: var(--stu-green-50); color: var(--color-success);">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                        </span>
                        <h3 class="stu-dash-card-title">Tiến độ thực hiện nhiệm vụ</h3>
                    </div>
                    <span class="stu-badge stu-badge-success">{{ $kpi['completion_rate'] }}% Đạt</span>
                </div>
                <div class="stu-dash-donut-body">
                    <div class="stu-dash-donut-ring">
                        <svg width="136" height="136" viewBox="0 0 136 136" style="transform: rotate(-90deg);">
                            <circle cx="68" cy="68" r="{{ $donutRadius }}" fill="none" stroke="var(--color-border-subtle)" stroke-width="15" />
                            @if($totalTasks > 0)
                                @foreach($donutSegments as $seg)
                                    @if($seg['count'] > 0)
                                        @php $segLen = ($seg['count'] / $safeDivisor) * $donutCirc; @endphp
                                        <circle
                                            cx="68"
                                            cy="68"
                                            r="{{ $donutRadius }}"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="15"
                                            stroke-dasharray="{{ number_format($segLen, 2, '.', '') }} {{ number_format($donutCirc, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($runningOffset, 2, '.', '') }}"
                                        />
                                        @php $runningOffset += $segLen; @endphp
                                    @endif
                                @endforeach
                            @endif
                        </svg>
                        <div class="stu-dash-donut-center">
                            <span style="font-size: 22px; font-weight: 800; color: var(--color-text-main); line-height: 1.1;">{{ $kpi['completion_rate'] }}%</span>
                            <span style="font-size: 11px; color: var(--color-text-muted); margin-top: 2px;">{{ $totalTasks }} nhiệm vụ</span>
                        </div>
                    </div>
                    <div class="stu-dash-metrics-col">
                        @foreach($donutSegments as $seg)
                            <div class="stu-dash-metric-row">
                                <span class="stu-dash-metric-label">
                                    <span class="stu-dash-dot" style="background: {{ $seg['color'] }};"></span>
                                    <span>{{ $seg['label'] }}</span>
                                </span>
                                <strong>{{ $seg['count'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- 4. TẦNG DƯỚI (50/50 CÂN ĐỐI): NHIỆM VỤ ƯU TIÊN + TAB NGHỊ QUYẾT MỚI / BÁO CÁO CHỜ DUYỆT --}}
    @if($canMeetings && $canTasks)
        <div class="stu-dash-row-bottom">
            @include('pages.bangdieuhanh.thenhiemvu', ['trackedTasks' => $trackedTasks])

            @if($canModerateReports)
                <div class="stu-dash-card" data-dash-tabs-root>
                    <div class="stu-dash-card-header">
                        <div class="stu-dash-tabs" role="tablist">
                            <button type="button" class="stu-dash-tab-btn is-active" data-dash-tab="resolutions" role="tab" aria-selected="true">
                                <span>Nghị quyết mới ban hành</span>
                            </button>
                            <button type="button" class="stu-dash-tab-btn" data-dash-tab="pending-reports" role="tab" aria-selected="false">
                                <span>Báo cáo tiến độ chờ duyệt</span>
                                @if($pendingReportBadge > 0)
                                    <span class="stu-dash-tab-count">{{ $pendingReportBadge }}</span>
                                @endif
                            </button>
                        </div>
                        <a href="{{ url('/resolutions') }}" class="stu-dash-link" data-dash-tab-link="resolutions">
                            <span>Xem tất cả</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('task-reports.index') }}" class="stu-dash-link" data-dash-tab-link="pending-reports" style="display: none;">
                            <span>Xem tất cả</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    {{-- Tab Panel 1: Nghị quyết mới ban hành --}}
                    <div class="stu-dash-tab-panel stu-dash-list" data-dash-panel="resolutions">
                        @forelse($recentResolutions as $resolution)
                            <div class="stu-dash-item">
                                <div class="stu-dash-item-main">
                                    <div class="stu-dash-item-info">
                                        <a href="{{ url('/resolutions/' . $resolution->MaNghiQuyet) }}" class="stu-dash-item-title" title="{{ $resolution->TrichYeu }}">
                                            {{ $resolution->SoNghiQuyet }} · {{ $resolution->TrichYeu }}
                                        </a>
                                        <div class="stu-dash-item-sub">
                                            <span>Ban hành: {{ $resolution->NgayBanHanh ? $resolution->NgayBanHanh->format('d/m/Y') : '—' }}</span>
                                            <span>•</span>
                                            <span>{{ $resolution->TrangThai }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="stu-dash-item-side">
                                    <a href="{{ url('/resolutions/' . $resolution->MaNghiQuyet) }}" class="stu-dash-mini-btn">Xem</a>
                                </div>
                            </div>
                        @empty
                            <div class="stu-empty-state">
                                <div class="stu-empty-title">Chưa có nghị quyết</div>
                                <div class="stu-empty-desc">Chưa có nghị quyết nào được ban hành.</div>
                            </div>
                        @endforelse
                    </div>

                    {{-- Tab Panel 2: Báo cáo tiến độ chờ duyệt --}}
                    <div class="stu-dash-tab-panel stu-dash-list is-hidden" data-dash-panel="pending-reports">
                        @forelse($pendingReports as $report)
                            @php
                                $rTask = $report->phanCongNhiemVu?->nhiemVu;
                                $rUnit = $report->phanCongNhiemVu?->donVi?->TenDonVi ?: 'Đơn vị';
                            @endphp
                            <div class="stu-dash-item">
                                <div class="stu-dash-item-main">
                                    <div class="stu-dash-item-info">
                                        <a href="{{ url('/reports/' . $report->MaBaoCao) }}" class="stu-dash-item-title" title="{{ $rTask?->TenNhiemVu }}">
                                            {{ $rTask?->TenNhiemVu ?: 'Báo cáo tiến độ #' . $report->MaBaoCao }}
                                        </a>
                                        <div class="stu-dash-item-sub">
                                            <span>{{ $rUnit }}</span>
                                            <span>• {{ $report->NgayBaoCao ? $report->NgayBaoCao->format('d/m/Y') : '—' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="stu-dash-item-side">
                                    <span class="stu-badge stu-badge-warning">{{ $report->TienDo ?? 0 }}%</span>
                                    <a href="{{ url('/reports/' . $report->MaBaoCao) }}" class="stu-dash-mini-btn stu-dash-mini-btn-primary">Duyệt</a>
                                </div>
                            </div>
                        @empty
                            <div class="stu-empty-state">
                                <div class="stu-empty-title">Không có báo cáo chờ duyệt</div>
                                <div class="stu-empty-desc">Tất cả báo cáo tiến độ đã được thẩm định.</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                @include('pages.bangdieuhanh.thenghiquyet', ['recentResolutions' => $recentResolutions])
            @endif
        </div>
    @elseif(! $canMeetings && $canTasks)
        {{-- EXECUTING_UNIT: Tầng dưới hiển thị Nghị quyết ban hành toàn chiều rộng --}}
        <div class="stu-dash-row-single">
            @include('pages.bangdieuhanh.thenghiquyet', ['recentResolutions' => $recentResolutions])
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-dash-tabs-root]').forEach(function (root) {
            const buttons = root.querySelectorAll('[data-dash-tab]');
            const panels = root.querySelectorAll('[data-dash-panel]');
            const links = root.querySelectorAll('[data-dash-tab-link]');

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = btn.getAttribute('data-dash-tab');
                    buttons.forEach(function (b) {
                        const active = b.getAttribute('data-dash-tab') === target;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    panels.forEach(function (p) {
                        p.classList.toggle('is-hidden', p.getAttribute('data-dash-panel') !== target);
                    });
                    links.forEach(function (lnk) {
                        lnk.style.display = lnk.getAttribute('data-dash-tab-link') === target ? 'inline-flex' : 'none';
                    });
                });
            });
        });
    });
</script>
@endsection
