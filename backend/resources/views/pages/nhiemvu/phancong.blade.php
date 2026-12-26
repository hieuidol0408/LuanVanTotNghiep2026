{{--
  Trang Phân công Đơn vị Thực hiện Nhiệm vụ (GET /tasks/assignments — NhiemVuWebController@assignments).
  Công dụng: Hiển thị và quản lý các dòng phân công trong bảng `phan_cong_nhiem_vu` (gán đơn vị Chủ trì / Phối hợp và người phụ trách).
--}}
@extends('layouts.chinh')

@section('title', ($selectedTask ? 'Phân Công Đơn Vị Cho Nhiệm Vụ #NV-' . str_pad($selectedTask->MaNhiemVu, 3, '0', STR_PAD_LEFT) : 'Phân Công Đơn Vị Thực Hiện Nhiệm Vụ') . ' - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    @if($selectedTask)
        <x-thanh-dieu-huong :items="[
            'Theo dõi thực hiện nghị quyết' => route('tasks.index'),
            '#NV-' . str_pad($selectedTask->MaNhiemVu, 3, '0', STR_PAD_LEFT) => route('tasks.show', $selectedTask->MaNhiemVu),
            'Phân công đơn vị' => null
        ]" />
    @else
        <x-thanh-dieu-huong :items="[
            'Theo dõi thực hiện nghị quyết' => route('tasks.index'),
            'Phân công đơn vị' => null
        ]" />
    @endif

    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <h1 class="stu-page-title" style="font-size: 22px; font-weight: 800; color: var(--color-primary); margin: 0;">
                @if($selectedTask)
                    Phân Công Đơn Vị Cho Nhiệm Vụ #NV-{{ str_pad($selectedTask->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}
                @else
                    Phân Công Đơn Vị Thực Hiện Nhiệm Vụ
                @endif
            </h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">
                @if($selectedTask)
                    {{ $selectedTask->TenNhiemVu }} — Gán đơn vị chủ trì, đơn vị phối hợp và người phụ trách đầu mối (bảng <code>phan_cong_nhiem_vu</code>).
                @else
                    Quản lý phân công đơn vị chủ trì, đơn vị phối hợp và người phụ trách thực hiện nhiệm vụ theo Nghị quyết (BR-10).
                @endif
            </p>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            @if($selectedTask)
                <a href="{{ route('tasks.show', $selectedTask->MaNhiemVu) }}" class="stu-btn stu-btn-outline" style="height: 36px;">
                    <i class="bi bi-arrow-left"></i>
                    <span>Quay lại #NV-{{ str_pad($selectedTask->MaNhiemVu, 3, '0', STR_PAD_LEFT) }}</span>
                </a>
                <a href="{{ route('tasks.assignments.index') }}" class="stu-btn stu-btn-ghost" style="height: 36px;">
                    <span>Xem tất cả phân công</span>
                </a>
            @else
                <a href="{{ route('tasks.index') }}" class="stu-btn stu-btn-ghost" style="height: 36px;">
                    <i class="bi bi-arrow-left"></i>
                    <span>Quay lại danh sách nhiệm vụ</span>
                </a>
            @endif
        </div>
    </div>

    @php
        $assignableTasks = $tasks->reject(fn ($t) => $t->isCompleted())->values();
        $isSelectedTaskCompleted = $selectedTask && $selectedTask->isCompleted();
    @endphp

    @if($canManageAssignments && $isSelectedTaskCompleted)
        <div class="stu-card stu-mb-6" style="padding: 14px 18px; border-left: 4px solid var(--color-success); background: var(--color-bg-surface); font-size: 13px; color: var(--color-text-secondary);">
            <strong style="color: var(--color-success);">Nhiệm vụ đã hoàn thành:</strong>
            Nhiệm vụ #NV-{{ str_pad($selectedTask->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} đã được nghiệm thu hoàn tất nên hệ thống khóa thao tác thêm, sửa và gỡ phân công đơn vị để bảo toàn lịch sử thực hiện.
        </div>
    @elseif($canManageAssignments)
        {{-- Card Form Phân công đơn vị (1 bảng = 1 Form: phan_cong_nhiem_vu) --}}
        <div class="stu-card stu-mb-6" style="padding: 20px 22px; border-top: 3px solid var(--color-primary); background: var(--color-bg-surface);">
            <h3 style="font-size: 15px; font-weight: 800; color: var(--color-primary); margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-diagram-3"></i>
                <span>Biểu mẫu Phân Công Đơn Vị Thực Hiện Nhiệm Vụ</span>
            </h3>

            <form method="POST" action="{{ route('tasks.assignments.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="assignments">

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">
                        Nhiệm vụ (<code>nhiem_vu</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <select name="MaNhiemVu" id="assignCreateTaskSelect" class="stu-form-control" required style="height: 38px; font-size: 13px; width: 100%; max-width: 100%;">
                        <option value="">-- Chọn nhiệm vụ chưa hoàn thành cần phân công --</option>
                        @foreach($assignableTasks as $tItem)
                            @php
                                $taskLead = $tItem->phanCongNhiemVu->first(fn ($a) => \App\Support\RolePermissions::isLeadAssignment($a));
                                $taskHasLead = (bool) $taskLead;
                                $taskLeadDeptId = $taskLead ? (int) $taskLead->MaDonVi : '';
                                $taskAssignedDeptIds = $tItem->phanCongNhiemVu->pluck('MaDonVi')->map(fn ($v) => (int) $v)->unique()->values()->all();
                            @endphp
                            <option value="{{ $tItem->MaNhiemVu }}"
                                data-has-lead="{{ $taskHasLead ? '1' : '0' }}"
                                data-lead-dept-id="{{ $taskLeadDeptId }}"
                                data-assigned-dept-ids="{{ implode(',', $taskAssignedDeptIds) }}"
                                title="#NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ $tItem->TenNhiemVu }}" {{ (string) old('MaNhiemVu', $selectedTaskId) === (string) $tItem->MaNhiemVu ? 'selected' : '' }}>
                                #NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ \Illuminate\Support\Str::limit($tItem->TenNhiemVu, 75) }}{{ $taskHasLead ? ' [Đã có Chủ trì]' : ' [Chưa có Chủ trì]' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
                    <div class="stu-form-group" style="margin-bottom: 0; min-width: 0;">
                        <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">
                            Đơn vị thực hiện (<code>don_vi</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="MaDonVi" id="assignCreateDeptSelect" class="stu-form-control" required style="height: 38px; font-size: 13px; width: 100%; max-width: 100%;">
                            <option value="">-- Chọn đơn vị có vai trò báo cáo --</option>
                            @foreach(($assignableDepartments ?? $departments) as $dept)
                                @php
                                    $deptLabel = $dept->TenDonVi . (! empty($dept->reporting_role_label) ? ' (' . $dept->reporting_role_label . ')' : '');
                                @endphp
                                <option value="{{ $dept->MaDonVi }}" title="{{ $deptLabel }}" {{ (string) old('MaDonVi') === (string) $dept->MaDonVi ? 'selected' : '' }}>
                                    {{ \Illuminate\Support\Str::limit($deptLabel, 48) }}
                                </option>
                            @endforeach
                        </select>
                        <div id="assignCreateDeptHint" style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: none;"></div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0; min-width: 0;">
                        <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">
                            Vai trò thực hiện <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="VaiTroThucHien" id="assignCreateRoleSelect" class="stu-form-control" required style="height: 38px; font-size: 13px; width: 100%; max-width: 100%;">
                            <option value="Đơn vị chủ trì" {{ old('VaiTroThucHien', 'Đơn vị chủ trì') === 'Đơn vị chủ trì' ? 'selected' : '' }}>Chủ trì — Chịu trách nhiệm báo cáo %</option>
                            <option value="Đơn vị phối hợp" {{ old('VaiTroThucHien') === 'Đơn vị phối hợp' ? 'selected' : '' }}>Phối hợp — Báo cáo/minh chứng hỗ trợ</option>
                        </select>
                        <div id="assignCreateRoleHint" style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px;">
                            Chủ trì chịu trách nhiệm % tiến độ chính; Phối hợp gửi báo cáo/minh chứng hỗ trợ.
                        </div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 0; min-width: 0;">
                        <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">
                            Trạng thái thực hiện
                        </label>
                        <select name="TrangThaiThucHien" class="stu-form-control" style="height: 38px; font-size: 13px; width: 100%; max-width: 100%;">
                            <option value="Chưa thực hiện" {{ old('TrangThaiThucHien') === 'Chưa thực hiện' ? 'selected' : '' }}>Chưa thực hiện</option>
                            <option value="Đang thực hiện" {{ old('TrangThaiThucHien') === 'Đang thực hiện' ? 'selected' : '' }}>Đang thực hiện</option>
                            <option value="Hoàn tất" {{ old('TrangThaiThucHien') === 'Hoàn tất' ? 'selected' : '' }}>Hoàn tất</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; align-items: flex-end; gap: 14px; flex-wrap: wrap;">
                    <div class="stu-form-group" style="margin-bottom: 0; flex: 1 1 280px;">
                        <label class="stu-form-label" style="font-size: 12px; font-weight: 700;">
                            Tên người phụ trách <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input type="text" name="TenNguoiPhuTrach" value="{{ old('TenNguoiPhuTrach') }}" required class="stu-form-control" placeholder="Nhập họ tên cán bộ phụ trách..." style="height: 38px; font-size: 13px;">
                    </div>
                    <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px;">
                        <i class="bi bi-check2-circle"></i>
                        <span>Lưu phân công đơn vị</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Bộ lọc & Bảng danh sách Phân công nhiệm vụ --}}
    <div class="stu-card" style="padding: 18px 20px; background: var(--color-bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
            <h3 style="font-size: 15px; font-weight: 800; color: var(--color-primary); margin: 0;">
                Danh sách Phân Công Đơn Vị ({{ $assignments->total() }})
            </h3>

            <form method="GET" action="{{ route('tasks.assignments.index') }}" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Mã #PC-, #NV-, người phụ trách..." class="stu-form-control" style="height: 34px; flex: 1 1 200px; max-width: 240px; min-width: 150px; font-size: 12.5px;">
                <select name="task_id" class="stu-form-control" style="height: 34px; flex: 1 1 190px; max-width: 230px; min-width: 150px; font-size: 12.5px;">
                    <option value="">-- Tất cả nhiệm vụ --</option>
                    @foreach($tasks as $tItem)
                        <option value="{{ $tItem->MaNhiemVu }}" title="#NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ $tItem->TenNhiemVu }}" {{ (string) $selectedTaskId === (string) $tItem->MaNhiemVu ? 'selected' : '' }}>
                            #NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ \Illuminate\Support\Str::limit($tItem->TenNhiemVu, 28) }}
                        </option>
                    @endforeach
                </select>
                <select name="don_vi_id" class="stu-form-control" style="height: 34px; flex: 1 1 160px; max-width: 190px; min-width: 135px; font-size: 12.5px;">
                    <option value="ALL">-- Tất cả đơn vị --</option>
                    @foreach(($assignableDepartments ?? $departments) as $dept)
                        <option value="{{ $dept->MaDonVi }}" title="{{ $dept->TenDonVi }}" {{ (string) request('don_vi_id') === (string) $dept->MaDonVi ? 'selected' : '' }}>
                            {{ \Illuminate\Support\Str::limit($dept->TenDonVi, 26) }}
                        </option>
                    @endforeach
                </select>
                <select name="role_filter" class="stu-form-control" style="height: 34px; flex: 0 1 155px; max-width: 170px; min-width: 130px; font-size: 12.5px;">
                    <option value="">-- Tất cả vai trò --</option>
                    <option value="LEAD" {{ request('role_filter') === 'LEAD' ? 'selected' : '' }}>Chủ trì</option>
                    <option value="COOP" {{ request('role_filter') === 'COOP' ? 'selected' : '' }}>Phối hợp</option>
                </select>
                <button type="submit" class="stu-btn stu-btn-primary stu-btn-sm" style="height: 34px;">Lọc</button>
                <a href="{{ route('tasks.assignments.index') }}" class="stu-btn stu-btn-ghost stu-btn-sm" style="height: 34px;">Đặt lại</a>
            </form>
        </div>

        <div class="stu-table-wrapper">
            <table class="stu-table">
                <thead>
                    <tr>
                        <th style="width: 85px;">Mã PC</th>
                        <th>Nhiệm vụ &amp; Nghị quyết</th>
                        <th>Đơn vị thực hiện</th>
                        <th style="width: 140px;">Vai trò thực hiện</th>
                        <th>Người phụ trách</th>
                        <th style="width: 135px;">Trạng thái</th>
                        <th style="width: 145px; text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $pc)
                        @php
                            $isLead = in_array(mb_strtoupper(trim((string) $pc->VaiTroThucHien), 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true);
                            $hasReports = $pc->baoCao && $pc->baoCao->isNotEmpty();
                            $isTaskCompleted = $pc->nhiemVu?->isCompleted() ?? false;
                        @endphp
                        <tr>
                            <td style="font-weight: 800; color: var(--color-primary);">#PC-{{ $pc->MaPhanCong }}</td>
                            <td>
                                @if($pc->nhiemVu)
                                    <a href="{{ route('tasks.show', $pc->MaNhiemVu) }}" style="font-weight: 700; color: var(--color-text-primary); text-decoration: none;">
                                        #NV-{{ str_pad($pc->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} — {{ $pc->nhiemVu->TenNhiemVu }}
                                    </a>
                                    @if($pc->nhiemVu->nghiQuyet)
                                        <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 2px;">
                                            Căn cứ: {{ $pc->nhiemVu->nghiQuyet->SoNghiQuyet }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">--</span>
                                @endif
                            </td>
                            <td style="font-weight: 600;">{{ $pc->donVi?->TenDonVi ?? 'Đơn vị #' . $pc->MaDonVi }}</td>
                            <td>
                                @if($isLead)
                                    <span class="stu-badge stu-badge-primary" style="font-weight: 700;">Chủ trì</span>
                                @else
                                    <span class="stu-badge stu-badge-light">Phối hợp</span>
                                @endif
                            </td>
                            <td>{{ $pc->TenNguoiPhuTrach ?: '--' }}</td>
                            <td>
                                @php
                                    $statusText = $pc->TrangThaiThucHien ?: 'Chưa thực hiện';
                                    $statusBadge = match (mb_strtoupper($statusText, 'UTF-8')) {
                                        'HOÀN TẤT', 'COMPLETED' => 'stu-badge-success',
                                        'ĐANG THỰC HIỆN', 'IN_PROGRESS' => 'stu-badge-info',
                                        default => 'stu-badge-neutral',
                                    };
                                @endphp
                                <span class="stu-badge {{ $statusBadge }}">{{ $statusText }}</span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    @if($canManageAssignments && ! $isTaskCompleted)
                                        <button type="button" class="stu-btn stu-btn-secondary stu-btn-xs" data-modal-open="editAssignmentModal-{{ $pc->MaPhanCong }}" title="Chỉnh sửa phân công #PC-{{ $pc->MaPhanCong }}">
                                            Sửa
                                        </button>
                                    @endif
                                    <a href="{{ route('tasks.show', $pc->MaNhiemVu) }}" class="stu-btn stu-btn-outline stu-btn-xs">Xem NV</a>
                                    @if($canManageAssignments && ! $isTaskCompleted && ! $isLead && ! $hasReports)
                                        <form method="POST" action="{{ route('tasks.assignments.destroy', $pc->MaPhanCong) }}" style="margin: 0;" onsubmit="return confirm('Bạn có chắc muốn gỡ phân công đơn vị phối hợp này?');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect_to" value="assignments">
                                            @if($selectedTaskId)
                                                <input type="hidden" name="task_id" value="{{ $selectedTaskId }}">
                                            @endif
                                            <button type="submit" class="stu-btn stu-btn-danger stu-btn-xs">Gỡ</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--color-text-muted);">
                                Chưa có bản ghi phân công đơn vị nào phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="stu-mt-4">
            {{ $assignments->links() }}
        </div>
    </div>

    {{-- Modal Chỉnh sửa từng dòng phân công đơn vị (PHAN_CONG_NHIEM_VU) --}}
    @if($canManageAssignments)
        @foreach($assignments as $pc)
            @if($pc->nhiemVu?->isCompleted())
                @continue
            @endif
            @php
                $isEditLead = in_array(mb_strtoupper(trim((string) $pc->VaiTroThucHien), 'UTF-8'), ['CHỦ TRÌ', 'ĐƠN VỊ CHỦ TRÌ'], true);
            @endphp
            <x-hop-thoai id="editAssignmentModal-{{ $pc->MaPhanCong }}" title="Cập Nhật Phân Công #PC-{{ $pc->MaPhanCong }}" size="md">
                <form method="POST" action="{{ route('tasks.assignments.update', $pc->MaPhanCong) }}">
                    @csrf
                    @method('PUT')
                    @if($selectedTaskId)
                        <input type="hidden" name="filter_task_id" value="{{ $selectedTaskId }}">
                    @endif

                    <div class="stu-form-group" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Nhiệm vụ (<code>MaNhiemVu</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="MaNhiemVu" class="stu-form-control js-edit-assign-task" data-assignment-id="{{ $pc->MaPhanCong }}" required style="height: 38px; font-size: 13px;">
                            @foreach($assignableTasks as $tItem)
                                <option value="{{ $tItem->MaNhiemVu }}" title="#NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ $tItem->TenNhiemVu }}" {{ (int) $pc->MaNhiemVu === (int) $tItem->MaNhiemVu ? 'selected' : '' }}>
                                    #NV-{{ str_pad($tItem->MaNhiemVu, 3, '0', STR_PAD_LEFT) }} - {{ \Illuminate\Support\Str::limit($tItem->TenNhiemVu, 44) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 14px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Đơn vị thực hiện (<code>MaDonVi</code>) <span style="color: var(--color-danger);">*</span>
                        </label>
                        <select name="MaDonVi" class="stu-form-control js-edit-assign-dept" data-assignment-id="{{ $pc->MaPhanCong }}" required style="height: 38px; font-size: 13px;">
                            @php
                                $editDeptOptions = ($assignableDepartments ?? $departments);
                                if ($pc->donVi && ! $editDeptOptions->contains('MaDonVi', $pc->MaDonVi)) {
                                    $editDeptOptions = $editDeptOptions->concat([$pc->donVi]);
                                }
                            @endphp
                            @foreach($editDeptOptions as $dept)
                                @php
                                    $deptLabel = $dept->TenDonVi . (! empty($dept->reporting_role_label) ? ' (' . $dept->reporting_role_label . ')' : '');
                                @endphp
                                <option value="{{ $dept->MaDonVi }}" {{ (int) $pc->MaDonVi === (int) $dept->MaDonVi ? 'selected' : '' }}>
                                    {{ $deptLabel }}
                                </option>
                            @endforeach
                        </select>
                        <div class="js-edit-assign-dept-hint" data-assignment-id="{{ $pc->MaPhanCong }}" style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px; display: none;"></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                                Vai trò thực hiện <span style="color: var(--color-danger);">*</span>
                            </label>
                            <select name="VaiTroThucHien" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                                <option value="Đơn vị chủ trì" {{ $isEditLead ? 'selected' : '' }}>Chủ trì — Chịu trách nhiệm báo cáo %</option>
                                <option value="Đơn vị phối hợp" {{ ! $isEditLead ? 'selected' : '' }}>Phối hợp — Báo cáo/minh chứng hỗ trợ</option>
                            </select>
                        </div>

                        <div class="stu-form-group" style="margin-bottom: 0;">
                            <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                                Trạng thái thực hiện <span style="color: var(--color-danger);">*</span>
                            </label>
                            <select name="TrangThaiThucHien" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                                <option value="Chưa thực hiện" {{ $pc->TrangThaiThucHien === 'Chưa thực hiện' ? 'selected' : '' }}>Chưa thực hiện</option>
                                <option value="Đang thực hiện" {{ $pc->TrangThaiThucHien === 'Đang thực hiện' ? 'selected' : '' }}>Đang thực hiện</option>
                                <option value="Hoàn tất" {{ $pc->TrangThaiThucHien === 'Hoàn tất' ? 'selected' : '' }}>Hoàn tất</option>
                            </select>
                        </div>
                    </div>

                    <div class="stu-form-group" style="margin-bottom: 16px;">
                        <label class="stu-form-label" style="font-size: 12.5px; font-weight: 700;">
                            Tên người phụ trách <span style="color: var(--color-danger);">*</span>
                        </label>
                        <input type="text" name="TenNguoiPhuTrach" value="{{ $pc->TenNguoiPhuTrach }}" required class="stu-form-control" style="height: 38px; font-size: 13px;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid var(--color-border);">
                        <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                        <button type="submit" class="stu-btn stu-btn-primary">Lưu cập nhật</button>
                    </div>
                </form>
            </x-hop-thoai>
        @endforeach
    @endif
</div>

@php
    $taskAssignmentsMap = [];
    foreach ($tasks as $tItem) {
        $taskAssignmentsMap[(string) $tItem->MaNhiemVu] = $tItem->phanCongNhiemVu->map(fn ($a) => [
            'id' => (int) $a->MaPhanCong,
            'deptId' => (string) $a->MaDonVi,
        ])->values()->all();
    }
@endphp

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const taskAssignmentsMap = @json($taskAssignmentsMap);
        const taskSel = document.getElementById('assignCreateTaskSelect');
        const deptSel = document.getElementById('assignCreateDeptSelect');
        const deptHint = document.getElementById('assignCreateDeptHint');
        const roleSel = document.getElementById('assignCreateRoleSelect');
        const roleHint = document.getElementById('assignCreateRoleHint');

        if (taskSel && deptSel && roleSel && roleHint) {
            const masterCreateDepts = Array.from(deptSel.options).map((o) => ({
                value: o.value,
                text: o.textContent,
                title: o.getAttribute('title') || ''
            }));

            function filterCreateDepts() {
                const opt = taskSel.options[taskSel.selectedIndex];
                const hasTask = !!(opt && opt.value !== '');
                const leadDeptId = hasTask ? (opt.getAttribute('data-lead-dept-id') || '').trim() : '';
                const assignedIds = hasTask
                    ? (opt.getAttribute('data-assigned-dept-ids') || '').split(',').map((s) => s.trim()).filter(Boolean)
                    : [];
                const isCoop = roleSel.value === 'Đơn vị phối hợp';
                const excludedIds = hasTask
                    ? (isCoop ? new Set(assignedIds) : new Set(leadDeptId ? [leadDeptId] : []))
                    : new Set();
                const prevVal = deptSel.value;

                deptSel.innerHTML = '';
                let availableCount = 0;
                let hiddenCount = 0;

                masterCreateDepts.forEach((item) => {
                    if (item.value !== '' && excludedIds.has(item.value)) {
                        hiddenCount++;
                        return;
                    }
                    const o = document.createElement('option');
                    o.value = item.value;
                    o.textContent = item.text;
                    if (item.title) o.setAttribute('title', item.title);
                    if (item.value !== '') availableCount++;
                    deptSel.appendChild(o);
                });

                deptSel.value = (prevVal && !excludedIds.has(prevVal)) ? prevVal : '';

                if (deptHint) {
                    if (hasTask && availableCount === 0) {
                        deptHint.style.display = 'block';
                        deptHint.style.color = '#b45309';
                        deptHint.textContent = isCoop
                            ? 'Tất cả đơn vị có thể báo cáo đều đã được phân công cho nhiệm vụ này.'
                            : 'Không còn đơn vị khả dụng khác để thay thế Đơn vị chủ trì.';
                    } else if (hasTask && hiddenCount > 0) {
                        deptHint.style.display = 'block';
                        deptHint.style.color = 'var(--color-text-muted)';
                        deptHint.textContent = isCoop
                            ? 'Đã ẩn các đơn vị đã được phân công trong nhiệm vụ này (gồm Đơn vị chủ trì) để tránh trùng lặp.'
                            : 'Đã ẩn Đơn vị chủ trì hiện tại; chọn một đơn vị khác nếu muốn chuyển vai trò chủ trì.';
                    } else {
                        deptHint.style.display = 'none';
                    }
                }
            }

            function updateRoleHint(autoSelect) {
                const opt = taskSel.options[taskSel.selectedIndex];
                const hasLead = opt && opt.value !== '' && opt.getAttribute('data-has-lead') === '1';
                if (autoSelect && opt && opt.value !== '') {
                    roleSel.value = hasLead ? 'Đơn vị phối hợp' : 'Đơn vị chủ trì';
                }
                if (roleSel.value === 'Đơn vị chủ trì' && hasLead) {
                    roleHint.style.color = '#b45309';
                    roleHint.textContent = 'Lưu ý: Nhiệm vụ này đã có Chủ trì. Nếu lưu, đơn vị Chủ trì cũ sẽ chuyển sang Phối hợp.';
                } else if (roleSel.value === 'Đơn vị phối hợp') {
                    roleHint.style.color = 'var(--color-text-muted)';
                    roleHint.textContent = 'Phối hợp được gửi báo cáo/minh chứng hỗ trợ, không làm thay đổi % tiến độ chính.';
                } else {
                    roleHint.style.color = 'var(--color-text-muted)';
                    roleHint.textContent = 'Chủ trì chịu trách nhiệm cập nhật % tiến độ chính và nghiệm thu nhiệm vụ.';
                }
                filterCreateDepts();
            }

            taskSel.addEventListener('change', function () { updateRoleHint(true); });
            roleSel.addEventListener('change', function () { updateRoleHint(false); });
            updateRoleHint({{ old('VaiTroThucHien') ? 'false' : 'true' }});
        }

        // Lọc động đơn vị trùng lặp trong các Modal Chỉnh sửa phân công
        document.querySelectorAll('.js-edit-assign-task').forEach(function (editTaskSel) {
            const assignId = parseInt(editTaskSel.getAttribute('data-assignment-id') || '0', 10);
            const editDeptSel = document.querySelector('.js-edit-assign-dept[data-assignment-id="' + assignId + '"]');
            const editDeptHint = document.querySelector('.js-edit-assign-dept-hint[data-assignment-id="' + assignId + '"]');
            if (!editDeptSel) return;

            const masterEditDepts = Array.from(editDeptSel.options).map((o) => ({
                value: o.value,
                text: o.textContent
            }));

            function filterEditDepts() {
                const selectedTaskId = String(editTaskSel.value || '');
                const otherAssignedDeptIds = new Set(
                    (taskAssignmentsMap[selectedTaskId] || [])
                        .filter((a) => a.id !== assignId)
                        .map((a) => String(a.deptId))
                );
                const prevVal = editDeptSel.value;

                editDeptSel.innerHTML = '';
                let hiddenCount = 0;

                masterEditDepts.forEach((item) => {
                    if (item.value !== '' && otherAssignedDeptIds.has(item.value)) {
                        hiddenCount++;
                        return;
                    }
                    const o = document.createElement('option');
                    o.value = item.value;
                    o.textContent = item.text;
                    editDeptSel.appendChild(o);
                });

                if (prevVal && !otherAssignedDeptIds.has(prevVal)) {
                    editDeptSel.value = prevVal;
                } else if (editDeptSel.options.length > 0) {
                    editDeptSel.selectedIndex = 0;
                }

                if (editDeptHint) {
                    if (hiddenCount > 0) {
                        editDeptHint.style.display = 'block';
                        editDeptHint.textContent = 'Đã ẩn các đơn vị đang giữ phân công khác trong nhiệm vụ này để tránh trùng lặp.';
                    } else {
                        editDeptHint.style.display = 'none';
                    }
                }
            }

            editTaskSel.addEventListener('change', filterEditDepts);
            filterEditDepts();
        });
    });
</script>
@endsection
