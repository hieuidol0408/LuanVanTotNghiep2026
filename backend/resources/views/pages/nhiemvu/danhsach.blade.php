{{--
  Trang Theo dõi & Phân công Nhiệm vụ (GET /tasks — NhiemVuWebController@index).
  Công dụng: Bảng tổng hợp tiến độ thực hiện theo từng Nghị quyết (`$resolutionSummaries` tính theo chuỗi Báo cáo -> Phân công -> Nhiệm vụ -> Nghị quyết),
  danh sách nhiệm vụ kèm bộ lọc (Quá hạn, Sắp đến hạn, Hoàn thành trễ hạn...) và Modal giao nhiệm vụ mới (`RECTOR_OFFICE`, `CHAIR`, `SECRETARY`).
--}}
@extends('layouts.chinh')

@section('title', 'Phân công & Theo dõi Nhiệm vụ - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    {{-- Header & Breadcrumb --}}
    <x-thanh-dieu-huong :items="['Quản lý Nhiệm vụ' => null]" />

    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6">
        <div>
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">
                Theo dõi &amp; Phân công Nhiệm vụ
            </h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">
                Phân rã nhiệm vụ từ các Nghị quyết Hội đồng trường đã ban hành và đôn đốc tiến độ thực hiện
            </p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="{{ route('task-reports.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px;">
                <i class="bi bi-journal-check"></i>
                <span>Báo cáo tiến độ</span>
            </a>
            @if(Auth::user() && in_array(Auth::user()->role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE']))
                <button type="button" class="stu-btn stu-btn-secondary" style="height: 38px;" data-modal-open="assignUnitModal">
                    <i class="bi bi-diagram-3"></i>
                    <span>Phân công nhiệm vụ</span>
                </button>
                <button type="button" class="stu-btn stu-btn-primary" style="height: 38px;" data-modal-open="createTaskModal">
                    <i class="bi bi-plus-circle"></i>
                    <span>Giao nhiệm vụ mới</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Banner Cảnh báo Nhiệm vụ Sắp đến hạn / Quá hạn --}}
    @if(($overdueTasks ?? 0) > 0 || ($dueSoonTasks ?? 0) > 0)
        <div class="stu-card stu-mb-6" style="padding: 14px 20px; border-radius: 12px; border: 1px solid {{ ($overdueTasks ?? 0) > 0 ? '#fecaca' : '#fde68a' }}; background: {{ ($overdueTasks ?? 0) > 0 ? '#fef2f2' : '#fffbeb' }}; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="width: 34px; height: 34px; border-radius: 50%; background: {{ ($overdueTasks ?? 0) > 0 ? '#fee2e2' : '#fef3c7' }}; color: {{ ($overdueTasks ?? 0) > 0 ? '#dc2626' : '#d97706' }}; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; flex-shrink: 0;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </span>
                <div style="font-size: 13px; color: {{ ($overdueTasks ?? 0) > 0 ? '#7f1d1d' : '#78350f' }};">
                    <strong>Cảnh báo thời hạn thực hiện:</strong>
                    @if(($overdueTasks ?? 0) > 0)
                        Có <strong>{{ $overdueTasks }}</strong> nhiệm vụ đã quá hạn.
                    @endif
                    @if(($dueSoonTasks ?? 0) > 0)
                        Có <strong>{{ $dueSoonTasks }}</strong> nhiệm vụ sắp đến hạn trong {{ \App\Models\NhiemVu::DUE_SOON_DAYS }} ngày tới.
                    @endif
                    <span style="opacity: 0.85;">(Có thể chọn ở mục Trạng thái bên dưới để lọc danh sách.)</span>
                </div>
            </div>
        </div>
    @endif

    {{-- Biểu đồ Tổng hợp Tình hình Thực hiện theo Nghị quyết (Đặt trên khu vực lọc & bảng) --}}
    @if(isset($resolutionSummaries) && $resolutionSummaries->isNotEmpty())
        @php
            $chartTotalTasks = $resolutionSummaries->sum('total_tasks');
            $chartCompleted = $resolutionSummaries->sum('completed_tasks');
            $chartOverdue = $resolutionSummaries->sum('overdue_tasks');
            $chartDueSoon = $resolutionSummaries->sum('due_soon_tasks');
            $chartOnTrack = max(0, $chartTotalTasks - $chartCompleted - $chartOverdue - $chartDueSoon);
            $chartOverallPct = (int) round($resolutionSummaries->avg('overall_progress') ?? 0);

            $donutRadius = 56;
            $donutCirc = 2 * pi() * $donutRadius;
            $safeDivisor = max(1, $chartTotalTasks);
            $donutSegments = [
                ['label' => 'Hoàn thành', 'count' => $chartCompleted, 'color' => '#10B981'],
                ['label' => 'Đang làm', 'count' => $chartOnTrack, 'color' => '#0284C7'],
                ['label' => 'Sắp đến hạn', 'count' => $chartDueSoon, 'color' => '#F59E0B'],
                ['label' => 'Quá hạn', 'count' => $chartOverdue, 'color' => '#EF4444'],
            ];
            $runningOffset = 0;
        @endphp
        <div class="stu-res-chart-card stu-mb-6">
            <div class="stu-res-chart-header">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span>Tổng hợp tình hình thực hiện Nghị quyết Hội đồng trường</span>
                    </h3>
                    <p style="font-size: 12px; color: var(--color-text-muted); margin: 3px 0 0 0;">
                        Biểu đồ trực quan cơ cấu nhiệm vụ và % tiến độ hoàn thành theo từng Nghị quyết
                    </p>
                </div>
                <span class="stu-badge bg-primary-subtle text-primary border border-primary-subtle">
                    {{ $resolutionSummaries->count() }} Nghị quyết đang triển khai • {{ $chartTotalTasks }} nhiệm vụ
                </span>
            </div>

            <div class="stu-res-chart-grid">
                {{-- Biểu đồ tròn Donut tổng quan --}}
                <div class="stu-res-donut-panel">
                    <div style="font-size: 12px; font-weight: 700; color: var(--color-text-secondary); text-transform: uppercase; letter-spacing: 0.04em;">
                        Cơ cấu trạng thái nhiệm vụ
                    </div>
                    <div class="stu-res-donut-wrap">
                        <svg width="148" height="148" viewBox="0 0 148 148" style="transform: rotate(-90deg);">
                            <circle cx="74" cy="74" r="{{ $donutRadius }}" fill="none" stroke="#E2E8F0" stroke-width="18" />
                            @if($chartTotalTasks > 0)
                                @foreach($donutSegments as $seg)
                                    @if($seg['count'] > 0)
                                        @php
                                            $segLen = ($seg['count'] / $safeDivisor) * $donutCirc;
                                        @endphp
                                        <circle
                                            cx="74"
                                            cy="74"
                                            r="{{ $donutRadius }}"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="18"
                                            stroke-dasharray="{{ number_format($segLen, 2, '.', '') }} {{ number_format($donutCirc, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($runningOffset, 2, '.', '') }}"
                                        />
                                        @php $runningOffset += $segLen; @endphp
                                    @endif
                                @endforeach
                            @endif
                        </svg>
                        <div class="stu-res-donut-center">
                            <span style="font-size: 24px; font-weight: 800; color: var(--color-primary); line-height: 1.05;">{{ $chartOverallPct }}%</span>
                            <span style="font-size: 11px; font-weight: 600; color: var(--color-text-muted); margin-top: 2px;">TB toàn HĐT</span>
                        </div>
                    </div>

                    <div class="stu-res-donut-legend">
                        @foreach($donutSegments as $seg)
                            <div class="stu-res-legend-item">
                                <span class="stu-res-legend-label">
                                    <span class="stu-res-legend-dot" style="background: {{ $seg['color'] }};"></span>
                                    <span>{{ $seg['label'] }}</span>
                                </span>
                                <strong style="color: var(--color-text-main);">{{ $seg['count'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Biểu đồ cột ngang theo từng Nghị quyết --}}
                <div class="stu-res-bars-panel">
                    <div class="stu-res-bar-axis">
                        <span>NGHỊ QUYẾT CĂN CỨ</span>
                        <div class="stu-res-bar-axis-ticks">
                            <span>0%</span>
                            <span>25%</span>
                            <span>50%</span>
                            <span>75%</span>
                            <span>100%</span>
                        </div>
                    </div>

                    @foreach($resolutionSummaries as $sum)
                        @php
                            $nq = $sum['resolution'];
                            $pct = min(100, max(0, (int) $sum['overall_progress']));
                            $totalItem = max(1, (int) $sum['total_tasks']);
                            $onTrackItem = max(0, $sum['total_tasks'] - $sum['completed_tasks'] - $sum['overdue_tasks'] - $sum['due_soon_tasks']);
                            $barGrad = $pct >= 100
                                ? 'linear-gradient(90deg, #059669 0%, #10B981 100%)'
                                : ($sum['overdue_tasks'] > 0 && $pct === 0
                                    ? 'linear-gradient(90deg, #DC2626 0%, #EF4444 100%)'
                                    : 'linear-gradient(90deg, #003A8C 0%, #2563EB 100%)');
                        @endphp
                        <div class="stu-res-bar-row">
                            <div class="stu-res-bar-meta">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                    <a href="{{ route('resolutions.show', $nq->MaNghiQuyet) }}" style="font-size: 13px; font-weight: 800; color: var(--color-primary); text-decoration: none;" title="{{ $nq->TrichYeu }}">
                                        {{ $nq->SoNghiQuyet }}
                                    </a>
                                    <span style="font-size: 11px; font-weight: 700; color: var(--color-text-secondary);">
                                        {{ $sum['completed_tasks'] }}/{{ $sum['total_tasks'] }} NV xong
                                    </span>
                                </div>
                                <div class="stu-res-bar-title" title="{{ $nq->TrichYeu }}">
                                    {{ $nq->TrichYeu }}
                                </div>
                            </div>

                            <div class="stu-res-bar-visual">
                                <div class="stu-res-bar-track" title="Tiến độ bình quân: {{ $pct }}%">
                                    @if($pct > 0)
                                        <div class="stu-res-bar-fill" style="width: {{ $pct }}%; background: {{ $barGrad }};">
                                            @if($pct >= 20)
                                                <span>{{ $pct }}%</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if($pct < 20)
                                        <span class="stu-res-bar-pct-outside">{{ $pct }}%</span>
                                    @endif
                                </div>

                                <div class="stu-res-stacked-strip">
                                    <div class="stu-res-stacked-mini" title="Cơ cấu {{ $sum['total_tasks'] }} nhiệm vụ">
                                        @if($sum['completed_tasks'] > 0)
                                            <div style="width: {{ ($sum['completed_tasks'] / $totalItem) * 100 }}%; background: #10B981;"></div>
                                        @endif
                                        @if($onTrackItem > 0)
                                            <div style="width: {{ ($onTrackItem / $totalItem) * 100 }}%; background: #0284C7;"></div>
                                        @endif
                                        @if($sum['due_soon_tasks'] > 0)
                                            <div style="width: {{ ($sum['due_soon_tasks'] / $totalItem) * 100 }}%; background: #F59E0B;"></div>
                                        @endif
                                        @if($sum['overdue_tasks'] > 0)
                                            <div style="width: {{ ($sum['overdue_tasks'] / $totalItem) * 100 }}%; background: #EF4444;"></div>
                                        @endif
                                    </div>
                                    <div class="stu-res-chips">
                                        @if($sum['overdue_tasks'] > 0)
                                            <span style="color: #DC2626; font-weight: 700;">{{ $sum['overdue_tasks'] }} quá hạn</span>
                                        @endif
                                        @if($sum['due_soon_tasks'] > 0)
                                            <span style="color: #D97706; font-weight: 700;">{{ $sum['due_soon_tasks'] }} sắp hạn</span>
                                        @endif
                                        @if($sum['overdue_tasks'] === 0 && $sum['due_soon_tasks'] === 0)
                                            <span style="color: #059669; font-weight: 600;">Đúng hạn</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Truy xuất tiến độ Nghị quyết theo chuỗi khóa ngoại: NGHI_QUYET -> NHIEM_VU -> PHAN_CONG_NHIEM_VU -> BAO_CAO --}}
    @if(isset($resolutionSummaries) && $resolutionSummaries->isNotEmpty())
        @php
            $fkFilterId = request()->filled('resolution_id') ? (int) request('resolution_id') : null;
            $fkTraceSummaries = $fkFilterId
                ? $resolutionSummaries->filter(fn ($s) => (int) $s['resolution']->MaNghiQuyet === $fkFilterId)
                : $resolutionSummaries;
        @endphp
        <div class="stu-card stu-mb-6" style="padding: 18px 22px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface);">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
                <div>
                    <h3 style="font-size: 15.5px; font-weight: 800; color: var(--color-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-diagram-2-fill"></i>
                        <span>Truy xuất tiến độ Nghị quyết theo chuỗi khóa ngoại</span>
                    </h3>
                    <p style="font-size: 12px; color: var(--color-text-muted); margin: 3px 0 0 0;">
                        Chuỗi truy vết chuẩn CSDL: <code>NGHI_QUYET</code> &rarr; <code>NHIEM_VU</code> &rarr; <code>PHAN_CONG_NHIEM_VU</code> &rarr; <code>BAO_CAO</code> (lấy báo cáo mới nhất tính % hoàn thành)
                    </p>
                </div>
                <form method="GET" action="{{ route('tasks.index') }}" style="display: flex; align-items: center; gap: 8px;">
                    <select name="resolution_id" class="stu-form-control" onchange="this.form.submit()" style="height: 34px; font-size: 12.5px; min-width: 220px; max-width: 100%;">
                        <option value="">-- Tất cả Nghị quyết đang triển khai --</option>
                        @foreach($resolutionSummaries as $sOpt)
                            <option value="{{ $sOpt['resolution']->MaNghiQuyet }}" {{ $fkFilterId === (int) $sOpt['resolution']->MaNghiQuyet ? 'selected' : '' }}>
                                {{ $sOpt['resolution']->SoNghiQuyet }} (Tiến độ: {{ $sOpt['overall_progress'] }}%)
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div style="overflow-x: auto;">
                <table class="stu-table" style="width: 100%; font-size: 12.5px; margin: 0;">
                    <thead>
                        <tr style="background: var(--color-bg-subtle);">
                            <th style="padding: 9px 10px;">1. Nghị quyết (<code>NGHI_QUYET</code>)</th>
                            <th style="padding: 9px 10px;">2. Nhiệm vụ (<code>NHIEM_VU</code>)</th>
                            <th style="padding: 9px 10px;">3. Phân công (<code>PHAN_CONG_NHIEM_VU</code>)</th>
                            <th style="padding: 9px 10px;">4. Báo cáo mới nhất (<code>BAO_CAO</code>)</th>
                            <th style="padding: 9px 10px; text-align: right;">% Tiến độ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fkTraceSummaries as $fkSum)
                            @php $fkNq = $fkSum['resolution']; @endphp
                            @foreach($fkNq->nhiemVu as $fkNv)
                                @php
                                    $fkAssigns = $fkNv->phanCongNhiemVu ?? collect();
                                    $fkLead = $fkAssigns->first(fn ($pc) => \App\Support\RolePermissions::isLeadAssignment($pc))
                                        ?? $fkAssigns->first();
                                    $fkCoops = $fkAssigns->filter(fn ($pc) => $fkLead && (int) $pc->MaPhanCong !== (int) $fkLead->MaPhanCong);
                                    $fkLeadReports = $fkLead ? ($fkLead->baoCao ?? collect()) : $fkAssigns->flatMap(fn ($pc) => $pc->baoCao ?? collect());
                                    $fkValidReports = $fkLeadReports->filter(fn ($r) => ! in_array(mb_strtoupper(trim((string) $r->TrangThaiXacNhan), 'UTF-8'), ['REJECTED', 'REVISION_REQUIRED', 'YÊU CẦU BỔ SUNG', 'ĐÃ ẨN'], true));
                                    $fkLatestBc = $fkValidReports->sortByDesc('MaBaoCao')->first();
                                    $fkHasRejectedOnly = $fkValidReports->isEmpty() && $fkLeadReports->isNotEmpty();
                                    $fkSupportReportsCount = $fkCoops->flatMap(fn ($pc) => $pc->baoCao ?? collect())->count();
                                    $fkPct = $fkNv->currentProgress();
                                @endphp
                                <tr>
                                    <td style="padding: 9px 10px; vertical-align: top;">
                                        <a href="{{ route('resolutions.show', $fkNq->MaNghiQuyet) }}" style="font-weight: 700; color: var(--color-primary); text-decoration: none;">
                                            {{ $fkNq->SoNghiQuyet }}
                                        </a>
                                        <div style="font-size: 11px; color: var(--color-text-muted);">Mã NQ: #NQ-{{ $fkNq->MaNghiQuyet }} • TB: {{ $fkSum['overall_progress'] }}%</div>
                                    </td>
                                    <td style="padding: 9px 10px; vertical-align: top;">
                                        <a href="{{ route('tasks.show', $fkNv->MaNhiemVu) }}" style="font-weight: 700; color: var(--color-text-main); text-decoration: none;">
                                            #NV-{{ str_pad((string) $fkNv->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}
                                        </a>
                                        <div style="font-size: 12px; color: var(--color-text-secondary);">{{ \Illuminate\Support\Str::limit($fkNv->TenNhiemVu, 58) }}</div>
                                    </td>
                                    <td style="padding: 9px 10px; vertical-align: top;">
                                        @if($fkLead)
                                            <div>
                                                <span style="font-weight: 700; color: #0f766e;">#PC-{{ $fkLead->MaPhanCong }}</span>
                                                <span>— {{ $fkLead->donVi?->TenDonVi ?? 'Đơn vị' }}</span>
                                                <span style="font-size: 10.5px; font-weight: 700; background: #dcfce7; color: #166534; padding: 1px 6px; border-radius: 999px;">Chủ trì</span>
                                            </div>
                                        @else
                                            <span style="color: var(--color-text-muted);">Chưa phân công</span>
                                        @endif
                                        @if($fkCoops->isNotEmpty())
                                            <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 3px;">
                                                Phối hợp:
                                                @foreach($fkCoops as $cp)
                                                    <span>#PC-{{ $cp->MaPhanCong }} ({{ $cp->donVi?->TenDonVi }}){{ !$loop->last ? ',' : '' }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 9px 10px; vertical-align: top;">
                                        @if($fkLatestBc)
                                            <a href="{{ route('task-reports.show', $fkLatestBc->MaBaoCao) }}" style="font-weight: 700; color: #1d4ed8; text-decoration: none;">
                                                #BC-{{ $fkLatestBc->MaBaoCao }}
                                            </a>
                                            <span style="font-size: 11.5px; color: var(--color-text-secondary);">
                                                ({{ $fkLatestBc->NgayBaoCao ? \Carbon\Carbon::parse($fkLatestBc->NgayBaoCao)->format('d/m/Y') : 'N/A' }} • {{ (int) $fkLatestBc->TienDo }}%)
                                            </span>
                                            <div style="font-size: 11px; color: var(--color-text-muted);">{{ \Illuminate\Support\Str::limit($fkLatestBc->NoiDungTienDo ?: $fkLatestBc->NoiDung, 50) }}</div>
                                        @elseif($fkHasRejectedOnly)
                                            <span style="font-size: 11.5px; color: #b45309; font-style: italic;">Chưa có báo cáo hợp lệ (0% — đã từ chối/yêu cầu bổ sung)</span>
                                        @else
                                            <span style="font-size: 11.5px; color: var(--color-text-muted); font-style: italic;">Chưa phát sinh báo cáo (0%)</span>
                                        @endif
                                        @if($fkSupportReportsCount > 0)
                                            <div style="font-size: 10.5px; color: #475569; margin-top: 3px;">+ {{ $fkSupportReportsCount }} báo cáo hỗ trợ (Phối hợp)</div>
                                        @endif
                                    </td>
                                    <td style="padding: 9px 10px; text-align: right; vertical-align: top; white-space: nowrap;">
                                        <span style="font-size: 13.5px; font-weight: 800; color: {{ $fkPct >= 100 ? '#059669' : 'var(--color-primary)' }};">{{ $fkPct }}%</span>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 14px; color: var(--color-text-muted);">Chưa có nhiệm vụ cho Nghị quyết đã chọn.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Bộ lọc & Tìm kiếm --}}
    @php
        $selectedRes = $resolutions->firstWhere('MaNghiQuyet', (int) request('resolution_id'));
        $selectedResLabel = $selectedRes
            ? ($selectedRes->SoNghiQuyet . ' - ' . \Illuminate\Support\Str::limit($selectedRes->TrichYeu, 42))
            : '-- Tất cả Nghị quyết --';
    @endphp
    <div class="stu-card stu-mb-6" style="padding: 18px 22px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface); overflow: visible;">
        <form method="GET" action="{{ route('tasks.index') }}" class="stu-task-filter-form">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm nhiệm vụ</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" style="padding-left: 36px;" placeholder="Mã (#NV-001), tên, số nghị quyết...">
                </div>
            </div>
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Trạng thái</span>
                </label>
                <select name="status" class="stu-form-control">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="ASSIGNED" {{ request('status') === 'ASSIGNED' ? 'selected' : '' }}>Mới giao</option>
                    <option value="IN_PROGRESS" {{ request('status') === 'IN_PROGRESS' ? 'selected' : '' }}>Đang thực hiện</option>
                    <option value="SOON_DUE" {{ request('status') === 'SOON_DUE' ? 'selected' : '' }}>Sắp đến hạn (≤ 3 ngày)</option>
                    <option value="COMPLETED" {{ request('status') === 'COMPLETED' ? 'selected' : '' }}>Đã hoàn thành</option>
                    <option value="OVERDUE" {{ request('status') === 'OVERDUE' ? 'selected' : '' }}>Quá hạn</option>
                </select>
            </div>
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Nghị quyết căn cứ</span>
                </label>
                <div class="stu-custom-select" data-custom-select>
                    <input type="hidden" name="resolution_id" value="{{ request('resolution_id') }}" data-custom-select-input>
                    <button type="button" class="stu-form-control stu-custom-select-trigger" data-custom-select-trigger aria-expanded="false" aria-haspopup="listbox">
                        <span class="stu-custom-select-text" data-custom-select-label>{{ $selectedResLabel }}</span>
                        <svg class="stu-custom-select-chevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="stu-custom-select-menu" role="listbox">
                        <button type="button" class="stu-custom-select-option {{ !request('resolution_id') ? 'is-selected' : '' }}" data-value="" data-label="-- Tất cả Nghị quyết --">
                            <span class="stu-custom-select-opt-main">-- Tất cả Nghị quyết --</span>
                        </button>
                        @foreach($resolutions as $res)
                            <button type="button"
                                class="stu-custom-select-option {{ (string) request('resolution_id') === (string) $res->MaNghiQuyet ? 'is-selected' : '' }}"
                                data-value="{{ $res->MaNghiQuyet }}"
                                data-label="{{ $res->SoNghiQuyet }} - {{ \Illuminate\Support\Str::limit($res->TrichYeu, 42) }}">
                                <span class="stu-custom-select-opt-code">{{ $res->SoNghiQuyet }}</span>
                                <span class="stu-custom-select-opt-title">{{ $res->TrichYeu }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="stu-task-filter-actions">
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('tasks.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách Nhiệm vụ --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <x-bang-du-lieu>
                <x-slot:thead>
                    <tr>
                        <th style="width: 60px;">Mã</th>
                        <th>Nhiệm vụ &amp; Nghị quyết</th>
                        <th>Đơn vị Chủ trì &amp; Phối hợp</th>
                        <th>Thời hạn &amp; Tiến độ</th>
                        <th style="width: 155px;">Trạng thái / Cảnh báo</th>
                        <th style="width: 130px;" class="text-end">Thao tác</th>
                    </tr>
                </x-slot:thead>

                @forelse($tasks as $t)
                    @php
                        $lead = $t->phanCongNhiemVu->firstWhere('VaiTroThucHien', 'CHỦ TRÌ');
                        $coops = $t->phanCongNhiemVu->where('VaiTroThucHien', 'PHỐI HỢP');
                        $isCompleted = $t->isCompleted();
                        $isOverdue = $t->isOverdue();
                        $isDueSoon = $t->isDueSoon();
                        $progress = $t->currentProgress();
                        $alertInfo = $t->deadlineAlertInfo();
                    @endphp
                    <tr>
                        <td class="text-muted fw-semibold">#{{ $t->MaNhiemVu }}</td>
                        <td>
                            <div class="fw-bold text-dark">
                                <a href="{{ route('tasks.show', $t->MaNhiemVu) }}" class="text-decoration-none text-dark hover-primary">
                                    {{ $t->TenNhiemVu }}
                                </a>
                            </div>
                            @if($t->NoiDung)
                                <div class="small text-muted mt-1" style="line-height: 1.35;">
                                    {{ \Illuminate\Support\Str::limit($t->NoiDung, 85) }}
                                </div>
                            @endif
                            @if($t->nghiQuyet)
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-file-earmark-check me-1 text-primary"></i>
                                    <a href="{{ route('resolutions.show', $t->nghiQuyet->MaNghiQuyet) }}" class="text-decoration-none text-secondary">
                                        {{ $t->nghiQuyet->SoNghiQuyet }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($lead && $lead->donVi)
                                <div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        Chủ trì: {{ $lead->donVi->TenDonVi }}
                                    </span>
                                </div>
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-person me-1"></i>{{ $lead->TenNguoiPhuTrach ?: 'Chưa ghi nhận' }}
                                </div>
                            @else
                                <span class="text-muted fst-italic">Chưa chỉ định chủ trì</span>
                            @endif

                            @if($coops->isNotEmpty())
                                <div class="mt-1 small text-muted">
                                    <i class="bi bi-people me-1"></i>Phối hợp: {{ $coops->pluck('donVi.TenDonVi')->filter()->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="small">
                                <span class="text-muted">Giao:</span> {{ $t->NgayGiao ? \Carbon\Carbon::parse($t->NgayGiao)->format('d/m/Y') : '--' }}
                            </div>
                            <div class="small {{ $isOverdue ? 'text-danger fw-bold' : ($isDueSoon ? 'fw-bold' : 'text-dark') }}" style="{{ $isDueSoon ? 'color:#b45309;' : '' }}">
                                <span class="text-muted">Hạn:</span> {{ $t->NgayHoanThanh ? \Carbon\Carbon::parse($t->NgayHoanThanh)->format('d/m/Y') : '--' }}
                                @if($isOverdue)
                                    <i class="bi bi-exclamation-circle-fill text-danger ms-1" title="{{ $alertInfo['label'] }}"></i>
                                @elseif($isDueSoon)
                                    <i class="bi bi-hourglass-bottom ms-1" style="color:#d97706;" title="{{ $alertInfo['label'] }}"></i>
                                @endif
                            </div>
                            <div class="mt-1 d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 5px; max-width: 90px;">
                                    <div class="progress-bar {{ $isCompleted ? 'bg-success' : ($isOverdue ? 'bg-danger' : 'bg-primary') }}" style="width: {{ $progress }}%;"></div>
                                </div>
                                <span class="small fw-bold" style="font-size: 11px;">{{ $progress }}%</span>
                            </div>
                        </td>
                        <td>
                            @if($isCompleted)
                                @if($t->isCompletedLate())
                                    <span class="badge border" style="background:#fef3c7; color:#b45309; border-color:#fcd34d !important;">
                                        <i class="bi bi-check-circle-fill me-1"></i> Hoàn thành trễ hạn
                                    </span>
                                    @if(($lateDays = $t->completedLateDays()) > 0)
                                        <div class="small mt-1" style="color:#b45309; font-size: 11px;">Trễ {{ $lateDays }} ngày</div>
                                    @endif
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i> Hoàn tất
                                    </span>
                                @endif
                                @if($t->NgayXacNhanHoanThanh)
                                    <div class="small text-muted mt-1" style="font-size: 11px;">
                                        Xác nhận: {{ \Carbon\Carbon::parse($t->NgayXacNhanHoanThanh)->format('d/m/Y') }}
                                    </div>
                                @endif
                            @elseif($isOverdue)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-clock-history me-1"></i> {{ $alertInfo['label'] }}
                                </span>
                            @elseif($isDueSoon)
                                <span class="badge border" style="background:#fef3c7; color:#b45309; border-color:#fcd34d !important;">
                                    <i class="bi bi-alarm me-1"></i> {{ $alertInfo['label'] }}
                                </span>
                            @elseif($t->normalizedStatusKey() === 'IN_PROGRESS')
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                    <i class="bi bi-arrow-repeat me-1"></i> Đang thực hiện
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    <i class="bi bi-hourglass-split me-1"></i> Mới giao
                                </span>
                            @endif
                        </td>
                        <td class="col-actions text-end">
                            <div class="stu-table-actions-group">
                                <a href="{{ route('tasks.show', $t->MaNhiemVu) }}" class="stu-btn stu-btn-outline stu-btn-sm" title="Xem chi tiết & Tiến độ">
                                    <i class="bi bi-eye"></i>
                                    <span>Xem</span>
                                </a>
                                @if(! $isCompleted && \App\Support\RolePermissions::canUserSubmitTask(Auth::user(), $t))
                                    <a href="{{ route('tasks.show', ['id' => $t->MaNhiemVu, 'report' => 1]) }}" class="stu-btn stu-btn-primary stu-btn-sm" title="Nộp báo cáo tiến độ & Minh chứng">
                                        <i class="bi bi-cloud-upload"></i>
                                    </a>
                                @endif
                                @if(Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'ADMIN', 'RECTOR_OFFICE']))
                                    <a href="{{ route('tasks.edit', $t->MaNhiemVu) }}" class="stu-btn stu-btn-secondary stu-btn-sm" title="Chỉnh sửa phân công & thời hạn">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('tasks.destroy', $t->MaNhiemVu) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn nhiệm vụ #{{ $t->MaNhiemVu }} khỏi giao diện? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="stu-btn stu-btn-danger stu-btn-sm" title="Ẩn nhiệm vụ (Bảo toàn dữ liệu)">
                                            <i class="bi bi-eye-slash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard-x display-6 d-block mb-3 text-muted"></i>
                            Không tìm thấy nhiệm vụ nào phù hợp với điều kiện tìm kiếm.
                        </td>
                    </tr>
                @endforelse
            </x-bang-du-lieu>
        </div>

        <div class="stu-mt-6" style="width: 100%;">
        {{ $tasks->links() }}
    </div>
    </div>
</div>

<!-- MODAL FORM LƠ LỬNG: GIAO NHIỆM VỤ TỪ NGHỊ QUYẾT -->
<x-hop-thoai id="createTaskModal" title="Giao Nhiệm Vụ Từ Nghị Quyết" size="lg">
    <form method="POST" action="{{ route('tasks.store') }}" id="modalCreateTaskForm">
        @csrf

        @if ($errors->any())
            <x-canh-bao type="danger" :dismissible="true" class="stu-mb-4">
                <ul style="margin: 0; padding-left: 18px; font-size: 12.5px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-canh-bao>
        @endif

        {{-- 1. Căn cứ Nghị quyết --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Nghị quyết căn cứ ban hành <span style="color: var(--color-danger);">*</span>
            </label>
            <select name="MaNghiQuyet" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                <option value="">-- Chọn Nghị quyết căn cứ (đã tạo hoặc có sẵn) --</option>
                @foreach($resolutions as $res)
                    <option value="{{ $res->MaNghiQuyet }}" {{ old('MaNghiQuyet', request('resolution_id')) == $res->MaNghiQuyet ? 'selected' : '' }}>
                        {{ $res->SoNghiQuyet }} - {{ \Illuminate\Support\Str::limit($res->TrichYeu, 65) }} ({{ $res->TrangThai }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- 2. Tên nhiệm vụ --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Tên nhiệm vụ <span style="color: var(--color-danger);">*</span>
            </label>
            <input 
                type="text" 
                name="TenNhiemVu" 
                value="{{ old('TenNhiemVu') }}"
                class="stu-form-control" 
                placeholder="Ví dụ: Triển khai rà soát và nâng cấp hệ thống phần mềm quản lý..." 
                required
                style="height: 38px; font-size: 13px;"
            >
        </div>

        {{-- 3. Nội dung nhiệm vụ --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Nội dung nhiệm vụ <span style="color: var(--color-danger);">*</span>
            </label>
            <textarea 
                name="NoiDung" 
                rows="3" 
                class="stu-form-control @error('NoiDung') is-invalid @enderror" 
                placeholder="Yêu cầu kết quả đầu ra, các mốc thời gian cụ thể..."
                required
                style="font-size: 13px;"
            >{{ old('NoiDung') }}</textarea>
        </div>

        {{-- 4. Ngày giao & Ngày hoàn thành --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                    Ngày giao <span style="color: var(--color-danger);">*</span>
                </label>
                <input 
                    type="date" 
                    name="NgayGiao" 
                    value="{{ old('NgayGiao', date('Y-m-d')) }}"
                    class="stu-form-control" 
                    required
                    style="height: 38px; font-size: 13px;"
                >
            </div>

            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                    Ngày hoàn thành (Hạn chót) <span style="color: var(--color-danger);">*</span>
                </label>
                <input 
                    type="date" 
                    name="NgayHoanThanh" 
                    value="{{ old('NgayHoanThanh') }}"
                    class="stu-form-control" 
                    required
                    style="height: 38px; font-size: 13px;"
                >
            </div>
        </div>

        {{-- 5. Trạng thái nhiệm vụ --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Trạng thái
            </label>
            <select name="TrangThai" class="stu-form-control" style="height: 38px; font-size: 13px;">
                <option value="ASSIGNED" {{ old('TrangThai', 'ASSIGNED') === 'ASSIGNED' ? 'selected' : '' }}>Chưa thực hiện</option>
                <option value="IN_PROGRESS" {{ old('TrangThai') === 'IN_PROGRESS' ? 'selected' : '' }}>Đang thực hiện</option>
                <option value="COMPLETED" {{ old('TrangThai') === 'COMPLETED' ? 'selected' : '' }}>Đã hoàn thành</option>
            </select>
        </div>

        {{-- Ghi chú chuẩn lược đồ quan hệ --}}
        <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 9px 12px; margin-bottom: 6px; font-size: 12px; color: var(--color-text-secondary);">
            <strong>Phân công Đơn vị thực hiện:</strong> Sau khi lưu nhiệm vụ, vào biểu mẫu <strong>Phân công nhiệm vụ (<code>PHAN_CONG_NHIEM_VU</code>)</strong> để gán Đơn vị Chủ trì / Phối hợp và Tên người phụ trách.
        </div>

        <!-- Footer buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--color-border);">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>
                <span>Hủy bỏ</span>
            </button>
            <button type="submit" class="stu-btn stu-btn-primary" style="font-weight: 600;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>Xác nhận giao nhiệm vụ</span>
            </button>
        </div>
    </form>
</x-hop-thoai>

        @if(Auth::user() && in_array(Auth::user()->role, ['CHAIR', 'SECRETARY', 'ADMIN', 'RECTOR_OFFICE']))
            <!-- MODAL FORM PHÂN CÔNG NHIỆM VỤ RIÊNG (BẢNG phan_cong_nhiem_vu) -->
            <x-hop-thoai id="assignUnitModal" title="Phân Công Đơn Vị Thực Hiện Nhiệm Vụ" size="md">
                <form method="POST" action="{{ route('tasks.assignments.store') }}">
                    @csrf
                    <div class="stu-form-group" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Chọn Nhiệm vụ (Bảng NHIEM_VU) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="MaNhiemVu" id="modalAssignTaskSelect" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                            <option value="">-- Chọn nhiệm vụ chưa hoàn thành --</option>
                            @foreach(($allScopedTasks ?? $tasks)->reject(fn ($t) => $t->isCompleted()) as $tItem)
                                @php
                                    $modalTaskLead = $tItem->phanCongNhiemVu->first(fn ($a) => \App\Support\RolePermissions::isLeadAssignment($a));
                                    $modalTaskHasLead = (bool) $modalTaskLead;
                                    $modalTaskLeadDeptId = $modalTaskLead ? (int) $modalTaskLead->MaDonVi : '';
                                    $modalTaskAssignedDeptIds = $tItem->phanCongNhiemVu->pluck('MaDonVi')->map(fn ($v) => (int) $v)->unique()->values()->all();
                                @endphp
                                <option value="{{ $tItem->MaNhiemVu }}"
                                    data-has-lead="{{ $modalTaskHasLead ? '1' : '0' }}"
                                    data-lead-dept-id="{{ $modalTaskLeadDeptId }}"
                                    data-assigned-dept-ids="{{ implode(',', $modalTaskAssignedDeptIds) }}"
                                    title="#NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ $tItem->TenNhiemVu }}">
                                    #NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ \Illuminate\Support\Str::limit($tItem->TenNhiemVu, 45) }}{{ $modalTaskHasLead ? ' [Đã có Chủ trì]' : ' [Chưa có Chủ trì]' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Chọn Đơn vị thực hiện (Bảng DON_VI) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="MaDonVi" id="modalAssignDeptSelect" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                            <option value="">-- Chọn đơn vị --</option>
                            @foreach(($assignableDepartments ?? $departments) as $dept)
                                <option value="{{ $dept->MaDonVi }}">
                                    {{ $dept->TenDonVi }}{{ ! empty($dept->reporting_role_label) ? ' (' . $dept->reporting_role_label . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div id="modalAssignDeptHint" style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: none;"></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                                Vai trò thực hiện <span style="color: var(--color-danger);">*</span>
                            </label>
                            <select name="VaiTroThucHien" id="modalAssignRoleSelect" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                                <option value="Đơn vị chủ trì">Chủ trì (chịu trách nhiệm %)</option>
                                <option value="Đơn vị phối hợp">Phối hợp (hỗ trợ minh chứng)</option>
                            </select>
                        </div>

                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                                Trạng thái thực hiện
                            </label>
                            <select name="TrangThaiThucHien" class="stu-form-control" style="height: 38px; font-size: 13px;">
                                <option value="Chưa thực hiện">Chưa thực hiện</option>
                                <option value="Đang thực hiện">Đang thực hiện</option>
                                <option value="Hoàn tất">Hoàn tất</option>
                            </select>
                        </div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 16px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Tên người phụ trách <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input type="text" name="TenNguoiPhuTrach" required class="stu-form-control" placeholder="Họ tên cán bộ phụ trách..." style="height: 38px; font-size: 13px;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid var(--color-border);">
                        <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                        <button type="submit" class="stu-btn stu-btn-primary">Lưu phân công</button>
                    </div>
                </form>
            </x-hop-thoai>
        @endif

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if(request('create') || $errors->any())
                    window.STUModal?.open('createTaskModal');
                @endif
                const mTaskSel = document.getElementById('modalAssignTaskSelect');
                const mDeptSel = document.getElementById('modalAssignDeptSelect');
                const mRoleSel = document.getElementById('modalAssignRoleSelect');
                const mDeptHint = document.getElementById('modalAssignDeptHint');
                if (mTaskSel && mDeptSel && mRoleSel) {
                    const masterModalDepts = Array.from(mDeptSel.options).map((o) => ({
                        value: o.value,
                        text: o.textContent,
                        title: o.getAttribute('title') || ''
                    }));

                    function filterModalAssignDepts(autoSelectRole) {
                        const opt = mTaskSel.options[mTaskSel.selectedIndex];
                        const hasTask = !!(opt && opt.value !== '');
                        if (autoSelectRole && hasTask) {
                            mRoleSel.value = opt.getAttribute('data-has-lead') === '1' ? 'Đơn vị phối hợp' : 'Đơn vị chủ trì';
                        }

                        const leadDeptId = hasTask ? (opt.getAttribute('data-lead-dept-id') || '').trim() : '';
                        const assignedIds = hasTask
                            ? (opt.getAttribute('data-assigned-dept-ids') || '').split(',').map((s) => s.trim()).filter(Boolean)
                            : [];
                        const isCoop = mRoleSel.value === 'Đơn vị phối hợp';
                        const excludedIds = hasTask
                            ? (isCoop ? new Set(assignedIds) : new Set(leadDeptId ? [leadDeptId] : []))
                            : new Set();
                        const prevVal = mDeptSel.value;

                        mDeptSel.innerHTML = '';
                        let availableCount = 0;
                        let hiddenCount = 0;

                        masterModalDepts.forEach((item) => {
                            if (item.value !== '' && excludedIds.has(item.value)) {
                                hiddenCount++;
                                return;
                            }
                            const o = document.createElement('option');
                            o.value = item.value;
                            o.textContent = item.text;
                            if (item.title) o.setAttribute('title', item.title);
                            if (item.value !== '') availableCount++;
                            mDeptSel.appendChild(o);
                        });

                        mDeptSel.value = (prevVal && !excludedIds.has(prevVal)) ? prevVal : '';

                        if (mDeptHint) {
                            if (hasTask && availableCount === 0) {
                                mDeptHint.style.display = 'block';
                                mDeptHint.style.color = '#b45309';
                                mDeptHint.textContent = isCoop
                                    ? 'Tất cả đơn vị có thể báo cáo đều đã được phân công cho nhiệm vụ này.'
                                    : 'Không còn đơn vị khả dụng khác để thay thế Đơn vị chủ trì.';
                            } else if (hasTask && hiddenCount > 0) {
                                mDeptHint.style.display = 'block';
                                mDeptHint.style.color = 'var(--color-text-muted)';
                                mDeptHint.textContent = isCoop
                                    ? 'Đã ẩn các đơn vị đã được phân công trong nhiệm vụ này (gồm Đơn vị chủ trì) để tránh trùng lặp.'
                                    : 'Đã ẩn Đơn vị chủ trì hiện tại; chọn một đơn vị khác nếu muốn chuyển vai trò chủ trì.';
                            } else {
                                mDeptHint.style.display = 'none';
                            }
                        }
                    }

                    mTaskSel.addEventListener('change', function () { filterModalAssignDepts(true); });
                    mRoleSel.addEventListener('change', function () { filterModalAssignDepts(false); });
                    filterModalAssignDepts(false);
                }
            });
        </script>
@endsection
