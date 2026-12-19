{{--
  Partial Cảnh báo phiên họp đã quá ngày nhưng chưa kết thúc (thu gọn mặc định để không chiếm màn hình).
  Dùng chung tại Trang Danh sách Phiên họp (/meetings) và Bảng điều hành (/dashboard).
--}}
@if(isset($meetings) && $meetings->isNotEmpty())
    @once
        <style>
            .stu-overdue-alert {
                margin-bottom: 16px;
                border-radius: 12px;
                border: 1px solid #fecaca;
                border-left: 4px solid #dc2626;
                background: #fef2f2;
                overflow: hidden;
            }
            .stu-overdue-alert__summary {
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
            .stu-overdue-alert__summary::-webkit-details-marker {
                display: none;
            }
            .stu-overdue-alert__summary:hover {
                background: #fee2e2;
            }
            .stu-overdue-alert__left {
                display: flex;
                align-items: center;
                gap: 10px;
                min-width: 0;
                flex: 1;
            }
            .stu-overdue-alert__icon {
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
            .stu-overdue-alert__title-wrap {
                min-width: 0;
            }
            .stu-overdue-alert__title {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                font-size: 13px;
                font-weight: 800;
                color: #991b1b;
                line-height: 1.35;
            }
            .stu-overdue-alert__count {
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
            .stu-overdue-alert__hint {
                font-size: 12px;
                color: #7f1d1d;
                margin-top: 1px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .stu-overdue-alert__actions {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-shrink: 0;
            }
            .stu-overdue-alert__toggle {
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
            .stu-overdue-alert__summary:hover .stu-overdue-alert__toggle {
                border-color: #dc2626;
                color: #991b1b;
            }
            .stu-overdue-alert__chevron {
                display: inline-block;
                transition: transform 0.2s ease;
                font-size: 11px;
            }
            .stu-overdue-alert[open] .stu-overdue-alert__chevron {
                transform: rotate(180deg);
            }
            .stu-overdue-alert__label-open {
                display: none;
            }
            .stu-overdue-alert[open] .stu-overdue-alert__label-closed {
                display: none;
            }
            .stu-overdue-alert[open] .stu-overdue-alert__label-open {
                display: inline;
            }
            .stu-overdue-alert__body {
                padding: 0 16px 12px 16px;
                border-top: 1px dashed #fecaca;
                background: #fef2f2;
            }
            .stu-overdue-alert__grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
                gap: 8px;
                margin-top: 10px;
                max-height: 224px;
                overflow-y: auto;
                padding-right: 4px;
            }
            .stu-overdue-alert__item {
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
            .stu-overdue-alert__item:hover {
                border-color: #f87171;
                box-shadow: 0 1px 4px rgba(220, 38, 38, 0.08);
            }
            .stu-overdue-alert__meta {
                min-width: 0;
                flex: 1;
            }
            .stu-overdue-alert__name {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 12.5px;
                font-weight: 700;
                color: #1e293b;
                min-width: 0;
            }
            .stu-overdue-alert__id {
                color: #dc2626;
                font-weight: 800;
                flex-shrink: 0;
            }
            .stu-overdue-alert__text {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .stu-overdue-alert__sub {
                font-size: 11px;
                color: #64748b;
                margin-top: 2px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .stu-overdue-alert__btn {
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
            .stu-overdue-alert__btn:hover {
                background: #b91c1c;
            }
            @media (max-width: 768px) {
                .stu-overdue-alert__summary {
                    flex-wrap: wrap;
                }
                .stu-overdue-alert__hint {
                    white-space: normal;
                }
                .stu-overdue-alert__grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    @endonce

    <details class="stu-overdue-alert">
        <summary class="stu-overdue-alert__summary">
            <div class="stu-overdue-alert__left">
                <span class="stu-overdue-alert__icon" aria-hidden="true">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </span>
                <div class="stu-overdue-alert__title-wrap">
                    <div class="stu-overdue-alert__title">
                        <span>Cảnh báo phiên họp đã quá ngày nhưng chưa kết thúc</span>
                        <span class="stu-overdue-alert__count">{{ $meetings->count() }} phiên</span>
                    </div>
                    <div class="stu-overdue-alert__hint">
                        Chưa chốt thời gian kết thúc nên chưa thể ban hành Nghị quyết. Bấm để xem và kết thúc từng phiên.
                    </div>
                </div>
            </div>
            <div class="stu-overdue-alert__actions">
                <span class="stu-overdue-alert__toggle">
                    <span class="stu-overdue-alert__label-closed">Xem danh sách</span>
                    <span class="stu-overdue-alert__label-open">Thu gọn</span>
                    <i class="bi bi-chevron-down stu-overdue-alert__chevron" aria-hidden="true"></i>
                </span>
            </div>
        </summary>
        <div class="stu-overdue-alert__body">
            <div class="stu-overdue-alert__grid">
                @foreach($meetings as $om)
                    <div class="stu-overdue-alert__item">
                        <div class="stu-overdue-alert__meta">
                            <div class="stu-overdue-alert__name" title="#{{ $om->MaPhienHop }} — {{ $om->TenPhienHop }}">
                                <span class="stu-overdue-alert__id">#{{ $om->MaPhienHop }}</span>
                                <span class="stu-overdue-alert__text">{{ $om->TenPhienHop }}</span>
                            </div>
                            <div class="stu-overdue-alert__sub">
                                {{ $om->NgayHop ? date('d/m/Y', strtotime($om->NgayHop)) : '--' }} · {{ $om->TrangThai }}
                            </div>
                        </div>
                        <a href="{{ route('meetings.show', $om->MaPhienHop) }}" class="stu-overdue-alert__btn">
                            <span>Kết thúc</span>
                            <i class="bi bi-arrow-right-short" aria-hidden="true" style="font-size: 14px; line-height: 1;"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </details>
@endif
