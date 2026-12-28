{{--
  Partial Cảnh báo nhiệm vụ quá hạn / sắp đến hạn (thu gọn mặc định, bấm "Xem danh sách" để mở rộng giống Phiên họp).
  Dùng tại Trang Danh sách Theo dõi thực hiện Nghị quyết (/tasks).
--}}
@php
    $overdueCollection = collect($overdueTasksList ?? []);
    $dueSoonCollection = collect($dueSoonTasksList ?? []);
    $alertTasks = $overdueCollection->concat($dueSoonCollection)->values();
    $hasOverdue = $overdueCollection->isNotEmpty();
    $totalAlertCount = $alertTasks->count();
@endphp

@if($totalAlertCount > 0)
    @once
        <style>
            .stu-task-alert {
                margin-bottom: 20px;
                border-radius: 12px;
                border: 1px solid #fecaca;
                border-left: 4px solid #dc2626;
                background: #fef2f2;
                overflow: hidden;
            }
            .stu-task-alert--warning {
                border-color: #fde68a;
                border-left-color: #d97706;
                background: #fffbeb;
            }
            .stu-task-alert__summary {
                list-style: none;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 11px 16px;
                user-select: none;
                transition: background 0.15s ease;
            }
            .stu-task-alert__summary::-webkit-details-marker {
                display: none;
            }
            .stu-task-alert__summary:hover {
                background: #fee2e2;
            }
            .stu-task-alert--warning .stu-task-alert__summary:hover {
                background: #fef3c7;
            }
            .stu-task-alert__left {
                display: flex;
                align-items: center;
                gap: 10px;
                min-width: 0;
                flex: 1;
            }
            .stu-task-alert__icon {
                width: 30px;
                height: 30px;
                border-radius: 50%;
                background: #fee2e2;
                color: #dc2626;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                font-size: 14px;
            }
            .stu-task-alert--warning .stu-task-alert__icon {
                background: #fef3c7;
                color: #d97706;
            }
            .stu-task-alert__title-wrap {
                min-width: 0;
            }
            .stu-task-alert__title {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                font-size: 13px;
                font-weight: 800;
                color: #991b1b;
                line-height: 1.35;
            }
            .stu-task-alert--warning .stu-task-alert__title {
                color: #92400e;
            }
            .stu-task-alert__count {
                display: inline-flex;
                align-items: center;
                padding: 1px 8px;
                border-radius: 999px;
                background: #dc2626;
                color: #ffffff;
                font-size: 11px;
                font-weight: 700;
                white-space: nowrap;
            }
            .stu-task-alert--warning .stu-task-alert__count {
                background: #d97706;
            }
            .stu-task-alert__hint {
                font-size: 12px;
                color: #7f1d1d;
                margin-top: 1px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .stu-task-alert--warning .stu-task-alert__hint {
                color: #78350f;
            }
            .stu-task-alert__actions {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-shrink: 0;
            }
            .stu-task-alert__toggle {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                padding: 5px 11px;
                border-radius: 8px;
                border: 1px solid #fca5a5;
                background: #ffffff;
                color: #b91c1c;
                font-size: 12px;
                font-weight: 700;
                white-space: nowrap;
                transition: all 0.15s ease;
            }
            .stu-task-alert--warning .stu-task-alert__toggle {
                border-color: #fcd34d;
                color: #b45309;
            }
            .stu-task-alert__summary:hover .stu-task-alert__toggle {
                border-color: #dc2626;
                color: #991b1b;
            }
            .stu-task-alert--warning .stu-task-alert__summary:hover .stu-task-alert__toggle {
                border-color: #d97706;
                color: #92400e;
            }
            .stu-task-alert__chevron {
                display: inline-block;
                transition: transform 0.2s ease;
                font-size: 11px;
            }
            .stu-task-alert[open] .stu-task-alert__chevron {
                transform: rotate(180deg);
            }
            .stu-task-alert__label-open {
                display: none;
            }
            .stu-task-alert[open] .stu-task-alert__label-closed {
                display: none;
            }
            .stu-task-alert[open] .stu-task-alert__label-open {
                display: inline;
            }
            .stu-task-alert__body {
                padding: 0 16px 12px 16px;
                border-top: 1px dashed #fecaca;
                background: #fef2f2;
            }
            .stu-task-alert--warning .stu-task-alert__body {
                border-top-color: #fde68a;
                background: #fffbeb;
            }
            .stu-task-alert__grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
                gap: 8px;
                margin-top: 10px;
                max-height: 240px;
                overflow-y: auto;
                padding-right: 4px;
            }
            .stu-task-alert__item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 8px 11px;
                border-radius: 8px;
                background: #ffffff;
                border: 1px solid #fecaca;
                min-width: 0;
                transition: border-color 0.15s ease, box-shadow 0.15s ease;
            }
            .stu-task-alert__item--warning {
                border-color: #fde68a;
            }
            .stu-task-alert__item:hover {
                border-color: #f87171;
                box-shadow: 0 1px 4px rgba(220, 38, 38, 0.08);
            }
            .stu-task-alert__item--warning:hover {
                border-color: #f59e0b;
                box-shadow: 0 1px 4px rgba(217, 119, 6, 0.08);
            }
            .stu-task-alert__meta {
                min-width: 0;
                flex: 1;
            }
            .stu-task-alert__name {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 12.5px;
                font-weight: 700;
                color: #1e293b;
                min-width: 0;
            }
            .stu-task-alert__id {
                color: #dc2626;
                font-weight: 800;
                flex-shrink: 0;
            }
            .stu-task-alert__id--warning {
                color: #d97706;
            }
            .stu-task-alert__text {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .stu-task-alert__sub {
                font-size: 11px;
                color: #64748b;
                margin-top: 2px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .stu-task-alert__btn {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 4px 9px;
                border-radius: 6px;
                background: #dc2626;
                color: #ffffff !important;
                font-size: 11.5px;
                font-weight: 600;
                text-decoration: none;
                white-space: nowrap;
                flex-shrink: 0;
                transition: background 0.15s ease;
            }
            .stu-task-alert__btn:hover {
                background: #b91c1c;
            }
            .stu-task-alert__btn--warning {
                background: #d97706;
            }
            .stu-task-alert__btn--warning:hover {
                background: #b45309;
            }
            @media (max-width: 768px) {
                .stu-task-alert__summary {
                    flex-wrap: wrap;
                }
                .stu-task-alert__hint {
                    white-space: normal;
                }
                .stu-task-alert__grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    @endonce

    <details class="stu-task-alert {{ $hasOverdue ? '' : 'stu-task-alert--warning' }}">
        <summary class="stu-task-alert__summary">
            <div class="stu-task-alert__left">
                <span class="stu-task-alert__icon" aria-hidden="true">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </span>
                <div class="stu-task-alert__title-wrap">
                    <div class="stu-task-alert__title">
                        <span>Cảnh báo thời hạn thực hiện nhiệm vụ</span>
                        @if($overdueCollection->isNotEmpty())
                            <span class="stu-task-alert__count">{{ $overdueCollection->count() }} quá hạn</span>
                        @endif
                        @if($dueSoonCollection->isNotEmpty())
                            <span class="stu-task-alert__count" style="background: #d97706;">{{ $dueSoonCollection->count() }} sắp đến hạn</span>
                        @endif
                    </div>
                    <div class="stu-task-alert__hint">
                        @if($overdueCollection->isNotEmpty())
                            Có {{ $overdueCollection->count() }} nhiệm vụ đã quá hạn.
                        @endif
                        @if($dueSoonCollection->isNotEmpty())
                            Có {{ $dueSoonCollection->count() }} nhiệm vụ sắp đến hạn trong {{ \App\Models\NhiemVu::DUE_SOON_DAYS }} ngày tới.
                        @endif
                        Bấm để xem danh sách và xử lý từng nhiệm vụ.
                    </div>
                </div>
            </div>
            <div class="stu-task-alert__actions">
                <span class="stu-task-alert__toggle">
                    <span class="stu-task-alert__label-closed">Xem danh sách</span>
                    <span class="stu-task-alert__label-open">Thu gọn</span>
                    <i class="bi bi-chevron-down stu-task-alert__chevron" aria-hidden="true"></i>
                </span>
            </div>
        </summary>
        <div class="stu-task-alert__body">
            <div class="stu-task-alert__grid">
                @foreach($alertTasks as $at)
                    @php
                        $atInfo = $at->deadlineAlertInfo();
                        $isAtOverdue = ($atInfo['level'] ?? '') === 'overdue';
                        $atLead = $at->phanCongNhiemVu->first(fn ($pc) => \App\Support\RolePermissions::isLeadAssignment($pc))
                            ?: $at->phanCongNhiemVu->first();
                        $atUnit = $atLead?->donVi?->TenDonVi ?? 'Chưa phân công';
                        $atCode = '#NV-' . str_pad((string) $at->MaNhiemVu, 3, '0', STR_PAD_LEFT);
                    @endphp
                    <div class="stu-task-alert__item {{ $isAtOverdue ? '' : 'stu-task-alert__item--warning' }}">
                        <div class="stu-task-alert__meta">
                            <div class="stu-task-alert__name" title="{{ $atCode }} — {{ $at->TenNhiemVu }}">
                                <span class="stu-task-alert__id {{ $isAtOverdue ? '' : 'stu-task-alert__id--warning' }}">{{ $atCode }}</span>
                                <span class="stu-task-alert__text">{{ $at->TenNhiemVu }}</span>
                            </div>
                            <div class="stu-task-alert__sub">
                                Hạn: {{ $at->NgayHoanThanh ? date('d/m/Y', strtotime($at->NgayHoanThanh)) : '--' }} · {{ $atInfo['label'] }} · {{ $atUnit }}
                            </div>
                        </div>
                        <a href="{{ route('tasks.show', $at->MaNhiemVu) }}" class="stu-task-alert__btn {{ $isAtOverdue ? '' : 'stu-task-alert__btn--warning' }}">
                            <span>Xem chi tiết</span>
                            <i class="bi bi-arrow-right-short" aria-hidden="true" style="font-size: 14px; line-height: 1;"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </details>
@endif
