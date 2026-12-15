{{--
  Trang Chi tiết & Phê duyệt Báo cáo Tiến độ (GET /task-reports/{id} — BaoCaoWebController@show / @review).
  Công dụng: Xem % tiến độ, khó khăn vướng mắc, tệp minh chứng đính kèm và form Thư ký/Chủ tịch Phê duyệt (hoặc Từ chối yêu cầu bổ sung).
--}}
@extends('layouts.chinh')

@section('title', 'Chi tiết Báo cáo Tiến độ #BC-' . $report->MaBaoCao . ' - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    {{-- Header & Breadcrumb --}}
    <x-thanh-dieu-huong :items="[
        ['label' => 'Quản lý Nhiệm vụ', 'url' => route('tasks.index')],
        ['label' => 'Báo cáo Tiến độ', 'url' => route('task-reports.index')],
        ['label' => '#BC-' . $report->MaBaoCao, 'url' => null]
    ]" />

    <div class="stu-page-header stu-mb-6" style="align-items: flex-start;">
        <div class="stu-page-title-group">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <h1 style="margin: 0; white-space: nowrap;">
                    Báo cáo Tiến độ <span style="color: var(--color-primary);">#BC-{{ $report->MaBaoCao }}</span>
                </h1>
                @if($report->TrangThaiXacNhan === 'APPROVED')
                    <span class="stu-badge stu-badge-success" style="font-size: 12.5px; padding: 6px 12px; white-space: nowrap;">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Đã phê duyệt (APPROVED)</span>
                    </span>
                @elseif($report->TrangThaiXacNhan === 'REJECTED')
                    <span class="stu-badge stu-badge-danger" style="font-size: 12.5px; padding: 6px 12px; white-space: nowrap;">
                        <i class="bi bi-x-circle-fill"></i>
                        <span>Yêu cầu bổ sung (REJECTED)</span>
                    </span>
                @else
                    <span class="stu-badge stu-badge-warning" style="font-size: 12.5px; padding: 6px 12px; white-space: nowrap;">
                        <i class="bi bi-hourglass-split"></i>
                        <span>Chờ kiểm tra</span>
                    </span>
                @endif
            </div>
        </div>

        <div class="stu-page-actions">
            @if(Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'VICE_CHAIR', 'ADMIN']))
                <button type="button" class="stu-btn stu-btn-primary" data-modal-open="reviewReportModal">
                    <i class="bi bi-shield-check"></i>
                    <span>Thẩm định &amp; Phê duyệt</span>
                </button>
            @endif
            @if($report->phanCongNhiemVu?->nhiemVu)
                <a href="{{ route('tasks.show', $report->phanCongNhiemVu->nhiemVu->MaNhiemVu) }}" class="stu-btn stu-btn-secondary">
                    <i class="bi bi-arrow-left"></i>
                    <span>Về chi tiết nhiệm vụ</span>
                </a>
            @endif
        </div>
    </div>

    <div class="stu-detail-grid-2-1">
        {{-- Cột trái: Nội dung báo cáo & Tệp minh chứng --}}
        <div class="stu-flex stu-flex-col stu-gap-6" style="min-width: 0;">
            {{-- Card Tiến độ --}}
            <div class="stu-card" style="padding: 22px 24px; margin-bottom: 0;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-percent" style="color: var(--color-primary);"></i>
                        <span>Tiến độ báo cáo ghi nhận</span>
                    </h3>
                    <span style="font-size: 26px; font-weight: 800; color: {{ $report->TienDo >= 100 ? 'var(--color-success)' : 'var(--color-primary)' }};">
                        {{ $report->TienDo }}%
                    </span>
                </div>

                <div class="stu-progress-track" style="height: 12px;">
                    <div class="stu-progress-fill" style="width: {{ $report->TienDo }}%; background-color: {{ $report->TienDo >= 100 ? 'var(--color-success)' : 'var(--color-primary)' }};"></div>
                </div>
            </div>

            {{-- Card Nội dung chi tiết --}}
            <div class="stu-card" style="padding: 24px; margin-bottom: 0;">
                <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0 0 14px 0; padding-bottom: 12px; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; gap: 8px;">
                    <i class="bi bi-file-earmark-text" style="color: var(--color-primary);"></i>
                    <span>Kết quả công việc đã thực hiện</span>
                </h3>
                <div style="color: var(--color-text-body); font-size: 14px; line-height: 1.75; white-space: pre-line; margin-bottom: 18px;">
                    {{ $report->NoiDung }}
                </div>

                @if($report->NoiDungKhoKhan)
                    <h4 style="font-size: 13.5px; font-weight: 700; color: var(--color-danger); margin: 0 0 8px 0; display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-exclamation-circle"></i>
                        <span>Khó khăn, vướng mắc &amp; Đề xuất:</span>
                    </h4>
                    <div style="padding: 12px 14px; border-radius: 8px; background: var(--color-danger-bg); border: 1px solid var(--color-danger-border); color: var(--color-danger-text); font-size: 13.5px; white-space: pre-line; margin-bottom: 18px;">
                        {{ $report->NoiDungKhoKhan }}
                    </div>
                @endif

                {{-- Tệp minh chứng đính kèm --}}
                <h4 style="font-size: 14px; font-weight: 700; color: var(--color-text-main); margin: 0 0 12px 0; padding-top: 14px; border-top: 1px solid var(--color-border); display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-paperclip" style="color: var(--color-primary);"></i>
                    <span>Tệp minh chứng đính kèm:</span>
                </h4>
                @if($report->taiLieu->isNotEmpty())
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        @foreach($report->taiLieu as $doc)
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 14px; border-radius: 8px; background: var(--color-bg-subtle); border: 1px solid var(--color-border);">
                                <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                                    <i class="bi bi-file-earmark-arrow-down" style="font-size: 20px; color: var(--color-primary); flex-shrink: 0;"></i>
                                    <div style="min-width: 0;">
                                        <div style="font-weight: 600; color: var(--color-text-main); font-size: 13.5px; word-break: break-word;">{{ $doc->TenTaiLieu }}</div>
                                        <div style="font-size: 12px; color: var(--color-text-muted);">{{ $doc->DungLuong ? ($doc->DungLuong > 1024 ? number_format($doc->DungLuong / 1024, 1) : $doc->DungLuong) . ' KB' : 'Tài liệu' }} • {{ $doc->NgayTaiLen ? \Carbon\Carbon::parse($doc->NgayTaiLen)->format('d/m/Y H:i') : '' }}</div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                                    <a href="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                       class="stu-btn stu-btn-secondary stu-btn-sm btn-view-doc"
                                       data-doc-id="{{ $doc->MaTaiLieu }}"
                                       data-doc-title="{{ $doc->TenTaiLieu }}"
                                       data-doc-ext="{{ strtolower($doc->DinhDang ?? pathinfo($doc->DuongDan, PATHINFO_EXTENSION)) }}"
                                       data-view-url="{{ route('documents.view', $doc->MaTaiLieu) }}"
                                       data-preview-url="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                       data-download-url="{{ route('documents.download', $doc->MaTaiLieu) }}">
                                        <i class="bi bi-eye"></i>
                                        <span>Xem</span>
                                    </a>
                                    <a href="{{ route('documents.download', $doc->MaTaiLieu) }}" class="stu-btn stu-btn-outline stu-btn-sm">
                                        <i class="bi bi-download"></i>
                                        <span>Tải về</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="font-size: 13px; color: var(--color-text-muted); font-style: italic; margin: 0;">Báo cáo không đính kèm tệp văn bản bổ sung.</p>
                @endif
            </div>

            {{-- Thẩm định & Phê duyệt (Dành cho Thư ký, Chủ tịch Hội đồng) --}}
            @if(Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'VICE_CHAIR', 'ADMIN']))
                <div class="stu-card" style="padding: 24px; border-top: 4px solid var(--color-primary); margin-bottom: 0;">
                    <h3 style="font-size: 16px; font-weight: 700; color: var(--color-text-main); margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-shield-check" style="color: var(--color-primary);"></i>
                        <span>Thẩm định &amp; Phê duyệt Báo cáo Tiến độ (BR-10)</span>
                    </h3>

                    <form method="POST" action="{{ route('task-reports.review', $report->MaBaoCao) }}">
                        @csrf

                        <div class="stu-form-group stu-mb-4">
                            <label class="stu-form-label" style="font-weight: 600;">Ý kiến thẩm định / Ghi chú phản hồi</label>
                            <textarea name="GhiChu" rows="3" class="stu-form-control"
                                      placeholder="Nhập nhận xét, ý kiến chỉ đạo hoặc lý do yêu cầu điều chỉnh báo cáo...">{{ old('GhiChu', $report->GhiChu) }}</textarea>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
                            <button type="submit" name="action" value="reject" class="stu-btn stu-btn-danger">
                                <i class="bi bi-x-circle"></i>
                                <span>Yêu cầu bổ sung</span>
                            </button>
                            <button type="submit" name="action" value="approve" class="stu-btn stu-btn-primary" style="background: var(--color-success); border-color: var(--color-success);">
                                <i class="bi bi-check2-circle"></i>
                                <span>Phê duyệt báo cáo</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        {{-- Cột phải: Thông tin liên kết --}}
        <div class="stu-flex stu-flex-col stu-gap-6" style="min-width: 0;">
            {{-- Thông tin nhiệm vụ liên quan --}}
            @php
                $assignment = $report->phanCongNhiemVu;
                $task = $assignment?->nhiemVu;
            @endphp
            <div class="stu-card" style="padding: 20px; margin-bottom: 0;">
                <h4 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-text-secondary); margin: 0 0 12px 0; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-list-task"></i>
                    <span>Nhiệm vụ liên quan</span>
                </h4>

                @if($task)
                    <div style="font-size: 14.5px; font-weight: 700; margin-bottom: 8px;">
                        <a href="{{ route('tasks.show', $task->MaNhiemVu) }}" style="color: var(--color-text-main); text-decoration: none;">
                            {{ $task->TenNhiemVu }}
                        </a>
                    </div>

                    @if($task->nghiQuyet)
                        <div style="font-size: 12.5px; color: var(--color-text-muted); margin-bottom: 6px;">
                            <i class="bi bi-file-earmark-check" style="color: var(--color-primary);"></i>
                            Căn cứ: <strong>{{ $task->nghiQuyet->SoNghiQuyet }}</strong>
                        </div>
                    @endif

                    <div style="font-size: 12.5px; color: var(--color-text-muted);">
                        <i class="bi bi-clock"></i>
                        Hạn hoàn thành: {{ $task->NgayHoanThanh ? \Carbon\Carbon::parse($task->NgayHoanThanh)->format('d/m/Y') : '--' }}
                    </div>
                @else
                    <div style="font-size: 13px; color: var(--color-text-muted); font-style: italic;">Không có thông tin nhiệm vụ.</div>
                @endif
            </div>

            {{-- Đơn vị và Người nộp --}}
            <div class="stu-card" style="padding: 20px; margin-bottom: 0;">
                <h4 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-text-secondary); margin: 0 0 10px 0; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-building"></i>
                    <span>Đơn vị thực hiện</span>
                </h4>

                <div style="font-weight: 700; font-size: 14px; color: var(--color-text-main);">{{ $assignment?->donVi?->TenDonVi ?? 'Chưa xác định' }}</div>
                <div style="font-size: 12.5px; color: var(--color-text-muted); margin-top: 6px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <span>Vai trò:</span>
                    <span class="stu-badge stu-badge-neutral">{{ $assignment?->VaiTroThucHien }}</span>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--color-border); margin: 14px 0;">

                <h4 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-text-secondary); margin: 0 0 8px 0; display: flex; align-items: center; gap: 6px;">
                    <i class="bi bi-person"></i>
                    <span>Người nộp báo cáo</span>
                </h4>
                <div style="font-weight: 600; font-size: 13.5px; color: var(--color-text-main);">{{ $report->nguoiDung?->HoTen ?? 'Cán bộ' }}</div>
                @if($report->nguoiDung?->email)
                    <div style="font-size: 12.5px; color: var(--color-text-muted);">{{ $report->nguoiDung->email }}</div>
                @endif
                <div style="font-size: 12.5px; color: var(--color-text-muted); margin-top: 6px;">
                    <i class="bi bi-calendar-event"></i> Ngày gửi: {{ $report->NgayBaoCao ? \Carbon\Carbon::parse($report->NgayBaoCao)->format('d/m/Y') : '--' }}
                </div>
            </div>

            {{-- Trạng thái Thẩm định hiện tại --}}
            @if($report->NgayXacNhan)
                <div class="stu-card" style="padding: 20px; background: var(--color-bg-subtle); margin-bottom: 0;">
                    <h4 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-text-secondary); margin: 0 0 8px 0; display: flex; align-items: center; gap: 6px;">
                        <i class="bi bi-journal-check"></i>
                        <span>Kết quả thẩm định</span>
                    </h4>
                    <div style="font-size: 12.5px; color: var(--color-text-muted);">
                        Ngày thẩm định: {{ \Carbon\Carbon::parse($report->NgayXacNhan)->format('d/m/Y') }}
                    </div>
                    @if($report->GhiChu)
                        <div style="font-size: 13px; margin-top: 10px; padding: 10px 12px; background: var(--color-bg-surface); border-radius: 8px; border: 1px solid var(--color-border); color: var(--color-text-body);">
                            <strong>Ý kiến phản hồi:</strong> {{ $report->GhiChu }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

@if(Auth::user() && in_array(Auth::user()->role, ['SECRETARY', 'CHAIR', 'VICE_CHAIR', 'ADMIN']))
    {{-- Modal Thẩm định & Phê duyệt Báo cáo --}}
    <x-hop-thoai id="reviewReportModal" title="Thẩm định & Phê duyệt Báo cáo Tiến độ #BC-{{ $report->MaBaoCao }}" size="md">
        <form method="POST" action="{{ route('task-reports.review', $report->MaBaoCao) }}">
            @csrf

            <div style="background: var(--color-bg-subtle); padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;">
                <div><strong>Nhiệm vụ:</strong> {{ $report->phanCongNhiemVu?->nhiemVu?->TenNhiemVu }}</div>
                <div style="margin-top: 4px;"><strong>Đơn vị báo cáo:</strong> {{ $report->phanCongNhiemVu?->donVi?->TenDonVi }}</div>
                <div style="margin-top: 4px;"><strong>Mức độ tiến độ ghi nhận:</strong> <span style="font-weight: 700; color: var(--color-primary);">{{ $report->TienDo }}%</span></div>
            </div>

            <div class="stu-form-group stu-mb-4">
                <label class="stu-form-label" style="font-size: 13px; font-weight: 700;">Ý kiến thẩm định / Ghi chú chỉ đạo</label>
                <textarea name="GhiChu" rows="4" class="stu-form-control" placeholder="Nhập ý kiến thẩm định, đánh giá chất lượng hoàn thành hoặc yêu cầu giải trình thêm...">{{ old('GhiChu', $report->GhiChu) }}</textarea>
            </div>

            <div class="stu-flex stu-items-center stu-justify-between" style="border-top: 1px solid var(--color-border); padding-top: 16px;">
                <button type="button" class="stu-btn stu-btn-ghost" data-modal-close>Đóng</button>
                <div class="stu-flex stu-gap-2">
                    <button type="submit" name="action" value="reject" class="stu-btn stu-btn-danger">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Yêu cầu bổ sung</span>
                    </button>
                    <button type="submit" name="action" value="approve" class="stu-btn stu-btn-success">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Phê duyệt báo cáo</span>
                    </button>
                </div>
            </div>
        </form>
    </x-hop-thoai>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('review') === '1' || urlParams.get('edit') === '1') {
            if (window.STUModal) {
                window.STUModal.open('reviewReportModal');
            }
        }
    });
</script>
@endsection
