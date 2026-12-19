{{--
  Trang Kho Văn bản & Tài liệu số (GET /documents — TaiLieuWebController@index).
  Công dụng: Tập trung tra cứu toàn bộ tệp PDF/Word/Excel/PPTX từ các phân hệ, nút Xem trước trong modal/tab mới và Tải về có kiểm soát quyền.
--}}
@extends('layouts.chinh')

@section('title', 'Kho Tài liệu & Văn bản số - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    @php
        $canManageDocs = auth()->user() && in_array(auth()->user()->role, ['CHAIR', 'SECRETARY', 'ADMIN']);
        $docTypeOptions = [
            'PUBLIC_AGENDA' => 'Công khai phiên họp (PUBLIC_AGENDA)',
            'REGULATION' => 'Quy chế - Quy định (REGULATION)',
            'INTERNAL' => 'Nội bộ HĐT (INTERNAL)',
            'Tài liệu chung' => 'Tài liệu chung',
            'Kịch bản họp' => 'Kịch bản họp',
            'Biên bản họp' => 'Biên bản họp',
            'Tờ trình đính kèm' => 'Tờ trình đính kèm',
            'Văn bản Nghị quyết chính thức' => 'Văn bản Nghị quyết chính thức',
            'Minh chứng báo cáo' => 'Minh chứng báo cáo',
        ];
    @endphp
    <div class="stu-page-header stu-flex stu-items-center stu-justify-between stu-mb-6" style="gap: 14px; flex-wrap: wrap;">
        <div>
            <x-thanh-dieu-huong :items="['Kho tài liệu số' => null]" />
            <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 0;">Kho Văn bản &amp; Tài liệu số Hội đồng trường</h1>
            <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Quản lý hồ sơ, nghị quyết, biên bản và tài liệu phiên họp (Bảng <code>TAI_LIEU</code> — BR-05, BR-06)</p>
        </div>
        @if($canManageDocs)
            <button type="button" class="stu-btn stu-btn-primary" data-modal-open="addDocumentModal" style="height: 38px; font-weight: 600;">
                <i class="bi bi-file-earmark-plus"></i>
                <span>Thêm tài liệu mới</span>
            </button>
        @endif
    </div>

    @if ($errors->any())
        <div class="stu-alert stu-alert-danger stu-mb-4" style="padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 4px;">Không thể lưu thông tin Tài liệu:</div>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bộ lọc & Tìm kiếm --}}
    <div class="stu-card stu-mb-6" style="padding: 20px 24px; border-radius: 12px; border: 1px solid var(--color-border); box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); background: var(--color-bg-surface);">
        <form method="GET" action="{{ route('documents.index') }}" class="stu-grid" style="grid-template-columns: 2fr 1.5fr auto auto; gap: 14px; align-items: flex-end;">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <span>Tìm kiếm tài liệu</span>
                </label>
                <div style="position: relative;">
                    <svg width="15" height="15" fill="none" stroke="#94A3B8" stroke-width="2" viewBox="0 0 24 24" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" value="{{ request('search') }}" class="stu-form-control" style="padding-left: 36px;" placeholder="Mã tài liệu (#TL-...), tên văn bản...">
                </div>
            </div>
            <div class="stu-form-group" style="margin-bottom: 0;">
                <label class="stu-form-label">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Cấp độ bảo mật / Phân loại</span>
                </label>
                <select name="type" class="stu-form-control">
                    <option value="">-- Tất cả phân loại --</option>
                    @foreach($types as $tp)
                        <option value="{{ $tp }}" {{ request('type') == $tp ? 'selected' : '' }}>
                            {{ $tp === 'INTERNAL' ? 'Nội bộ HĐT' : ($tp === 'PUBLIC_AGENDA' ? 'Công khai phiên họp' : ($tp === 'REGULATION' ? 'Quy chế - Quy định' : $tp)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="submit" class="stu-btn stu-btn-primary" style="height: 38px; padding: 0 18px; font-weight: 600; box-shadow: 0 1px 2px 0 rgba(0, 58, 140, 0.2);">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lọc</span>
                </button>
            </div>
            <div>
                <a href="{{ route('documents.index') }}" class="stu-btn stu-btn-ghost" style="height: 38px; padding: 0 14px;" title="Đặt lại bộ lọc về mặc định">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Đặt lại</span>
                </a>
            </div>
        </form>
    </div>

    {{-- Danh sách tài liệu dạng lưới Card --}}
    <div class="row g-3">
        @forelse($documents as $doc)
            @php
                $isInternal = $doc->LoaiTaiLieu === 'INTERNAL';
                $canDownload = !$isInternal || $isCouncilMember;
                $typeLabel = $doc->LoaiTaiLieu === 'INTERNAL'
                    ? 'Nội bộ HĐT'
                    : ($doc->LoaiTaiLieu === 'PUBLIC_AGENDA'
                        ? 'Công khai phiên họp'
                        : ($doc->LoaiTaiLieu === 'REGULATION'
                            ? 'Quy chế - Quy định'
                            : ($doc->LoaiTaiLieu ?: 'Tài liệu chung')));
                $shortExt = strtoupper(str_replace('application/', '', (string) ($doc->DinhDang ?: pathinfo((string) $doc->DuongDan, PATHINFO_EXTENSION))));
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge {{ $isInternal ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }}">
                                <i class="bi {{ $isInternal ? 'bi-lock-fill' : 'bi-file-earmark-text' }} me-1"></i>
                                {{ $typeLabel }}
                            </span>
                            <span class="small text-muted">#TL-{{ $doc->MaTaiLieu }}</span>
                        </div>

                        <h6 class="fw-bold text-dark mb-2 text-truncate" title="{{ $doc->TenTaiLieu }}">
                            {{ $doc->TenTaiLieu }}
                        </h6>

                        <div class="small text-muted mb-3 flex-grow-1">
                            <div><i class="bi bi-person me-1"></i>{{ $doc->nguoiDung?->HoTen ?? 'Ban Thư ký HĐT' }}</div>
                            <div><i class="bi bi-calendar3 me-1"></i>{{ $doc->NgayTaiLen ? \Carbon\Carbon::parse($doc->NgayTaiLen)->format('d/m/Y H:i') : '--' }}</div>
                            <div><i class="bi bi-hdd me-1"></i>{{ $shortExt ?: 'FILE' }} &bull; {{ $doc->DungLuong ? round($doc->DungLuong / 1024, 1) . ' KB' : 'Tệp đính kèm' }}</div>
                        </div>

                        <div class="pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                            @if($canDownload)
                                <button type="button" 
                                        class="btn btn-sm btn-primary flex-grow-1 btn-view-doc" 
                                        data-doc-id="{{ $doc->MaTaiLieu }}" 
                                        data-doc-title="{{ $doc->TenTaiLieu }}" 
                                        data-doc-ext="{{ strtolower($doc->DinhDang ?? pathinfo($doc->DuongDan, PATHINFO_EXTENSION)) }}" 
                                        data-view-url="{{ route('documents.view', $doc->MaTaiLieu) }}"
                                        data-preview-url="{{ route('documents.preview', $doc->MaTaiLieu) }}"
                                        data-download-url="{{ route('documents.download', $doc->MaTaiLieu) }}">
                                    <i class="bi bi-eye me-1"></i> Xem trực tiếp
                                </button>
                                <a href="{{ route('documents.download', $doc->MaTaiLieu) }}" class="btn btn-sm btn-outline-secondary" title="Tải về máy tính">
                                    <i class="bi bi-download"></i>
                                </a>
                            @else
                                <button class="btn btn-sm btn-light text-muted flex-grow-1" disabled title="Tài liệu nội bộ chỉ dành cho thành viên HĐT">
                                    <i class="bi bi-shield-lock me-1"></i> Hạn chế quyền xem
                                </button>
                            @endif
                            @if($canManageDocs)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-modal-open="editDocumentModal-{{ $doc->MaTaiLieu }}" title="Cập nhật tài liệu">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('documents.destroy', $doc->MaTaiLieu) }}" style="margin:0;" onsubmit="return confirm('Bạn có chắc chắn muốn ẩn tài liệu này khỏi giao diện không? (Dữ liệu vẫn được bảo toàn trong hệ thống)');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Ẩn tài liệu (Bảo toàn dữ liệu)">
                                        <i class="bi bi-eye-slash"></i> Ẩn
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-folder-x display-5 d-block mb-3"></i>
                Không tìm thấy tài liệu nào phù hợp với điều kiện tìm kiếm.
            </div>
        @endforelse
    </div>

    <div class="stu-mt-6" style="width: 100%;">
        {{ $documents->links() }}
    </div>
</div>

@if($canManageDocs)
    {{-- Modal Thêm Tài liệu mới (Đầy đủ thuộc tính bảng TAI_LIEU) --}}
    <x-hop-thoai id="addDocumentModal" title="Thêm Tài Liệu Mới (TAI_LIEU)" size="md">
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Tên tài liệu (<code>TenTaiLieu</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <input type="text" name="TenTaiLieu" id="addDocTitleInput" required value="{{ old('TenTaiLieu') }}"
                       class="stu-form-control" placeholder="Ví dụ: Quy chế tổ chức và hoạt động HĐT STU 2026" style="height: 38px; font-size: 13px;">
            </div>

            <div class="stu-form-group" style="margin-bottom: 14px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Loại tài liệu / Cấp bảo mật (<code>LoaiTaiLieu</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <select name="LoaiTaiLieu" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                    @foreach($docTypeOptions as $val => $lbl)
                        <option value="{{ $val }}" {{ old('LoaiTaiLieu', 'PUBLIC_AGENDA') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="stu-form-group" style="margin-bottom: 16px;">
                <label class="stu-form-label" style="font-weight: 700;">
                    Tập tin tải lên (tự động ghi <code>DuongDan</code>, <code>DinhDang</code>, <code>DungLuong</code>, <code>NgayTaiLen</code>, <code>MaNguoiDung</code>) <span style="color: var(--color-danger);">*</span>
                </label>
                <input type="file" name="file" id="addDocFileInput" required
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.png,.jpg,.jpeg"
                       class="stu-form-control" style="height: 38px; font-size: 12.5px; padding: 6px 10px;">
                <div style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 4px;">
                    Hỗ trợ PDF, Word, Excel, PowerPoint, Ảnh, ZIP/RAR — tối đa 20MB. Người tải lên: <strong>{{ auth()->user()?->HoTen }} (#ND-{{ auth()->user()?->MaNguoiDung }})</strong>.
                </div>
            </div>

            <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                <button type="submit" class="stu-btn stu-btn-primary">Lưu tài liệu</button>
            </div>
        </form>
    </x-hop-thoai>

    {{-- Modal Cập nhật từng Tài liệu --}}
    @foreach($documents as $doc)
        <x-hop-thoai id="editDocumentModal-{{ $doc->MaTaiLieu }}" title="Cập Nhật Tài Liệu #TL-{{ $doc->MaTaiLieu }}" size="md">
            <form method="POST" action="{{ route('documents.update', $doc->MaTaiLieu) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Tên tài liệu (<code>TenTaiLieu</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <input type="text" name="TenTaiLieu" required value="{{ $doc->TenTaiLieu }}"
                           class="stu-form-control" style="height: 38px; font-size: 13px;">
                </div>

                <div class="stu-form-group" style="margin-bottom: 14px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Loại tài liệu (<code>LoaiTaiLieu</code>) <span style="color: var(--color-danger);">*</span>
                    </label>
                    <select name="LoaiTaiLieu" class="stu-form-control" required style="height: 38px; font-size: 13px;">
                        @if(! array_key_exists($doc->LoaiTaiLieu, $docTypeOptions) && $doc->LoaiTaiLieu)
                            <option value="{{ $doc->LoaiTaiLieu }}" selected>{{ $doc->LoaiTaiLieu }}</option>
                        @endif
                        @foreach($docTypeOptions as $val => $lbl)
                            <option value="{{ $val }}" {{ $doc->LoaiTaiLieu === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background: var(--color-bg-subtle); border: 1px solid var(--color-border); border-radius: 8px; padding: 10px 12px; margin-bottom: 14px; font-size: 12px; color: var(--color-text-secondary); line-height: 1.55;">
                    <div><strong>Đường dẫn (<code>DuongDan</code>):</strong> <code>{{ $doc->DuongDan }}</code></div>
                    <div><strong>Định dạng (<code>DinhDang</code>):</strong> {{ $doc->DinhDang ?: '--' }} &bull; <strong>Dung lượng (<code>DungLuong</code>):</strong> {{ $doc->DungLuong ? number_format($doc->DungLuong) . ' bytes' : '--' }}</div>
                    <div><strong>Ngày tải lên (<code>NgayTaiLen</code>):</strong> {{ $doc->NgayTaiLen ? \Carbon\Carbon::parse($doc->NgayTaiLen)->format('d/m/Y H:i') : '--' }} &bull; <strong>Người tải (<code>MaNguoiDung</code>):</strong> #{{ $doc->MaNguoiDung }}</div>
                </div>

                <div class="stu-form-group" style="margin-bottom: 16px;">
                    <label class="stu-form-label" style="font-weight: 700;">
                        Thay thế tập tin mới (Tùy chọn)
                    </label>
                    <input type="file" name="file"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.png,.jpg,.jpeg"
                           class="stu-form-control" style="height: 38px; font-size: 12.5px; padding: 6px 10px;">
                    <div style="font-size: 11px; color: var(--color-text-muted); margin-top: 4px;">
                        Để trống nếu chỉ muốn đổi Tên hoặc Loại tài liệu mà giữ nguyên tệp cũ.
                    </div>
                </div>

                <div class="stu-flex stu-justify-end stu-gap-2" style="padding-top: 14px; border-top: 1px solid var(--color-border);">
                    <button type="button" class="stu-btn stu-btn-secondary" data-modal-close>Hủy bỏ</button>
                    <button type="submit" class="stu-btn stu-btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </x-hop-thoai>
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileInput = document.getElementById('addDocFileInput');
            const titleInput = document.getElementById('addDocTitleInput');
            if (fileInput && titleInput) {
                fileInput.addEventListener('change', function () {
                    const f = this.files && this.files[0];
                    if (f && !titleInput.value.trim()) {
                        const base = f.name.lastIndexOf('.') > 0 ? f.name.substring(0, f.name.lastIndexOf('.')) : f.name;
                        titleInput.value = base;
                    }
                });
            }
        });
    </script>
@endif
@endsection
