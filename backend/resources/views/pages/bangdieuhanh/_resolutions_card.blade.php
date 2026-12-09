{{-- Partial: Card Nghị quyết mới ban hành dạng danh sách gọn trên Dashboard --}}
<div class="stu-dash-card">
    <div class="stu-dash-card-header">
        <div class="stu-dash-card-title-wrap">
            <span class="stu-dash-card-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            </span>
            <h3 class="stu-dash-card-title">Nghị quyết mới ban hành</h3>
        </div>
        <a href="{{ url('/resolutions') }}" class="stu-dash-link">
            <span>Xem tất cả</span>
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>

    @if($recentResolutions->isEmpty())
        <div class="stu-empty-state">
            <div class="stu-empty-title">Chưa có nghị quyết</div>
            <div class="stu-empty-desc">Chưa có nghị quyết nào được ban hành.</div>
        </div>
    @else
        <div class="stu-dash-list">
            @foreach($recentResolutions as $resolution)
                <div class="stu-dash-item">
                    <div class="stu-dash-item-main">
                        <div class="stu-dash-item-info">
                            <a href="{{ url('/resolutions/' . $resolution->MaNghiQuyet) }}" class="stu-dash-item-title" title="{{ $resolution->TrichYeu }}">
                                {{ $resolution->SoNghiQuyet }} · {{ $resolution->TrichYeu }}
                            </a>
                            <div class="stu-dash-item-sub">
                                <span>Ban hành: {{ $resolution->NgayBanHanh ? $resolution->NgayBanHanh->format('d/m/Y') : '—' }}</span>
                                <span>• {{ $resolution->TrangThai }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="stu-dash-item-side">
                        <a href="{{ url('/resolutions/' . $resolution->MaNghiQuyet) }}" class="stu-dash-mini-btn">Xem</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
