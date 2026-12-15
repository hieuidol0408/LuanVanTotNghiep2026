{{-- Partial: Card Nhiệm vụ phân công ưu tiên theo dõi trên Dashboard --}}
<div class="stu-dash-card">
    <div class="stu-dash-card-header">
        <div class="stu-dash-card-title-wrap">
            <span class="stu-dash-card-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <h3 class="stu-dash-card-title">Nhiệm vụ phân công theo Nghị quyết</h3>
        </div>
        <a href="{{ url('/tasks') }}" class="stu-dash-link">
            <span>Xem tất cả</span>
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>

    @if($trackedTasks->isEmpty())
        <div class="stu-empty-state">
            <div class="stu-empty-title">Không có nhiệm vụ cần hiển thị</div>
            <div class="stu-empty-desc">Tất cả nhiệm vụ đã được nghiệm thu hoặc chưa có phân công mới.</div>
        </div>
    @else
        <div class="stu-dash-list">
            @foreach($trackedTasks as $task)
                @php
                    $assignee = $task->phanCongNhiemVu->firstWhere('VaiTroThucHien', 'CHỦ TRÌ') ?: $task->phanCongNhiemVu->first();
                    $unitName = $assignee?->donVi?->TenDonVi ?: 'Đang cập nhật';
                    $isCompleted = $task->isCompleted();
                    $isOverdue = $task->isOverdue();
                    $isDueSoon = $task->isDueSoon();
                    $normStatus = $task->normalizedStatusKey();
                    $progressVal = $task->currentProgress();
                    $alertInfo = $task->deadlineAlertInfo();

                    if ($isCompleted) {
                        if ($task->isCompletedLate()) {
                            $displayStatus = 'Hoàn thành trễ hạn';
                            $badgeType = 'warning';
                        } else {
                            $displayStatus = 'Đã hoàn thành';
                            $badgeType = 'success';
                        }
                    } elseif ($isOverdue) {
                        $displayStatus = $alertInfo['label'];
                        $badgeType = 'danger';
                    } elseif ($isDueSoon) {
                        $displayStatus = $alertInfo['label'];
                        $badgeType = 'warning';
                    } elseif ($normStatus === 'ASSIGNED') {
                        $displayStatus = 'Chờ tiếp nhận';
                        $badgeType = 'warning';
                    } else {
                        $displayStatus = 'Đang thực hiện';
                        $badgeType = 'info';
                    }
                @endphp
                <div class="stu-dash-item">
                    <div class="stu-dash-item-main">
                        <div class="stu-dash-item-info">
                            <a href="{{ url('/tasks/' . $task->MaNhiemVu) }}" class="stu-dash-item-title" title="{{ $task->TenNhiemVu }}">
                                {{ $task->TenNhiemVu }}
                            </a>
                            <div class="stu-dash-item-sub">
                                <span>{{ $task->nghiQuyet?->SoNghiQuyet ?: 'NQ-HĐT' }}</span>
                                <span>• {{ \Illuminate\Support\Str::limit($unitName, 26) }}</span>
                                <span style="{{ $isOverdue ? 'color: var(--color-danger); font-weight: 600;' : '' }}">
                                    • Hạn: {{ $task->NgayHoanThanh ? $task->NgayHoanThanh->format('d/m/Y') : '—' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="stu-dash-task-progress">
                        <x-thanh-tien-do :value="$progressVal" label="Tiến độ" />
                    </div>

                    <div class="stu-dash-item-side">
                        <x-nhan-trang-thai :status="$displayStatus" :type="$badgeType" />
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
