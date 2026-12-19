{{--
  Trang Form Giao Nhiệm vụ mới từ Nghị quyết (GET /tasks/create -> POST /tasks — NhiemVuWebController@create / @store).
  Công dụng: Chọn Nghị quyết căn cứ, nhập mô tả chi tiết bắt buộc, chọn đúng 1 Đơn vị Chủ trì (BR-10) và các Đơn vị Phối hợp.
--}}
@extends('layouts.chinh')

@section('title', 'Giao Nhiệm vụ mới từ Nghị quyết - Hội đồng trường STU')

@section('content')
<div class="stu-page-container">
    <div class="stu-page-header stu-mb-6">
        <x-thanh-dieu-huong :items="[
            'Quản lý Nhiệm vụ' => route('tasks.index'),
            'Giao nhiệm vụ mới' => null
        ]" />
        <h1 class="stu-page-title" style="font-size: 24px; font-weight: 800; color: var(--color-primary); margin: 8px 0 0 0;">Giao Nhiệm Vụ Từ Nghị Quyết</h1>
        <p style="font-size: 13px; color: var(--color-text-muted); margin: 4px 0 0 0;">Khởi tạo nhiệm vụ thi hành từ Nghị quyết Hội đồng trường (bảng NHIEM_VU)</p>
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
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 700; color: var(--color-text-main); margin: 0;">Giao Nhiệm Vụ Từ Nghị Quyết</h2>
                        <p style="font-size: 12px; color: var(--color-text-muted); margin: 2px 0 0 0;">Khởi tạo nhiệm vụ thi hành theo lược đồ NHIEM_VU</p>
                    </div>
                </div>
                <a href="{{ route('tasks.index') }}" class="stu-btn stu-btn-ghost stu-btn-sm" style="font-size: 12px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Đóng</span>
                </a>
            </div>
            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf

                {{-- Phần 1: Căn cứ Nghị quyết & Tên nhiệm vụ --}}
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <h5 class="fw-bold text-primary border-bottom pb-2">
                            <i class="bi bi-file-earmark-text me-2"></i>1. Căn cứ Nghị quyết ban hành
                        </h5>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Nghị quyết căn cứ ban hành <span class="text-danger">*</span></label>
                        <select name="MaNghiQuyet" class="form-select @error('MaNghiQuyet') is-invalid @enderror" required>
                            <option value="">-- Chọn Nghị quyết căn cứ (đã tạo hoặc có sẵn) --</option>
                            @foreach($resolutions as $res)
                                <option value="{{ $res->MaNghiQuyet }}"
                                    title="{{ $res->SoNghiQuyet }} - {{ $res->TrichYeu }} ({{ $res->TrangThai }})"
                                    {{ old('MaNghiQuyet', $selectedResolutionId) == $res->MaNghiQuyet ? 'selected' : '' }}>
                                    {{ $res->SoNghiQuyet }} - {{ \Illuminate\Support\Str::limit($res->TrichYeu, 65) }} ({{ $res->TrangThai }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Hiển thị toàn bộ Nghị quyết đã công bố, đã ký hoặc dự thảo vừa khởi tạo trong hệ thống.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Tên nhiệm vụ cụ thể <span class="text-danger">*</span></label>
                        <input type="text" name="TenNhiemVu" value="{{ old('TenNhiemVu') }}" 
                               class="form-control @error('TenNhiemVu') is-invalid @enderror" 
                               placeholder="Ví dụ: Xây dựng Đề án mở rộng ngành Công nghệ bán dẫn năm học 2026-2027..." required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Nội dung chi tiết &amp; Yêu cầu sản phẩm <span class="text-danger">*</span></label>
                        <textarea name="NoiDung" rows="4" class="form-control @error('NoiDung') is-invalid @enderror" 
                                  placeholder="Mô tả cụ thể các mục tiêu cần đạt được, các mốc thời gian trung gian, sản phẩm chuyển giao bàn giao..." required>{{ old('NoiDung') }}</textarea>
                    </div>
                </div>

                {{-- Phần 2: Thời hạn triển khai --}}
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <h5 class="fw-bold text-primary border-bottom pb-2">
                            <i class="bi bi-calendar3 me-2"></i>2. Thời hạn triển khai &amp; Hoàn thành
                        </h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Ngày giao nhiệm vụ <span class="text-danger">*</span></label>
                        <input type="date" name="NgayGiao" value="{{ old('NgayGiao', date('Y-m-d')) }}" 
                               class="form-control @error('NgayGiao') is-invalid @enderror" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Hạn hoàn thành (Deadline) <span class="text-danger">*</span></label>
                        <input type="date" name="NgayHoanThanh" value="{{ old('NgayHoanThanh') }}" 
                               class="form-control @error('NgayHoanThanh') is-invalid @enderror" required>
                        <div class="form-text">Thời hạn hoàn thành phải sau hoặc bằng ngày giao nhiệm vụ.</div>
                    </div>
                </div>

                {{-- Phần 3: Trạng thái & Ngày xác nhận hoàn thành (khớp 1-1 lược đồ NHIEM_VU) --}}
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <h5 class="fw-bold text-primary border-bottom pb-2">
                            <i class="bi bi-check2-square me-2"></i>3. Trạng thái &amp; Xác nhận hoàn thành
                        </h5>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Trạng thái</label>
                        <select name="TrangThai" class="form-select">
                            <option value="ASSIGNED" {{ old('TrangThai', 'ASSIGNED') === 'ASSIGNED' ? 'selected' : '' }}>Chưa thực hiện</option>
                            <option value="IN_PROGRESS" {{ old('TrangThai') === 'IN_PROGRESS' ? 'selected' : '' }}>Đang thực hiện</option>
                            <option value="COMPLETED" {{ old('TrangThai') === 'COMPLETED' ? 'selected' : '' }}>Đã hoàn thành</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Ngày xác nhận hoàn thành</label>
                        <input type="date" name="NgayXacNhanHoanThanh" value="{{ old('NgayXacNhanHoanThanh') }}"
                               class="form-control @error('NgayXacNhanHoanThanh') is-invalid @enderror">
                        <div class="form-text">Để trống khi mới khởi tạo; hệ thống tự động chốt khi phê duyệt báo cáo đạt 100%.</div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 bg-light rounded border small text-secondary">
                            <strong>Phân công Đơn vị Chủ trì &amp; Phối hợp:</strong> Thực hiện tách riêng tại biểu mẫu <strong>Phân công nhiệm vụ (<code>PHAN_CONG_NHIEM_VU</code>)</strong> sau khi khởi tạo nhiệm vụ.
                        </div>
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('tasks.index') }}" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-x-circle me-1"></i> Hủy
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check2-circle me-1"></i> Lưu và Giao nhiệm vụ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
