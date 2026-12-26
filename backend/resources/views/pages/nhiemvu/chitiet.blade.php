{{--
  Trang Chi tiết Nhiệm vụ & Lịch sử Báo cáo Tiến độ (GET /tasks/{id} — NhiemVuWebController@show).
  Công dụng: Hiển thị đơn vị Chủ trì/Phối hợp, % tiến độ hiện tại (`currentProgress()`), cảnh báo Quá hạn / Hoàn thành trễ hạn,
  nút Nộp báo cáo tiến độ (chỉ cho Đơn vị chủ trì `EXECUTING_UNIT`) và lịch sử phê duyệt báo cáo.
--}}
@extends('layouts.chinh')

@section('title', 'Chi tiết Nhiệm vụ #' . $task->MaNhiemVu . ' - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    {{-- Header & Breadcrumb --}}
    <x-thanh-dieu-huong :items="[
        'Quản lý Nhiệm vụ' => route('tasks.index'),
        '#' . $task->MaNhiemVu => null
    ]" />

    @php
        $isCompleted = $task->isCompleted();
        $isOverdue = $task->isOverdue();
        $isDueSoon = $task->isDueSoon();
        $alertInfo = $deadlineAlert ?? $task->deadlineAlertInfo();
        $leadAssignment = $task->phanCongNhiemVu->first(fn ($pc) => in_array(mb_strtoupper(trim((string) $pc->VaiTroThucHien), 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true))
            ?: $task->phanCongNhiemVu->first();
        $coopAssignments = $task->phanCongNhiemVu->filter(fn ($pc) => in_array(mb_strtoupper(trim((string) $pc->VaiTroThucHien), 'UTF-8'), ['PHỐI HỢP', 'ĐƠN VỊ PHỐI HỢP'], true));
        $coopDeptIds = $coopAssignments->pluck('MaDonVi')->map(fn ($v) => (int) $v)->all();
        $isReviewer = Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'VICE_CHAIR', 'ADMIN']);
        $canEditTask = Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'ADMIN', 'RECTOR_OFFICE']);
        $canCompleteTask = Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'ADMIN']);
        $submittableAssignments = $task->phanCongNhiemVu
            ->filter(fn ($pc) => \App\Support\RolePermissions::canUserSubmitAssignment(Auth::user(), $pc))
            ->values();
        $canSubmitProgress = $submittableAssignments->isNotEmpty();
    @endphp

    {{-- Page Header --}}
    <div class="stu-page-header stu-flex stu-items-start stu-justify-between stu-mb-6" style="gap: 16px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 300px;">
            <div class="stu-flex stu-items-center stu-gap-2 stu-mb-2">
                <span style="font-weight: 800; color: var(--color-primary); font-size: 13px; background: rgba(0, 43, 91, 0.08); padding: 3px 10px; border-radius: var(--radius-sm); letter-spacing: 0.5px;">
                    #NV-{{ str_pad($task->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}
                </span>
                <x-nhan-trang-thai :status="$isCompleted ? 'Đã hoàn thành' : $task->normalizedStatusKey()" />
                @if($task->isCompletedLate())
                    <span class="stu-badge stu-badge-warning" style="font-size: 11px; padding: 2px 8px;">
                        <i class="bi bi-exclamation-triangle me-1"></i> {{ $alertInfo['label'] ?? 'Hoàn thành trễ hạn' }}
                    </span>
                @elseif($isOverdue)
                    <span class="stu-badge stu-badge-danger" style="font-size: 11px; padding: 2px 8px;">
                        <i class="bi bi-clock-history me-1"></i> {{ $alertInfo['label'] }}
                    </span>
                @elseif($isDueSoon)
                    <span class="stu-badge stu-badge-warning" style="font-size: 11px; padding: 2px 8px;">
                        <i class="bi bi-alarm me-1"></i> {{ $alertInfo['label'] }}
                    </span>
                @endif
            </div>

            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0; line-height: 1.35;">
                {{ $task->TenNhiemVu }}
            </h1>

            <div style="font-size: 13px; color: var(--color-text-muted); margin-top: 8px; display: flex; align-items: center; gap: 18px; flex-wrap: wrap;">
                @if($task->nghiQuyet)
                    <span>
                        <i class="bi bi-file-earmark-check text-primary me-1"></i>
                        <strong>Nghị quyết căn cứ:</strong> 
                        <a href="{{ route('resolutions.show', $task->nghiQuyet->MaNghiQuyet) }}" style="color: var(--color-primary); font-weight: 600; text-decoration: none;">
                            {{ $task->nghiQuyet->SoNghiQuyet }}
                        </a>
                    </span>
                @endif
                <span>
                    <i class="bi bi-calendar-event me-1"></i>
                    <strong>Ngày giao:</strong> {{ $task->NgayGiao ? \Carbon\Carbon::parse($task->NgayGiao)->format('d/m/Y') : '--' }}
                </span>
                <span>
                    <i class="bi bi-calendar-check me-1 {{ $isOverdue ? 'text-danger' : '' }}"></i>
                    <strong>Hạn hoàn thành:</strong> 
                    <span class="{{ $isOverdue ? 'text-danger fw-bold' : '' }}">
                        {{ $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('d/m/Y') : '--' }}
                    </span>
                </span>
                @if($task->NgayXacNhanHoanThanh)
                    <span style="color: var(--color-success);">
                        <i class="bi bi-patch-check-fill me-1"></i>
                        <strong>Xác nhận hoàn thành:</strong>
                        {{ \Carbon\Carbon::parse($task->NgayXacNhanHoanThanh)->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Thanh nút thao tác --}}
        <div class="stu-flex stu-items-center stu-gap-2" style="flex-wrap: wrap;">
            @if(! $isCompleted && $canSubmitProgress)
                <button type="button" class="stu-btn stu-btn-primary" style="height: 38px;" data-modal-open="createTaskReportModal">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Nộp báo cáo tiến độ</span>
                </button>
            @endif

            @if(! $isCompleted && $canCompleteTask)
                <button type="button" class="stu-btn stu-btn-success" style="height: 38px; font-weight: 600;" data-modal-open="completeTaskModal">
                    <i class="bi bi-check2-circle"></i>
                    <span>Xác nhận hoàn thành</span>
                </button>
            @endif

            @if(! $isCompleted && $canEditTask)
                <button type="button" class="stu-btn stu-btn-outline" style="height: 38px;" data-modal-open="assignTaskUnitModal">
                    <i class="bi bi-diagram-3"></i>
                    <span>Phân công nhiệm vụ</span>
                </button>
            @endif

            @if($canEditTask)
                <button type="button" class="stu-btn stu-btn-secondary" style="height: 38px;" data-modal-open="editTaskModal">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Chỉnh sửa</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Banner cảnh báo Sắp đến hạn / Quá hạn --}}
    @if($isOverdue || $isDueSoon)
        <div class="stu-card stu-mb-6" style="padding: 14px 20px; border-radius: 10px; border: 1px solid {{ $isOverdue ? '#fecaca' : '#fde68a' }}; background: {{ $isOverdue ? '#fef2f2' : '#fffbeb' }}; color: {{ $isOverdue ? '#991b1b' : '#92400e' }}; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 10px; font-size: 13px;">
                <i class="bi {{ $isOverdue ? 'bi-exclamation-octagon-fill text-danger' : 'bi-alarm-fill' }}" style="font-size: 18px; {{ $isDueSoon ? 'color:#d97706;' : '' }}"></i>
                <span>
                    <strong>{{ $isOverdue ? 'Cảnh báo quá hạn:' : 'Cảnh báo sắp đến hạn:' }}</strong>
                    Nhiệm vụ này đang ở trạng thái <strong>{{ $alertInfo['label'] }}</strong> (Hạn hoàn thành: {{ $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('d/m/Y') : '--' }}).
                </span>
            </div>
            @if(! $isCompleted && $canSubmitProgress)
                <button type="button" class="stu-btn stu-btn-sm {{ $isOverdue ? 'stu-btn-danger' : 'stu-btn-outline' }}" data-modal-open="createTaskReportModal">
                    Cập nhật tiến độ ngay
                </button>
            @endif
        </div>
    @endif

    {{-- Main Grid Layout: 2 cột (Trái 2fr, Phải 1fr, xếp 1 cột dưới 960px) --}}
    <div class="stu-detail-grid-2-1">
        {{-- CỘT TRÁI (2fr): Tiến độ, Chi tiết nhiệm vụ, Nhật ký báo cáo --}}
        <div style="min-width: 0;">
            {{-- Card 1: Tiến độ thực hiện hiện tại --}}
            <div class="stu-card stu-mb-6" style="padding: 22px 24px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 32px; height: 32px; border-radius: 8px; background: rgba(0, 43, 91, 0.08); display: flex; align-items: center; justify-content: center; color: var(--color-primary);">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        </span>
                        <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0;">
                            Tiến độ thực hiện hiện tại
                        </h3>
                    </div>
                    <div style="font-size: 24px; font-weight: 800; color: {{ $currentProgress >= 100 ? 'var(--color-success)' : 'var(--color-primary)' }};">
                        {{ $currentProgress }}%
                    </div>
                </div>

                {{-- Thanh tiến độ chuẩn phong cách STU --}}
                <div style="width: 100%; height: 12px; background: #E2E8F0; border-radius: 999px; overflow: hidden; position: relative; margin-bottom: 10px;">
                    <div style="width: {{ $currentProgress }}%; height: 100%; border-radius: 999px; background: {{ $currentProgress >= 100 ? 'var(--color-success)' : 'linear-gradient(90deg, #002B5B 0%, #0056B3 100%)' }}; transition: width 0.4s ease;"></div>
                </div>

                <div style="display: flex; justify-content: space-between; font-size: 12px; color: var(--color-text-muted);">
                    <span>0% (Khởi đầu)</span>
                    <span style="color: var(--color-text-main); font-weight: 600;">50% (Đang triển khai)</span>
                    <span>100% (Nghiệm thu / Hoàn tất)</span>
                </div>
            </div>

            {{-- Card 2: Mô tả & Yêu cầu nhiệm vụ --}}
            <div class="stu-card stu-mb-6" style="padding: 24px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border);">
                    <span style="width: 32px; height: 32px; border-radius: 8px; background: rgba(0, 43, 91, 0.08); display: flex; align-items: center; justify-content: center; color: var(--color-primary);">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0;">
                        Mô tả &amp; Yêu cầu nhiệm vụ
                    </h3>
                </div>

                <div style="font-size: 14px; line-height: 1.7; color: var(--color-text-body); white-space: pre-line; margin-bottom: 18px;">
                    {{ $task->NoiDung ?: 'Chưa có mô tả chi tiết cho nhiệm vụ này.' }}
                </div>

                {{-- Hộp thông tin căn cứ & Thời hạn cân đối 4 cột (khớp đầy đủ cột ngày bảng NHIEM_VU) --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; background: var(--color-bg-subtle); border: 1px solid #E2E8F0; border-radius: 8px; padding: 14px 18px; align-items: start;">
                    <div>
                        <div style="font-size: 11.5px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Nghị quyết căn cứ:</div>
                        @if($task->nghiQuyet)
                            <a href="{{ route('resolutions.show', $task->nghiQuyet->MaNghiQuyet) }}" style="font-weight: 700; color: var(--color-primary); text-decoration: none; display: flex; align-items: center; gap: 6px; font-size: 13.5px;">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>{{ $task->nghiQuyet->SoNghiQuyet }}</span>
                            </a>
                            <div style="font-size: 12px; color: var(--color-text-muted); margin-top: 4px; line-height: 1.4;">{{ Str::limit($task->nghiQuyet->TrichYeu, 65) }}</div>
                        @else
                            <span style="font-size: 13px; color: var(--color-text-muted);">Không xác định</span>
                        @endif
                    </div>

                    <div>
                        <div style="font-size: 11.5px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Ngày giao nhiệm vụ:</div>
                        <div style="font-size: 14px; font-weight: 700; color: var(--color-text-main);">
                            {{ $task->NgayGiao ? \Carbon\Carbon::parse($task->NgayGiao)->format('d/m/Y') : '--' }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 11.5px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Hạn hoàn thành:</div>
                        <div style="font-size: 14px; font-weight: 700; color: {{ $isOverdue ? 'var(--color-danger)' : 'var(--color-text-main)' }};">
                            {{ $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('d/m/Y') : '--' }}
                        </div>
                        @if($isOverdue)
                            <div style="font-size: 11px; color: var(--color-danger); margin-top: 2px; font-weight: 600;">Đã quá hạn</div>
                        @endif
                    </div>

                    <div>
                        <div style="font-size: 11.5px; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Ngày xác nhận hoàn thành:</div>
                        @if($task->NgayXacNhanHoanThanh)
                            <div style="font-size: 14px; font-weight: 700; color: var(--color-success);">
                                {{ \Carbon\Carbon::parse($task->NgayXacNhanHoanThanh)->format('d/m/Y') }}
                            </div>
                            <div style="font-size: 11px; color: {{ $task->isCompletedLate() ? '#b45309' : 'var(--color-success)' }}; margin-top: 2px; font-weight: 600;">
                                {{ $task->isCompletedLate() ? 'Hoàn thành trễ hạn' : 'Đúng hạn quy định' }}
                            </div>
                        @else
                            <div style="font-size: 13px; font-weight: 600; color: var(--color-text-muted);">Chưa xác nhận</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Card 3: Nhật ký Báo cáo Tiến độ --}}
            <div class="stu-card" style="padding: 24px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border); flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 32px; height: 32px; border-radius: 8px; background: rgba(0, 43, 91, 0.08); display: flex; align-items: center; justify-content: center; color: var(--color-primary);">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0;">
                            Nhật ký Báo cáo Tiến độ ({{ $allReports->count() }})
                        </h3>
                    </div>
                    @if(! $isCompleted && $canSubmitProgress)
                        <button type="button" class="stu-btn stu-btn-outline stu-btn-sm" style="font-weight: 600;" data-modal-open="createTaskReportModal">
                            <i class="bi bi-plus-lg me-1"></i> Nộp báo cáo mới
                        </button>
                    @endif
                </div>

                <div class="stu-table-responsive" style="overflow-x: auto;">
                    <table class="stu-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: var(--color-bg-subtle); border-bottom: 2px solid #E2E8F0; text-align: left;">
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase;">Thời gian</th>
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase;">Đơn vị / Người báo cáo</th>
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase; width: 110px;">Tiến độ</th>
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase;">Nội dung &amp; Minh chứng</th>
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase; width: 130px;">Thẩm định</th>
                                <th style="padding: 10px 12px; font-weight: 700; color: var(--color-text-muted); font-size: 12px; text-transform: uppercase; width: 80px; text-align: right;">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allReports->sortByDesc('MaBaoCao') as $rpt)
                                <tr style="border-bottom: 1px solid var(--color-border); transition: background-color 0.15s ease;">
                                    <td style="padding: 12px;">
                                        <div style="font-weight: 700; color: var(--color-text-main);">
                                            {{ $rpt->NgayBaoCao ? \Carbon\Carbon::parse($rpt->NgayBaoCao)->format('d/m/Y') : '--' }}
                                        </div>
                                        <span style="font-size: 11px; color: var(--color-text-muted);">#BC-{{ $rpt->MaBaoCao }}</span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <div style="font-weight: 600; color: var(--color-text-main); display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <span>{{ $rpt->phanCongNhiemVu?->donVi?->TenDonVi ?? 'Đơn vị' }}</span>
                                            @if(\App\Support\RolePermissions::isLeadAssignment($rpt->phanCongNhiemVu))
                                                <span class="stu-badge stu-badge-primary" style="font-size: 10px; padding: 1px 6px;">Chủ trì</span>
                                            @else
                                                <span class="stu-badge stu-badge-light" style="font-size: 10px; padding: 1px 6px;">Phối hợp (hỗ trợ)</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 12px; color: var(--color-text-muted); display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                                            <i class="bi bi-person"></i>
                                            <span>{{ $rpt->nguoiDung?->HoTen ?? 'Cán bộ phụ trách' }}</span>
                                        </div>
                                    </td>
                                    <td style="padding: 12px;">
                                        @if(! \App\Support\RolePermissions::isLeadAssignment($rpt->phanCongNhiemVu))
                                            <span class="stu-badge stu-badge-light" style="font-size: 10.5px; padding: 3px 7px;">
                                                Minh chứng hỗ trợ
                                            </span>
                                            <div style="font-size: 10.5px; color: var(--color-text-muted); margin-top: 3px;">Không tính %</div>
                                        @else
                                            <div style="font-weight: 800; font-size: 13.5px; color: {{ $rpt->TienDo >= 100 ? 'var(--color-success)' : 'var(--color-primary)' }};">
                                                {{ $rpt->TienDo }}%
                                            </div>
                                            <div style="width: 100%; height: 6px; background: #E2E8F0; border-radius: 999px; overflow: hidden; margin-top: 4px;">
                                                <div style="width: {{ $rpt->TienDo }}%; height: 100%; background: {{ $rpt->TienDo >= 100 ? 'var(--color-success)' : 'var(--color-primary)' }}; border-radius: 999px;"></div>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 12px;">
                                        <div style="color: var(--color-text-body); line-height: 1.4;">{{ Str::limit($rpt->NoiDung, 60) }}</div>
                                        @if($rpt->NoiDungKhoKhan)
                                            <div style="font-size: 12px; color: var(--color-danger); margin-top: 4px; display: flex; align-items: flex-start; gap: 4px;">
                                                <i class="bi bi-exclamation-triangle" style="margin-top: 1px;"></i>
                                                <span>Khó khăn: {{ Str::limit($rpt->NoiDungKhoKhan, 45) }}</span>
                                            </div>
                                        @endif
                                        @if($rpt->taiLieu->isNotEmpty())
                                            <div style="margin-top: 6px; display: flex; gap: 6px; flex-wrap: wrap;">
                                                @foreach($rpt->taiLieu as $doc)
                                                    <a href="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                                       class="btn-view-doc"
                                                       style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; background: var(--color-bg-subtle); border: 1px solid #CBD5E1; color: var(--color-text-main); font-size: 11px; text-decoration: none;"
                                                       title="Xem trước tệp minh chứng"
                                                       data-doc-id="{{ $doc->MaTaiLieu }}"
                                                       data-doc-title="{{ $doc->TenTaiLieu }}"
                                                       data-doc-ext="{{ strtolower($doc->DinhDang ?? pathinfo($doc->DuongDan, PATHINFO_EXTENSION)) }}"
                                                       data-view-url="{{ route('documents.view', $doc->MaTaiLieu) }}"
                                                       data-preview-url="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                                       data-download-url="{{ route('documents.download', $doc->MaTaiLieu) }}">
                                                        <i class="bi bi-paperclip text-primary"></i>
                                                        <span>{{ Str::limit($doc->TenTaiLieu, 24) }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 12px;">
                                        @if($rpt->TrangThaiXacNhan === 'APPROVED')
                                            <span class="stu-badge stu-badge-success" style="font-size: 11px; padding: 3px 8px;">
                                                <i class="bi bi-check-circle me-1"></i> Đã duyệt
                                            </span>
                                        @elseif($rpt->TrangThaiXacNhan === 'REJECTED')
                                            <span class="stu-badge stu-badge-danger" style="font-size: 11px; padding: 3px 8px;">
                                                <i class="bi bi-x-circle me-1"></i> Yêu cầu sửa
                                            </span>
                                        @else
                                            <span class="stu-badge stu-badge-warning" style="font-size: 11px; padding: 3px 8px;">
                                                <i class="bi bi-hourglass-split me-1"></i> Chờ duyệt
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 12px; text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            @if($isReviewer && ! in_array($rpt->TrangThaiXacNhan, ['APPROVED', 'Đạt']))
                                                <form method="POST" action="{{ route('task-reports.review', $rpt->MaBaoCao) }}" style="margin: 0; display: inline;" onsubmit="return confirm('Phê duyệt báo cáo tiến độ #BC-{{ $rpt->MaBaoCao }}?');">
                                                    @csrf
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="stu-btn stu-btn-success stu-btn-sm" style="font-size: 11.5px; padding: 4px 8px;" title="Nghiệm thu / Phê duyệt báo cáo">
                                                        <i class="bi bi-check2"></i> Duyệt
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('task-reports.show', $rpt->MaBaoCao) }}" class="stu-btn stu-btn-ghost stu-btn-sm" style="font-size: 12px; padding: 4px 8px;">
                                                <span>Xem</span>
                                                <i class="bi bi-chevron-right ms-1" style="font-size: 10px;"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 36px; text-align: center; color: var(--color-text-muted);">
                                        <i class="bi bi-journal-x" style="font-size: 32px; display: block; margin-bottom: 8px; opacity: 0.5;"></i>
                                        <div>Chưa có báo cáo tiến độ nào được nộp cho nhiệm vụ này.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- CỘT PHẢI (1fr): Đơn vị chủ trì, Đơn vị phối hợp, Hướng dẫn nghiệp vụ BR-10 --}}
        <div>
            {{-- Card Đơn vị Chủ trì --}}
            <div class="stu-card stu-mb-4" style="padding: 20px; border-radius: 12px; border: 1px solid var(--color-border); border-left: 4px solid var(--color-primary); background: var(--color-bg-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="font-size: 11.5px; font-weight: 700; color: var(--color-primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-award-fill"></i>
                    <span>Đơn vị Chủ trì (BR-10)</span>
                </div>

                @if($leadAssignment && $leadAssignment->donVi)
                    <div style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin-bottom: 10px; line-height: 1.4;">
                        {{ $leadAssignment->donVi->TenDonVi }}
                    </div>
                    <div style="font-size: 12.5px; color: var(--color-text-muted); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-hash text-secondary"></i>
                        <span>Mã phân công: <strong>#PC-{{ $leadAssignment->MaPhanCong }}</strong></span>
                    </div>
                    <div style="font-size: 12.5px; color: var(--color-text-muted); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-person text-primary"></i>
                        <span>Người phụ trách: <strong style="color: var(--color-text-main);">{{ $leadAssignment->TenNguoiPhuTrach ?: 'Chưa cập nhật' }}</strong></span>
                    </div>
                    <div style="font-size: 12.5px; color: var(--color-text-muted); display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-flag text-secondary"></i>
                        <span>Trạng thái: 
                            <span class="stu-badge stu-badge-neutral" style="font-size: 11px; padding: 2px 7px;">
                                {{ $leadAssignment->TrangThaiThucHien }}
                            </span>
                        </span>
                    </div>
                @else
                    <div style="font-size: 12.5px; color: var(--color-text-muted); font-style: italic;">Chưa có thông tin đơn vị chủ trì.</div>
                @endif
            </div>

            {{-- Card Đơn vị Phối hợp --}}
            <div class="stu-card stu-mb-4" style="padding: 20px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-bg-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div style="font-size: 11.5px; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-people-fill"></i>
                    <span>Đơn vị Phối hợp ({{ $coopAssignments->count() }})</span>
                </div>

                @if($coopAssignments->isNotEmpty())
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        @foreach($coopAssignments as $coop)
                            <div style="padding: 10px 12px; background: var(--color-bg-subtle); border: 1px solid #E2E8F0; border-radius: 8px;">
                                <div style="font-weight: 600; font-size: 13px; color: var(--color-text-main); display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                                    <span style="min-width: 0; word-break: break-word;">{{ $coop->donVi?->TenDonVi ?? 'Đơn vị phối hợp' }}</span>
                                    <span style="font-size: 11px; color: var(--color-text-muted); white-space: nowrap; flex-shrink: 0;">#PC-{{ $coop->MaPhanCong }}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px; font-size: 11.5px; color: var(--color-text-muted);">
                                    <span>{{ $coop->TenNguoiPhuTrach ?: 'Cán bộ liên lạc' }}</span>
                                    <span class="stu-badge stu-badge-neutral" style="font-size: 10.5px; padding: 1px 6px;">
                                        {{ $coop->TrangThaiThucHien }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 12.5px; color: var(--color-text-muted); font-style: italic;">Không có đơn vị phối hợp.</div>
                @endif
            </div>

            {{-- Hộp hỗ trợ quy định BR-10 --}}
            <div style="padding: 16px; background: #F0F9FF; border: 1px dashed #BAE6FD; border-radius: 10px; font-size: 12px; color: #0369A1; line-height: 1.55;">
                <div style="display: flex; align-items: center; gap: 6px; font-weight: 700; margin-bottom: 4px; color: #0284C7;">
                    <i class="bi bi-shield-check" style="font-size: 15px;"></i>
                    <span>Quy định BR-10</span>
                </div>
                Nhiệm vụ chỉ được xác nhận hoàn thành (COMPLETED) khi báo cáo tiến độ đạt 100% và được Thư ký hoặc Chủ tịch Hội đồng trường thẩm định phê duyệt chính thức.
            </div>
        </div>
    </div>
</div>

@if($canEditTask)
    @php
        $strictLeadAssignment = $task->phanCongNhiemVu->first(fn ($pc) => \App\Support\RolePermissions::isLeadAssignment($pc));
        $assignModalLeadDeptId = $strictLeadAssignment ? (int) $strictLeadAssignment->MaDonVi : null;
        $assignModalAssignedDeptIds = $task->phanCongNhiemVu
            ->pluck('MaDonVi')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();
    @endphp
    {{-- Modal Phân công đơn vị riêng cho Nhiệm vụ này --}}
    <x-hop-thoai id="assignTaskUnitModal" title="Phân Công Đơn Vị Cho Nhiệm Vụ #NV-{{ str_pad($task->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}" size="md">
        <form method="POST" action="{{ route('tasks.assignments.store') }}">
            @csrf
            <input type="hidden" name="MaNhiemVu" value="{{ $task->MaNhiemVu }}">

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Đơn vị thực hiện <span style="color: var(--color-danger);">*</span></label>
                <select name="MaDonVi" id="detailAssignDeptSelect" class="stu-form-control" required style="height: 38px; font-size: 13px;"
                    data-lead-dept-id="{{ $assignModalLeadDeptId ?? '' }}"
                    data-assigned-dept-ids="{{ implode(',', $assignModalAssignedDeptIds) }}">
                    <option value="">-- Chọn đơn vị có vai trò báo cáo --</option>
                    @foreach(($assignableDepartments ?? $departments ?? []) as $dept)
                        <option value="{{ $dept->MaDonVi }}">
                            {{ $dept->TenDonVi }}{{ ! empty($dept->reporting_role_label) ? ' (' . $dept->reporting_role_label . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <div id="detailAssignDeptHint" style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: none;"></div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Vai trò thực hiện <span style="color: var(--color-danger);">*</span></label>
                    <select name="VaiTroThucHien" id="detailAssignRoleSelect" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                        <option value="Đơn vị chủ trì" {{ ! $strictLeadAssignment ? 'selected' : '' }}>Chủ trì (chịu trách nhiệm %)</option>
                        <option value="Đơn vị phối hợp" {{ $strictLeadAssignment ? 'selected' : '' }}>Phối hợp (hỗ trợ minh chứng)</option>
                    </select>
                </div>
                <div class="stu-form-group" style="margin-bottom: 0;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Trạng thái thực hiện</label>
                    <select name="TrangThaiThucHien" class="stu-form-control" style="height: 38px; font-size: 13px;">
                        <option value="Chưa thực hiện">Chưa thực hiện</option>
                        <option value="Đang thực hiện">Đang thực hiện</option>
                        <option value="Hoàn tất">Hoàn tất</option>
                    </select>
                </div>
            </div>

            <div class="stu-form-group" style="margin-bottom: 16px;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Tên người phụ trách <span style="color: var(--color-danger);">*</span></label>
                <input type="text" name="TenNguoiPhuTrach" required class="stu-form-control" placeholder="Họ tên cán bộ phụ trách..." style="height: 38px; font-size: 13px;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--color-border); padding-top: 14px;">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu phân công</button>
            </div>
        </form>
    </x-hop-thoai>

    {{-- Modal Chỉnh sửa Nhiệm vụ --}}
    <x-hop-thoai id="editTaskModal" title="Cập nhật Thông tin Nhiệm vụ #{{ $task->MaNhiemVu }}" size="lg">
        <form method="POST" action="{{ route('tasks.update', $task->MaNhiemVu) }}">
            @csrf
            @method('PUT')

            <div class="stu-form-group stu-mb-4" style="width: 100%; box-sizing: border-box;">
                <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Nghị quyết căn cứ ban hành <span style="color: var(--color-danger);">*</span></label>
                <select name="MaNghiQuyet" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                    <option value="">-- Chọn Nghị quyết căn cứ --</option>
                    @foreach(($resolutions ?? \App\Models\NghiQuyet::availableForTaskAssignment()) as $res)
                        <option value="{{ $res->MaNghiQuyet }}" {{ old('MaNghiQuyet', $task->MaNghiQuyet) == $res->MaNghiQuyet ? 'selected' : '' }}>
                            {{ $res->SoNghiQuyet }} - {{ \Illuminate\Support\Str::limit($res->TrichYeu, 65) }} ({{ $res->TrangThai }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="stu-form-group stu-mb-4" style="width: 100%; box-sizing: border-box;">
                <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Tên nhiệm vụ <span style="color: var(--color-danger);">*</span></label>
                <input type="text" name="TenNhiemVu" value="{{ old('TenNhiemVu', $task->TenNhiemVu) }}" class="stu-form-control" required style="height: 38px;">
            </div>

            <div class="stu-form-group stu-mb-4" style="width: 100%; box-sizing: border-box;">
                <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Nội dung chi tiết <span style="color: var(--color-danger);">*</span></label>
                <textarea name="NoiDung" rows="4" class="stu-form-control" required style="font-size: 13px;">{{ old('NoiDung', $task->NoiDung) }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: {{ $canCompleteTask ? '1fr 1fr 1fr' : '1fr 1fr' }}; gap: 14px; margin-bottom: 16px; width: 100%; box-sizing: border-box;">
                <div class="stu-form-group" style="min-width: 0; width: 100%; box-sizing: border-box; margin-bottom: 0;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Ngày giao <span style="color: var(--color-danger);">*</span></label>
                    <input type="date" name="NgayGiao" 
                           value="{{ old('NgayGiao', $task->NgayGiao ? \Carbon\Carbon::parse($task->NgayGiao)->format('Y-m-d') : '') }}" 
                           class="stu-form-control" required style="height: 38px; font-size: 13px;">
                </div>

                <div class="stu-form-group" style="min-width: 0; width: 100%; box-sizing: border-box; margin-bottom: 0;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Hạn hoàn thành <span style="color: var(--color-danger);">*</span></label>
                    <input type="date" name="NgayHoanThanh" 
                           value="{{ old('NgayHoanThanh', $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('Y-m-d') : '') }}" 
                           class="stu-form-control" required style="height: 38px; font-size: 13px;">
                </div>

                @if($canCompleteTask)
                    <div class="stu-form-group" style="min-width: 0; width: 100%; box-sizing: border-box; margin-bottom: 0;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Trạng thái <span style="color: var(--color-danger);">*</span></label>
                        <select id="edit_task_status_select" name="TrangThai" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                            @php $normKey = $task->normalizedStatusKey(); @endphp
                            <option value="ASSIGNED" {{ old('TrangThai', $normKey) === 'ASSIGNED' ? 'selected' : '' }}>Chưa thực hiện (ASSIGNED)</option>
                            <option value="IN_PROGRESS" {{ old('TrangThai', $normKey) === 'IN_PROGRESS' ? 'selected' : '' }}>Đang thực hiện (IN_PROGRESS)</option>
                            <option value="COMPLETED" {{ old('TrangThai', $normKey) === 'COMPLETED' ? 'selected' : '' }}>Đã hoàn tất (COMPLETED)</option>
                            <option value="OVERDUE" {{ old('TrangThai', $normKey) === 'OVERDUE' ? 'selected' : '' }}>Quá hạn (OVERDUE)</option>
                        </select>
                    </div>
                @endif
            </div>

            @if($canCompleteTask)
                {{-- Tiến độ thực hiện (%) đồng bộ trực tiếp với Báo cáo tiến độ (chỉ CHAIR / SECRETARY / ADMIN) --}}
                <div style="background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <label for="edit_task_tiendo_input" class="stu-form-label" style="font-size: 12.5px; font-weight: 700; margin: 0;">
                            Tiến độ thực hiện (%) — tự động đồng bộ Báo cáo tiến độ
                        </label>
                        <span id="edit_task_progress_badge" style="font-size: 12px; font-weight: 800; color: var(--color-primary); background: rgba(0, 43, 91, 0.08); padding: 2px 10px; border-radius: 999px;">
                            {{ old('TienDo', $currentProgress) }}%
                        </span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <input type="number" id="edit_task_tiendo_input" name="TienDo" min="0" max="100"
                               value="{{ old('TienDo', $currentProgress) }}"
                               class="stu-form-control" style="width: 84px; height: 36px; font-weight: 700; text-align: center; font-size: 13px;">
                        <input type="range" id="edit_task_tiendo_range" min="0" max="100"
                               value="{{ old('TienDo', $currentProgress) }}"
                               class="stu-form-range" style="flex: 1; accent-color: var(--color-primary);">
                    </div>
                    <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 6px;">
                        Khi thay đổi tỷ lệ % hoặc chuyển sang Đã hoàn tất (100%), hệ thống tự động đồng bộ ghi nhận bên Báo cáo tiến độ.
                    </div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">Ngày xác nhận hoàn thành</label>
                    <input type="date" name="NgayXacNhanHoanThanh"
                           value="{{ old('NgayXacNhanHoanThanh', $task->NgayXacNhanHoanThanh ? \Carbon\Carbon::parse($task->NgayXacNhanHoanThanh)->format('Y-m-d') : '') }}"
                           class="stu-form-control" style="height: 38px; font-size: 13px;">
                </div>
            @else
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 9px 12px; margin-bottom: 14px; font-size: 12px; color: #92400E;">
                    <strong>Quy định BR-10:</strong> Chỉ Chủ tịch hoặc Thư ký Hội đồng trường mới có thẩm quyền điều chỉnh trực tiếp <strong>% tiến độ</strong> và chốt <strong>hoàn thành nhiệm vụ</strong>. VP Hiệu trưởng chỉ cập nhật nội dung, thời hạn và phân công đơn vị.
                </div>
            @endif

            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 9px 12px; margin-bottom: 14px; font-size: 12px; color: var(--color-text-secondary); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                <span><strong>Đơn vị Chủ trì / Phối hợp &amp; Tên người phụ trách:</strong> Quản lý tách riêng tại biểu mẫu <strong>Phân công nhiệm vụ (<code>PHAN_CONG_NHIEM_VU</code>)</strong>.</span>
                <a href="{{ route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]) }}" class="stu-btn stu-btn-outline stu-btn-xs" style="white-space: nowrap;">Mở Phân công nhiệm vụ &rarr;</a>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--color-border); padding-top: 14px; margin-top: 16px;">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary" style="font-weight: 600;">Lưu thay đổi</button>
            </div>
        </form>
    </x-hop-thoai>
@endif

@if(! $isCompleted && $canCompleteTask)
{{-- Modal Xác nhận hoàn thành nhiệm vụ & Ghi nhận Ngày xác nhận hoàn thành (tương tự Kết thúc phiên họp) --}}
<x-hop-thoai id="completeTaskModal" title="Xác Nhận Hoàn Thành Nhiệm Vụ #NV-{{ str_pad($task->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}" size="md">
    <form method="POST" action="{{ route('tasks.complete', $task->MaNhiemVu) }}">
        @csrf
        <input type="hidden" name="_form_modal" value="completeTaskModal">

        <div style="background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; font-size: 13px; color: #166534; line-height: 1.5;">
            Thao tác này sẽ chuyển trạng thái nhiệm vụ sang <strong>Hoàn thành (100%)</strong> và ghi nhận chính thức <strong>Ngày xác nhận hoàn thành</strong> vào CSDL.
        </div>

        @if($errors->has('NgayXacNhanHoanThanh'))
            <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; padding: 10px 12px; margin-bottom: 14px; font-size: 12.5px; color: #991B1B;">
                {{ $errors->first('NgayXacNhanHoanThanh') }}
            </div>
        @endif

        <div class="stu-form-group" style="margin-bottom: 16px;">
            <label class="stu-form-label" style="font-weight: 700; font-size: 13px;">
                Ngày xác nhận hoàn thành <span style="color: var(--color-danger);">*</span>
            </label>
            <input type="date"
                   name="NgayXacNhanHoanThanh"
                   value="{{ old('NgayXacNhanHoanThanh', now()->toDateString()) }}"
                   @if($task->NgayGiao) min="{{ \Carbon\Carbon::parse($task->NgayGiao)->toDateString() }}" @endif
                   class="stu-form-control @error('NgayXacNhanHoanThanh') is-invalid @enderror"
                   required>
            <small style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: block; line-height: 1.45;">
                Mặc định lấy ngày hôm nay.
                @if($task->NgayGiao)
                    Không được sớm hơn ngày giao ({{ \Carbon\Carbon::parse($task->NgayGiao)->format('d/m/Y') }}).
                @endif
                @if($task->NgayHoanThanh)
                    Hạn hoàn thành: <strong>{{ \Carbon\Carbon::parse($task->NgayHoanThanh)->format('d/m/Y') }}</strong>.
                @endif
            </small>
        </div>

        <div class="stu-flex stu-justify-end stu-gap-3" style="border-top: 1px solid var(--color-border); padding-top: 14px;">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
            <button type="submit" class="stu-btn stu-btn-success" style="font-weight: 600;">
                <i class="bi bi-check2-circle"></i>
                <span>Xác nhận hoàn thành nhiệm vụ</span>
            </button>
        </div>
    </form>
</x-hop-thoai>
@endif

@if($canSubmitProgress)
@php
    $hasLeadSubmittable = $submittableAssignments->contains(fn ($a) => \App\Support\RolePermissions::isLeadAssignment($a));
@endphp
{{-- MODAL NỔI: NỘP BÁO CÁO TIẾN ĐỘ NHIỆM VỤ (BR-10) --}}
<x-hop-thoai id="createTaskReportModal" :title="$hasLeadSubmittable ? 'Nộp Báo Cáo Tiến Độ Nhiệm Vụ (BR-10)' : 'Nộp Báo Cáo & Minh Chứng Hỗ Trợ (Phối hợp)'" size="lg">
    <form method="POST" action="{{ route('task-reports.store') }}" enctype="multipart/form-data" id="detailTaskReportForm">
        @csrf
        <div style="background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; font-size: 12.5px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-weight: 800; color: var(--color-primary); background: rgba(0, 43, 91, 0.08); padding: 2px 8px; border-radius: 4px;">#NV-{{ str_pad($task->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}</span>
                <strong style="color: var(--color-text-main);">{{ $task->TenNhiemVu }}</strong>
            </div>
            <span style="color: var(--color-text-muted);">Tiến độ hiện tại: <strong style="color: var(--color-primary);">{{ $currentProgress }}%</strong></span>
        </div>

        {{-- 1. Phân công nhiệm vụ --}}
        <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Phân công phụ trách <span style="color: var(--color-danger);">*</span>
            </label>
            <select name="MaPhanCong" id="detail_modal_assignment_select" class="stu-form-control" required style="width: 100%; height: 38px; font-size: 13px; border-radius: 8px; border: 1.5px solid #CBD5E1; padding-right: 32px; background-color: var(--color-bg-subtle);">
                @foreach($submittableAssignments as $assign)
                    @php $assignIsLead = \App\Support\RolePermissions::isLeadAssignment($assign); @endphp
                    <option value="{{ $assign->MaPhanCong }}"
                        data-is-lead="{{ $assignIsLead ? '1' : '0' }}"
                        title="{{ $assignIsLead ? 'Chủ trì' : 'Phối hợp (hỗ trợ)' }} — {{ $assign->donVi?->TenDonVi }} (Người phụ trách: {{ $assign->TenNguoiPhuTrach ?: 'Cán bộ đơn vị' }})">
                        {{ $assignIsLead ? 'Chủ trì' : 'Phối hợp (hỗ trợ)' }} — {{ \Illuminate\Support\Str::limit($assign->donVi?->TenDonVi, 28) }} ({{ \Illuminate\Support\Str::limit($assign->TenNguoiPhuTrach ?: 'Cán bộ đơn vị', 22) }})
                    </option>
                @endforeach
            </select>
            <div id="detail_modal_coop_notice" style="display: {{ $hasLeadSubmittable ? 'none' : 'block' }}; font-size: 11.5px; color: #0369a1; margin-top: 6px; background: #f0f9ff; border: 1px dashed #bae6fd; padding: 8px 10px; border-radius: 6px; line-height: 1.45;">
                <strong>Đơn vị Phối hợp:</strong> Chỉ được nộp nội dung báo cáo và tệp minh chứng hỗ trợ — <strong>không được chỉnh sửa thanh tiến độ (%)</strong> của đơn vị Chủ trì.
            </div>
        </div>

        {{-- 2. Tỷ lệ tiến độ & Tệp đính kèm --}}
        <div id="detail_modal_progress_grid" style="display: grid; grid-template-columns: {{ $hasLeadSubmittable ? '1fr 1fr' : '1fr' }}; gap: 14px; margin-bottom: 14px; width: 100%; box-sizing: border-box;">
            <div id="detail_modal_progress_group" class="stu-form-group" style="display: {{ $hasLeadSubmittable ? '' : 'none' }}; min-width: 0; width: 100%; box-sizing: border-box; margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700; display: flex; align-items: center; justify-content: space-between;">
                    <span>Tỷ lệ tiến độ mới (%) <span style="color: var(--color-danger);">*</span></span>
                    <span id="detail_modal_progress_badge" style="font-size: 12px; font-weight: 800; color: var(--color-primary); background: rgba(0, 43, 91, 0.08); padding: 1px 8px; border-radius: 4px;">{{ $currentProgress }}%</span>
                </label>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="number" id="detail_modal_tiendo_input" name="TienDo" min="0" max="100" 
                           value="{{ old('TienDo', $currentProgress) }}" 
                           class="stu-form-control" {{ $hasLeadSubmittable ? 'required' : 'disabled' }}
                           style="height: 38px; font-size: 14px; font-weight: 700; color: var(--color-primary); width: 85px; text-align: center;">
                    <div style="flex: 1;">
                        <input type="range" class="stu-form-range" id="detail_modal_tiendo_range" min="0" max="100" 
                               value="{{ old('TienDo', $currentProgress) }}" {{ $hasLeadSubmittable ? '' : 'disabled' }}
                               style="width: 100%; accent-color: var(--color-primary); cursor: pointer;">
                    </div>
                </div>
            </div>

            <div class="stu-form-group" style="min-width: 0; width: 100%; box-sizing: border-box; margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                    Minh chứng đính kèm (Tùy chọn)
                </label>
                <input type="file" name="file_minh_chung" 
                       class="stu-form-control" 
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar"
                       style="height: 38px; font-size: 12px; padding: 6px 12px; background: var(--color-bg-subtle);">
            </div>
        </div>

        {{-- 3. Nội dung thực hiện --}}
        <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Nội dung kết quả đã thực hiện <span style="color: var(--color-danger);">*</span>
            </label>
            <textarea name="NoiDung" rows="3" class="stu-form-control" 
                      placeholder="Mô tả cụ thể các hạng mục công việc đã triển khai, kết quả đạt được..." 
                      required style="font-size: 13px; line-height: 1.5;">{{ old('NoiDung') }}</textarea>
        </div>

        {{-- 4. Khó khăn vướng mắc --}}
        <div class="stu-form-group" style="margin-bottom: 14px; width: 100%; box-sizing: border-box;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Khó khăn & Kiến nghị (Nếu có)
            </label>
            <textarea name="NoiDungKhoKhan" rows="2" class="stu-form-control" 
                      placeholder="Nêu rõ các vướng mắc phát sinh cần Hội đồng trường tháo gỡ..." 
                      style="font-size: 13px; line-height: 1.5;">{{ old('NoiDungKhoKhan') }}</textarea>
        </div>

        <!-- Footer buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--color-border);">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>
                <span>Hủy bỏ</span>
            </button>
            <button type="submit" class="stu-btn stu-btn-primary" style="font-weight: 600;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                <span>Gửi báo cáo tiến độ</span>
            </button>
        </div>
    </form>
</x-hop-thoai>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('edit') === '1' || urlParams.get('chinh_sua') === '1') {
            if (window.STUModal) {
                window.STUModal.open('editTaskModal');
            }
        }
        if (urlParams.get('report') === '1' || urlParams.get('bao_cao') === '1') {
            if (window.STUModal) {
                window.STUModal.open('createTaskReportModal');
            }
        }
        @if(old('_form_modal') === 'completeTaskModal' || $errors->has('NgayXacNhanHoanThanh'))
            if (window.STUModal) {
                window.STUModal.open('completeTaskModal');
            }
        @endif
        if (urlParams.get('complete') === '1') {
            if (window.STUModal) {
                window.STUModal.open('completeTaskModal');
            }
        }

        // Đồng bộ slider và input number cho modal nộp báo cáo (chỉ mở khi chọn phân công Chủ trì)
        const reportAssignSelect = document.getElementById('detail_modal_assignment_select');
        const reportProgressGroup = document.getElementById('detail_modal_progress_group');
        const reportProgressGrid = document.getElementById('detail_modal_progress_grid');
        const reportCoopNotice = document.getElementById('detail_modal_coop_notice');
        const reportSubmitBtnText = document.querySelector('#detailTaskReportForm button[type="submit"] span');
        const reportInput = document.getElementById('detail_modal_tiendo_input');
        const reportRange = document.getElementById('detail_modal_tiendo_range');
        const reportBadge = document.getElementById('detail_modal_progress_badge');

        function updateModalProgress(val) {
            val = Math.max(0, Math.min(100, parseInt(val) || 0));
            if (reportInput) reportInput.value = val;
            if (reportRange) reportRange.value = val;
            if (reportBadge) reportBadge.textContent = val + '%';
        }

        function syncDetailModalRoleMode() {
            const opt = reportAssignSelect ? reportAssignSelect.options[reportAssignSelect.selectedIndex] : null;
            const isCoop = !!(opt && opt.value && opt.getAttribute('data-is-lead') === '0');
            if (reportProgressGroup) reportProgressGroup.style.display = isCoop ? 'none' : '';
            if (reportProgressGrid) reportProgressGrid.style.gridTemplateColumns = isCoop ? '1fr' : '1fr 1fr';
            if (reportCoopNotice) reportCoopNotice.style.display = isCoop ? 'block' : 'none';
            if (reportInput) {
                reportInput.disabled = isCoop;
                reportInput.required = !isCoop;
            }
            if (reportRange) reportRange.disabled = isCoop;
            if (reportSubmitBtnText) reportSubmitBtnText.textContent = isCoop ? 'Gửi minh chứng hỗ trợ' : 'Gửi báo cáo tiến độ';
        }

        if (reportInput && reportRange) {
            reportInput.addEventListener('input', function() { updateModalProgress(this.value); });
            reportRange.addEventListener('input', function() { updateModalProgress(this.value); });
        }
        if (reportAssignSelect) {
            reportAssignSelect.addEventListener('change', syncDetailModalRoleMode);
            syncDetailModalRoleMode();
        }

        // Đồng bộ slider, % và Trạng thái trong Modal Chỉnh sửa Nhiệm vụ
        const editProgressInput = document.getElementById('edit_task_tiendo_input');
        const editProgressRange = document.getElementById('edit_task_tiendo_range');
        const editProgressBadge = document.getElementById('edit_task_progress_badge');
        const editStatusSelect = document.getElementById('edit_task_status_select');

        function syncEditProgress(val, syncStatus = true) {
            val = Math.max(0, Math.min(100, parseInt(val, 10) || 0));
            if (editProgressInput) editProgressInput.value = val;
            if (editProgressRange) editProgressRange.value = val;
            if (editProgressBadge) editProgressBadge.textContent = val + '%';

            if (syncStatus && editStatusSelect) {
                if (val === 100) {
                    editStatusSelect.value = 'COMPLETED';
                } else if (val > 0 && (editStatusSelect.value === 'ASSIGNED' || editStatusSelect.value === 'COMPLETED')) {
                    editStatusSelect.value = 'IN_PROGRESS';
                } else if (val === 0 && (editStatusSelect.value === 'IN_PROGRESS' || editStatusSelect.value === 'COMPLETED')) {
                    editStatusSelect.value = 'ASSIGNED';
                }
            }
        }

        if (editProgressInput && editProgressRange) {
            editProgressInput.addEventListener('input', function() { syncEditProgress(this.value, true); });
            editProgressRange.addEventListener('input', function() { syncEditProgress(this.value, true); });
        }
        if (editStatusSelect) {
            editStatusSelect.addEventListener('change', function() {
                if (this.value === 'COMPLETED') {
                    syncEditProgress(100, false);
                } else if (this.value === 'ASSIGNED') {
                    syncEditProgress(0, false);
                }
            });
        }

        // Lọc động danh sách Đơn vị thực hiện trong Modal Phân công: ẩn đơn vị đã được phân công để tránh trùng
        const detailDeptSel = document.getElementById('detailAssignDeptSelect');
        const detailRoleSel = document.getElementById('detailAssignRoleSelect');
        const detailDeptHint = document.getElementById('detailAssignDeptHint');
        if (detailDeptSel && detailRoleSel) {
            const masterDetailDeptOptions = Array.from(detailDeptSel.options).map((o) => ({
                value: o.value,
                text: o.textContent,
                title: o.getAttribute('title') || ''
            }));
            const leadDeptId = (detailDeptSel.getAttribute('data-lead-dept-id') || '').trim();
            const assignedDeptIds = (detailDeptSel.getAttribute('data-assigned-dept-ids') || '')
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean);

            function filterDetailAssignDepts() {
                const isCoop = detailRoleSel.value === 'Đơn vị phối hợp';
                const excludedIds = isCoop
                    ? new Set(assignedDeptIds)
                    : new Set(leadDeptId ? [leadDeptId] : []);
                const prevVal = detailDeptSel.value;

                detailDeptSel.innerHTML = '';
                let availableCount = 0;
                let hiddenCount = 0;

                masterDetailDeptOptions.forEach((item) => {
                    if (item.value !== '' && excludedIds.has(item.value)) {
                        hiddenCount++;
                        return;
                    }
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    if (item.title) opt.setAttribute('title', item.title);
                    if (item.value !== '') availableCount++;
                    detailDeptSel.appendChild(opt);
                });

                detailDeptSel.value = (prevVal && !excludedIds.has(prevVal)) ? prevVal : '';

                if (detailDeptHint) {
                    if (availableCount === 0) {
                        detailDeptHint.style.display = 'block';
                        detailDeptHint.style.color = '#b45309';
                        detailDeptHint.textContent = isCoop
                            ? 'Tất cả đơn vị có thể báo cáo đều đã được phân công cho nhiệm vụ này.'
                            : 'Không còn đơn vị khả dụng khác để thay thế Đơn vị chủ trì.';
                    } else if (hiddenCount > 0) {
                        detailDeptHint.style.display = 'block';
                        detailDeptHint.style.color = 'var(--color-text-muted)';
                        detailDeptHint.textContent = isCoop
                            ? 'Đã ẩn các đơn vị đã được phân công trong nhiệm vụ này (gồm Đơn vị chủ trì) để tránh trùng lặp.'
                            : 'Đã ẩn Đơn vị chủ trì hiện tại; chọn một đơn vị khác nếu muốn chuyển vai trò chủ trì.';
                    } else {
                        detailDeptHint.style.display = 'none';
                    }
                }
            }

            detailRoleSel.addEventListener('change', filterDetailAssignDepts);
            filterDetailAssignDepts();
        }
    });
</script>
@endsection
