{{-- Giao diện chỉnh sửa thông tin nhiệm vụ nghị quyết (khớp lược đồ NHIEM_VU). --}}
@extends('layouts.chinh')

@section('title', 'Chỉnh sửa Nhiệm vụ - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-mb-6">
        <x-thanh-dieu-huong :items="[
            'Quản lý Nhiệm vụ' => route('tasks.index'),
            '#' . $task->MaNhiemVu => route('tasks.show', $task->MaNhiemVu),
            'Chỉnh sửa' => null
        ]" />
        <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 8px 0 0 0;">
            Cập nhật Thông tin Nhiệm vụ #{{ $task->MaNhiemVu }}
        </h1>
    </div>

    @if ($errors->any())
        <x-canh-bao type="danger" :dismissible="true" class="stu-mb-6">
            <div style="font-weight: 700; margin-bottom: 4px;">Vui lòng kiểm tra lại thông tin:</div>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-canh-bao>
    @endif

    <div style="display: flex; justify-content: center; padding: 10px 0 30px 0;">
        <div class="stu-card" style="width: 100%; max-width: 860px; padding: 32px 36px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04), 0 0 0 1px rgba(0, 0, 0, 0.06); background: var(--color-bg-surface);">
            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 16px; margin-bottom: 20px; border-bottom: 1px solid var(--color-border);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="width: 36px; height: 36px; border-radius: 8px; background: rgba(0, 58, 140, 0.1); display: flex; align-items: center; justify-content: center; color: var(--color-primary);">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </span>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 700; color: var(--color-text-main); margin: 0;">Chỉnh sửa Nhiệm vụ #{{ $task->MaNhiemVu }}</h2>
                        <p style="font-size: 12px; color: var(--color-text-muted); margin: 2px 0 0 0;">Cập nhật tiến độ, nội dung và thời hạn thực hiện</p>
                    </div>
                </div>
                <a href="{{ route('tasks.show', $task->MaNhiemVu) }}" class="stu-btn stu-btn-ghost stu-btn-sm" style="font-size: 12px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Đóng</span>
                </a>
            </div>

            <form method="POST" action="{{ route('tasks.update', $task->MaNhiemVu) }}">
                @csrf
                @method('PUT')

                <div class="stu-form-group stu-mb-4">
                    <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Nghị quyết căn cứ ban hành <span style="color: var(--color-danger);">*</span></label>
                    <select name="MaNghiQuyet" class="stu-form-control" required>
                        <option value="">-- Chọn Nghị quyết căn cứ --</option>
                        @foreach(($resolutions ?? \App\Models\NghiQuyet::availableForTaskAssignment()) as $res)
                            <option value="{{ $res->MaNghiQuyet }}"
                                title="{{ $res->SoNghiQuyet }} - {{ $res->TrichYeu }} ({{ $res->TrangThai }})"
                                {{ old('MaNghiQuyet', $task->MaNghiQuyet) == $res->MaNghiQuyet ? 'selected' : '' }}>
                                {{ $res->SoNghiQuyet }} - {{ \Illuminate\Support\Str::limit($res->TrichYeu, 65) }} ({{ $res->TrangThai }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="stu-form-group stu-mb-4">
                    <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Tên nhiệm vụ <span style="color: var(--color-danger);">*</span></label>
                    <input type="text" name="TenNhiemVu" value="{{ old('TenNhiemVu', $task->TenNhiemVu) }}" class="stu-form-control" required>
                </div>

                <div class="stu-form-group stu-mb-4">
                    <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Nội dung chi tiết <span style="color: var(--color-danger);">*</span></label>
                    <textarea name="NoiDung" rows="4" class="stu-form-control @error('NoiDung') is-invalid @enderror" required>{{ old('NoiDung', $task->NoiDung) }}</textarea>
                </div>

                @php
                    $canAdjustProgress = Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'ADMIN'], true);
                @endphp
                <div class="stu-grid" style="grid-template-columns: {{ $canAdjustProgress ? '1fr 1fr 1fr' : '1fr 1fr' }}; gap: 16px;" class="stu-mb-5">
                    <div class="stu-form-group">
                        <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Ngày giao nhiệm vụ <span style="color: var(--color-danger);">*</span></label>
                        <input type="date" name="NgayGiao" 
                               value="{{ old('NgayGiao', $task->NgayGiao ? \Carbon\Carbon::parse($task->NgayGiao)->format('Y-m-d') : '') }}" 
                               class="stu-form-control" required>
                    </div>

                    <div class="stu-form-group">
                        <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Hạn hoàn thành <span style="color: var(--color-danger);">*</span></label>
                        <input type="date" name="NgayHoanThanh" 
                               value="{{ old('NgayHoanThanh', $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('Y-m-d') : '') }}" 
                               class="stu-form-control" required>
                    </div>

                    @if($canAdjustProgress)
                        <div class="stu-form-group">
                            <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Trạng thái nhiệm vụ <span style="color: var(--color-danger);">*</span></label>
                            <select id="edit_page_status_select" name="TrangThai" class="stu-form-control" required>
                                <option value="ASSIGNED" {{ old('TrangThai', $task->TrangThai) === 'ASSIGNED' ? 'selected' : '' }}>Chưa thực hiện (ASSIGNED)</option>
                                <option value="IN_PROGRESS" {{ old('TrangThai', $task->TrangThai) === 'IN_PROGRESS' ? 'selected' : '' }}>Đang thực hiện (IN_PROGRESS)</option>
                                <option value="COMPLETED" {{ old('TrangThai', $task->TrangThai) === 'COMPLETED' ? 'selected' : '' }}>Đã hoàn tất (COMPLETED)</option>
                                <option value="OVERDUE" {{ old('TrangThai', $task->TrangThai) === 'OVERDUE' ? 'selected' : '' }}>Quá hạn (OVERDUE)</option>
                            </select>
                        </div>
                    @endif
                </div>

                @if($canAdjustProgress)
                    @php $currentEditProgress = $task->currentProgress(); @endphp
                    <div style="background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 10px; padding: 14px 16px; margin-top: 16px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                            <label for="edit_page_tiendo_input" class="stu-form-label" style="font-size: 13px; font-weight: 700; margin: 0;">
                                Tiến độ thực hiện (%) — tự động đồng bộ Báo cáo tiến độ
                            </label>
                            <span id="edit_page_progress_badge" style="font-size: 12px; font-weight: 800; color: var(--color-primary); background: rgba(0, 43, 91, 0.08); padding: 2px 10px; border-radius: 999px;">
                                {{ old('TienDo', $currentEditProgress) }}%
                            </span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <input type="number" id="edit_page_tiendo_input" name="TienDo" min="0" max="100"
                                   value="{{ old('TienDo', $currentEditProgress) }}"
                                   class="stu-form-control" style="width: 90px; font-weight: 700; text-align: center;">
                            <input type="range" id="edit_page_tiendo_range" min="0" max="100"
                                   value="{{ old('TienDo', $currentEditProgress) }}"
                                   class="stu-form-range" style="flex: 1; accent-color: var(--color-primary);">
                        </div>
                    </div>
                @else
                    <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 10px 14px; margin-top: 16px; font-size: 12.5px; color: #92400E;">
                        <strong>Quy định BR-10:</strong> Chỉ Chủ tịch hoặc Thư ký Hội đồng trường mới có thẩm quyền điều chỉnh trực tiếp <strong>% tiến độ</strong> và chốt <strong>hoàn thành nhiệm vụ</strong>.
                    </div>
                @endif

                <div class="stu-flex stu-items-center stu-justify-between" style="border-top: 1px solid var(--color-border); padding-top: 20px; margin-top: 20px;">
                    <a href="{{ route('tasks.show', $task->MaNhiemVu) }}" class="stu-btn stu-btn-ghost">Hủy bỏ</a>
                    <button type="submit" class="stu-btn stu-btn-primary" style="padding: 10px 24px;">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('edit_page_tiendo_input');
        const range = document.getElementById('edit_page_tiendo_range');
        const badge = document.getElementById('edit_page_progress_badge');
        const statusSelect = document.getElementById('edit_page_status_select');

        function sync(val, syncStatus = true) {
            val = Math.max(0, Math.min(100, parseInt(val, 10) || 0));
            if (input) input.value = val;
            if (range) range.value = val;
            if (badge) badge.textContent = val + '%';
            if (syncStatus && statusSelect) {
                if (val === 100) statusSelect.value = 'COMPLETED';
                else if (val > 0 && (statusSelect.value === 'ASSIGNED' || statusSelect.value === 'COMPLETED')) statusSelect.value = 'IN_PROGRESS';
                else if (val === 0 && (statusSelect.value === 'IN_PROGRESS' || statusSelect.value === 'COMPLETED')) statusSelect.value = 'ASSIGNED';
            }
        }
        if (input && range) {
            input.addEventListener('input', function () { sync(this.value, true); });
            range.addEventListener('input', function () { sync(this.value, true); });
        }
        if (statusSelect) {
            statusSelect.addEventListener('change', function () {
                if (this.value === 'COMPLETED') sync(100, false);
                else if (this.value === 'ASSIGNED') sync(0, false);
            });
        }
    });
</script>
@endsection
