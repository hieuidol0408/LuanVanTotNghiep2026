{{--
  Trang Danh sách Báo cáo Tiến độ Nhiệm vụ (GET /task-reports — BaoCaoWebController@index).
  Công dụng: Tra cứu báo cáo #BC-, lọc theo đơn vị/trạng thái duyệt; hiển thị nút Nộp báo cáo cho `EXECUTING_UNIT`
  và nút Kiểm tra/Phê duyệt cho Chủ tịch & Thư ký HĐT.
--}}
@extends('layouts.chinh')

@section('title', 'Danh sách Báo cáo Tiến độ - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    {{-- Header & Breadcrumb --}}
    <x-thanh-dieu-huong :items="['Báo cáo Tiến độ' => null]" />

    @php
        $canSubmitReport = $canSubmitReport ?? \App\Support\RolePermissions::canShowSubmitReportButton(Auth::user());
    @endphp
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6">
        <div>
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">
                Báo cáo Tiến độ &amp; Đôn đốc Thực hiện
            </h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">
                Theo dõi, đánh giá và thẩm định các báo cáo tiến độ từ các đơn vị thực hiện theo BR-10
            </p>
        </div>
        @if($canSubmitReport)
            <div>
                <button type="button" class="stu-btn stu-btn-primary" style="height: 38px;" data-modal-open="createReportModal">
                    <i class="bi bi-journal-plus"></i>
                    <span>Nộp báo cáo tiến độ</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Bộ lọc & Tìm kiếm --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('task-reports.index') }}" class="stu-filter-bar">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group stu-filter-field-wide">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm báo cáo</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" style="padding-left: 36px;" placeholder="Mã báo cáo (#BC-...), nhiệm vụ (#NV-...), đơn vị...">
                </div>
            </div>
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Trạng thái thẩm định</span>
                </label>
                <select name="status" class="stu-form-control">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="Chờ kiểm tra" {{ request('status') === 'Chờ kiểm tra' ? 'selected' : '' }}>Chờ kiểm tra / Chờ duyệt</option>
                    <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>Đã phê duyệt</option>
                    <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>Yêu cầu bổ sung</option>
                </select>
            </div>
            <div class="stu-form-group stu-filter-field">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Đơn vị thực hiện</span>
                </label>
                <select name="department_id" class="stu-form-control">
                    <option value="">-- Tất cả đơn vị --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->MaDonVi }}" {{ request('department_id') == $dept->MaDonVi ? 'selected' : '' }}>
                            {{ $dept->TenDonVi }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="stu-filter-actions">
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('task-reports.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng danh sách Báo cáo --}}
    <x-bang-du-lieu>
        <x-slot:thead>
            <tr>
                <th style="width: 78px;">Mã BC</th>
                <th>Nhiệm vụ &amp; Nghị quyết</th>
                <th>Đơn vị &amp; Người báo cáo</th>
                <th>Nội dung tiến độ &amp; Khó khăn</th>
                <th style="width: 110px;">Tiến độ</th>
                <th style="width: 105px;">Ngày báo cáo</th>
                <th style="width: 170px;">Xác nhận &amp; Ghi chú</th>
                <th class="col-actions" style="width: 126px;">Thao tác</th>
            </tr>
        </x-slot:thead>

                @forelse($reports as $rpt)
                    @php
                        $assignment = $rpt->phanCongNhiemVu;
                        $task = $assignment?->nhiemVu;
                        $progressText = $rpt->NoiDungTienDo ?: $rpt->NoiDung;
                    @endphp
                    <tr>
                        <td class="text-muted fw-semibold">#BC-{{ $rpt->MaBaoCao }}</td>
                        <td>
                            @if($task)
                                <div class="fw-bold text-dark">
                                    <a href="{{ route('tasks.show', $task->MaNhiemVu) }}" class="text-decoration-none text-dark hover-primary">
                                        {{ $task->TenNhiemVu }}
                                    </a>
                                </div>
                                @if($task->nghiQuyet)
                                    <div class="small text-muted mt-1">
                                        <i class="bi bi-file-earmark-check me-1 text-primary"></i>
                                        {{ $task->nghiQuyet->SoNghiQuyet }}
                                    </div>
                                @endif
                            @else
                                <span class="text-muted fst-italic">Nhiệm vụ không xác định</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <span>{{ $assignment?->donVi?->TenDonVi ?? '--' }}</span>
                                @if($assignment)
                                    @if(\App\Support\RolePermissions::isLeadAssignment($assignment))
                                        <span class="stu-badge stu-badge-primary" style="font-size: 10px; padding: 1px 6px;">Chủ trì</span>
                                    @else
                                        <span class="stu-badge stu-badge-light" style="font-size: 10px; padding: 1px 6px;">Phối hợp (hỗ trợ)</span>
                                    @endif
                                @endif
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-person me-1"></i>{{ $rpt->nguoiDung?->HoTen ?? 'Cán bộ' }}
                                @if($assignment)
                                    <span>&bull; #PC-{{ $assignment->MaPhanCong }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="max-width: 240px;">
                            <div class="small text-dark" style="line-height: 1.4;">
                                {{ $progressText ? \Illuminate\Support\Str::limit($progressText, 85) : '—' }}
                            </div>
                            @if($rpt->NoiDungKhoKhan)
                                <div class="small text-danger mt-1" style="font-size: 11px; line-height: 1.35;">
                                    Khó khăn: {{ \Illuminate\Support\Str::limit($rpt->NoiDungKhoKhan, 70) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($assignment && ! \App\Support\RolePermissions::isLeadAssignment($assignment))
                                <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 11px;">
                                    Minh chứng hỗ trợ
                                </span>
                                <div class="small text-muted mt-1" style="font-size: 10.5px;">Không tính %</div>
                            @else
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold {{ $rpt->TienDo >= 100 ? 'text-success' : 'text-primary' }}">{{ $rpt->TienDo }}%</span>
                                </div>
                                <div class="progress" style="height: 6px; width: 80px;">
                                    <div class="progress-bar {{ $rpt->TienDo >= 100 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $rpt->TienDo }}%;"></div>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="small text-dark">{{ $rpt->NgayBaoCao ? \Carbon\Carbon::parse($rpt->NgayBaoCao)->format('d/m/Y') : '--' }}</div>
                            @if($rpt->taiLieu->isNotEmpty())
                                <div class="small text-primary mt-1">
                                    <i class="bi bi-paperclip me-1"></i>{{ $rpt->taiLieu->count() }} tệp đính kèm
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($rpt->TrangThaiXacNhan === 'APPROVED')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i> Đã duyệt
                                </span>
                            @elseif($rpt->TrangThaiXacNhan === 'REJECTED')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-x-circle me-1"></i> Yêu cầu bổ sung
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                    <i class="bi bi-hourglass-split me-1"></i> Chờ kiểm tra
                                </span>
                            @endif
                            @if($rpt->NgayXacNhan)
                                <div class="small text-muted mt-1" style="font-size: 11px;">
                                    Ngày XN: {{ \Carbon\Carbon::parse($rpt->NgayXacNhan)->format('d/m/Y') }}
                                </div>
                            @endif
                            @if($rpt->GhiChu)
                                <div class="small text-muted mt-1" style="font-size: 11px;">
                                    {{ \Illuminate\Support\Str::limit($rpt->GhiChu, 55) }}
                                </div>
                            @endif
                        </td>
                        <td class="col-actions">
                            <div class="stu-table-actions-group">
                                <a href="{{ route('task-reports.show', $rpt->MaBaoCao) }}" class="stu-btn stu-btn-outline stu-btn-sm" title="Xem chi tiết & Thẩm định">
                                    <i class="bi bi-eye"></i> Xem
                                </a>
                                @if(Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'ADMIN']))
                                    <form method="POST" action="{{ route('task-reports.destroy', $rpt->MaBaoCao) }}" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn báo cáo #BC-{{ $rpt->MaBaoCao }} khỏi danh sách? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="stu-btn stu-btn-secondary stu-btn-sm" title="Ẩn báo cáo (Bảo toàn dữ liệu)">
                                            <i class="bi bi-eye-slash"></i> Ẩn
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard-x display-6 d-block mb-3 text-muted"></i>
                            Không có báo cáo tiến độ nào phù hợp.
                        </td>
                    </tr>
                @endforelse
    </x-bang-du-lieu>

    <div class="stu-mt-6" style="width: 100%;">
        {{ $reports->links() }}
    </div>
</div>

@if($canSubmitReport)
<!-- MODAL FORM LƠ LỬNG: NỘP BÁO CÁO TIẾN ĐỘ -->
<x-hop-thoai id="createReportModal" title="Nộp Báo Cáo Tiến Độ Nhiệm Vụ (BR-10)" size="lg">
    <form method="POST" action="{{ route('task-reports.store') }}" enctype="multipart/form-data" id="modalCreateReportForm">
        @csrf

        {{-- 1. Chọn Nhiệm vụ --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Nhiệm vụ được phân công <span style="color: var(--color-danger);">*</span>
            </label>
            <select name="MaPhanCong" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                <option value="">-- Chọn nhiệm vụ cần nộp báo cáo --</option>
                @foreach($assignments as $assign)
                    @php $assignIsLead = \App\Support\RolePermissions::isLeadAssignment($assign); $assignRoleLabel = $assignIsLead ? 'Chủ trì' : 'Phối hợp - hỗ trợ'; @endphp
                    <option value="{{ $assign->MaPhanCong }}"
                        data-is-lead="{{ $assignIsLead ? '1' : '0' }}"
                        title="#{{ $assign->MaNhiemVu }} - {{ $assign->nhiemVu?->TenNhiemVu }} ({{ $assign->donVi?->TenDonVi }} • {{ $assignRoleLabel }})">
                        #{{ $assign->MaNhiemVu }} - {{ \Illuminate\Support\Str::limit($assign->nhiemVu?->TenNhiemVu, 48) }} [{{ $assignRoleLabel }}]
                    </option>
                @endforeach
            </select>
            <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px;">Chủ trì cập nhật % tiến độ &amp; minh chứng; Phối hợp chỉ nộp báo cáo/minh chứng hỗ trợ (không kéo thanh %).</div>
        </div>

        {{-- Thông báo khi chọn phân công Phối hợp --}}
        <div id="modal_coop_progress_notice" style="display: none; margin-bottom: 14px; padding: 10px 12px; border-radius: 8px; background: #f0f9ff; border: 1px dashed #bae6fd; font-size: 12px; color: #0369a1; line-height: 1.45;">
            <strong>Đơn vị Phối hợp:</strong> Chỉ được nộp nội dung báo cáo và tệp minh chứng hỗ trợ — <strong>không được chỉnh sửa thanh tiến độ (%)</strong> của nhiệm vụ chính.
        </div>

        {{-- 2. Tỷ lệ tiến độ & Tệp đính kèm --}}
        <div id="modal_progress_evidence_grid" style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 14px; margin-bottom: 14px;">
            <div id="modal_progress_field_group" class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700; display: flex; align-items: center; justify-content: space-between;">
                    <span>Tỷ lệ tiến độ đạt được (%) <span style="color: var(--color-danger);">*</span></span>
                    <span id="modal_progress_badge" style="font-size: 12px; font-weight: 800; color: var(--color-primary); background: rgba(0, 43, 91, 0.08); padding: 1px 8px; border-radius: 4px;">50%</span>
                </label>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input 
                        type="number" 
                        id="modal_tiendo_input"
                        name="TienDo" 
                        min="0" 
                        max="100" 
                        value="50" 
                        class="stu-form-control" 
                        required 
                        style="height: 38px; font-size: 13px; font-weight: 700; color: var(--color-primary); width: 80px; text-align: center;"
                    >
                    <input 
                        type="range" 
                        id="modal_tiendo_range"
                        class="stu-form-range"
                        min="0" 
                        max="100" 
                        value="50"
                        style="flex: 1; accent-color: var(--color-primary); cursor: pointer;"
                    >
                </div>
                <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px;">Quy định BR-10: Tiến độ từ 0% đến 100%.</div>
            </div>

            <div class="stu-form-group">
                <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                    Minh chứng đính kèm (.pdf, .docx, .xlsx, .zip)
                </label>
                <input 
                    type="file" 
                    name="file_minh_chung" 
                    class="stu-form-control" 
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar"
                    style="height: 38px; font-size: 12px; padding: 6px 12px;"
                >
            </div>
        </div>

        {{-- 3. Nội dung báo cáo --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Nội dung tiến độ thực hiện (<code>NoiDungTienDo</code>) <span style="color: var(--color-danger);">*</span>
            </label>
            <textarea 
                name="NoiDung" 
                rows="3" 
                class="stu-form-control" 
                placeholder="Mô tả cụ thể các hạng mục công việc đã triển khai, kết quả đạt được..."
                required
                style="font-size: 13px;"
            ></textarea>
        </div>

        {{-- 4. Khó khăn vướng mắc --}}
        <div class="stu-form-group" style="margin-bottom: 14px;">
            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                Khó khăn & Kiến nghị (Nếu có)
            </label>
            <textarea 
                name="NoiDungKhoKhan" 
                rows="2" 
                class="stu-form-control" 
                placeholder="Nêu rõ các vướng mắc phát sinh cần Hội đồng trường tháo gỡ..."
                style="font-size: 13px;"
            ></textarea>
        </div>

        <!-- Footer buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--color-border);">
            <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>
                <span>Hủy bỏ</span>
            </button>
            <button type="submit" class="stu-btn stu-btn-primary" style="font-weight: 600;">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>Gửi báo cáo tiến độ</span>
            </button>
        </div>
    </form>
</x-hop-thoai>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if(request('create') || $errors->any())
            window.STUModal?.open('createReportModal');
        @endif

        const selectEl = document.querySelector('#modalCreateReportForm select[name="MaPhanCong"]');
        const groupEl = document.getElementById('modal_progress_field_group');
        const gridEl = document.getElementById('modal_progress_evidence_grid');
        const noticeEl = document.getElementById('modal_coop_progress_notice');
        const numEl = document.getElementById('modal_tiendo_input');
        const rangeEl = document.getElementById('modal_tiendo_range');
        const badgeEl = document.getElementById('modal_progress_badge');
        const btnText = document.querySelector('#modalCreateReportForm button[type="submit"] span');

        function syncModalSlider(val) {
            val = Math.max(0, Math.min(100, parseInt(val, 10) || 0));
            if (numEl) numEl.value = val;
            if (rangeEl) rangeEl.value = val;
            if (badgeEl) badgeEl.textContent = val + '%';
        }

        function syncModalRoleMode() {
            const opt = selectEl ? selectEl.options[selectEl.selectedIndex] : null;
            const isCoop = !!(opt && opt.value && opt.getAttribute('data-is-lead') === '0');
            if (groupEl) groupEl.style.display = isCoop ? 'none' : '';
            if (gridEl) gridEl.style.gridTemplateColumns = isCoop ? '1fr' : '1fr 1.5fr';
            if (noticeEl) noticeEl.style.display = isCoop ? 'block' : 'none';
            if (numEl) {
                numEl.disabled = isCoop;
                numEl.required = !isCoop;
            }
            if (rangeEl) rangeEl.disabled = isCoop;
            if (btnText) btnText.textContent = isCoop ? 'Gửi minh chứng hỗ trợ' : 'Gửi báo cáo tiến độ';
        }

        if (numEl && rangeEl) {
            numEl.addEventListener('input', function () { syncModalSlider(this.value); });
            rangeEl.addEventListener('input', function () { syncModalSlider(this.value); });
        }
        if (selectEl) {
            selectEl.addEventListener('change', syncModalRoleMode);
        }
        syncModalRoleMode();
    });
</script>
@endif
@endsection
