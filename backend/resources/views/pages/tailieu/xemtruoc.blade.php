{{--
  Trang Trình xem văn bản trực tiếp toàn màn hình (GET /documents/{id}/preview — TaiLieuWebController@preview).
  Công dụng: Hiển thị độc lập trên tab mới (không dính thanh menu web) cho PDF (PDF.js), Word (`$previewHtml`), Excel (`$sheets`), PPTX (`$slides`) và Ảnh.
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trình xem văn bản trực tiếp: {{ $doc->TenTaiLieu }} - STU</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/stu-enterprise.css') }}?v={{ file_exists(public_path('css/stu-enterprise.css')) ? filemtime(public_path('css/stu-enterprise.css')) : '1' }}">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
            background: #e2e8f0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .stu-reader-shell {
            display: flex;
            flex-direction: column;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }
        .stu-reader-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px 14px;
            min-height: 56px;
            padding: 8px 18px;
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            z-index: 20;
            flex-shrink: 0;
        }
        .stu-reader-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 280px;
        }
        .stu-reader-title {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 460px;
        }
        .stu-reader-sub {
            font-size: 11.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stu-reader-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        .stu-reader-body {
            flex: 1;
            overflow: auto;
            padding: 22px 20px 32px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            background: #e2e8f0;
            position: relative;
        }
        .stu-reader-zoom-wrap {
            width: 100%;
            display: flex;
            justify-content: center;
            transition: transform 0.18s ease;
            transform-origin: top center;
        }
        .doc-a4-sheet {
            background: #ffffff;
            width: 100%;
            max-width: 900px;
            min-height: 1000px;
            padding: 48px 56px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.1);
            border-radius: 6px;
            color: #1e293b;
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 15px;
            line-height: 1.65;
        }
        .docx-preview-content p {
            margin-bottom: 8px;
        }
        .docx-table {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0;
        }
        .docx-table th, .docx-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            font-size: 13.5px;
        }
        .docx-table th {
            background-color: #f1f5f9;
            font-weight: 700;
        }
        .xlsx-sheet-tab {
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 6px 6px 0 0;
            margin-right: 4px;
        }
        .xlsx-sheet-tab.active {
            background: #ffffff;
            border-bottom-color: #ffffff;
            color: var(--color-primary);
        }
        .pptx-slide-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        @media (max-width: 768px) {
            .stu-reader-toolbar {
                padding: 8px 12px;
            }
            .stu-reader-body {
                padding: 12px;
            }
            .doc-a4-sheet {
                padding: 24px 20px;
            }
        }
        @media print {
            html, body {
                height: auto;
                overflow: visible;
                background: #ffffff;
            }
            .stu-reader-toolbar {
                display: none !important;
            }
            .stu-reader-shell {
                height: auto;
                overflow: visible;
            }
            .stu-reader-body {
                background: #ffffff;
                padding: 0;
                overflow: visible;
            }
            .doc-a4-sheet {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
@php
    $isImageExt = in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg']);
    $isHtmlZoomable = in_array($ext, ['docx', 'txt', 'csv', 'pptx']) && $fileExists;
    $extUpper = strtoupper($ext ?: 'FILE');
    $badgeBg = match($ext) {
        'docx', 'doc' => '#2563eb',
        'xlsx', 'xls' => '#16a34a',
        'pptx', 'ppt' => '#ea580c',
        'pdf' => '#dc2626',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg' => '#0d9488',
        default => '#64748b'
    };
@endphp

<div class="stu-reader-shell">
    <!-- Thanh công cụ trình đọc độc lập toàn màn hình -->
    <header class="stu-reader-toolbar">
        <div class="stu-reader-brand">
            <a href="{{ $backUrl }}" onclick="handleDocBack(event)" class="stu-btn stu-btn-secondary stu-btn-sm" style="display: inline-flex; align-items: center; gap: 5px; font-weight: 600; flex-shrink: 0;" title="Quay lại / Đóng tab">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Quay lại</span>
            </a>

            <span style="background: {{ $badgeBg }}; color: #ffffff; font-size: 11px; font-weight: 800; padding: 4px 8px; border-radius: 4px; flex-shrink: 0;">
                {{ $extUpper }}
            </span>

            <div style="min-width: 0;">
                <div class="stu-reader-title" title="{{ $doc->TenTaiLieu }}">
                    {{ $doc->TenTaiLieu }}
                </div>
                <div class="stu-reader-sub">
                    <span>Trình xem văn bản trực tiếp</span> &bull;
                    <span>{{ $doc->LoaiTaiLieu ?? 'Văn bản' }}</span> &bull;
                    <span>{{ $doc->DungLuong ? number_format($doc->DungLuong / 1024, 1) . ' KB' : '—' }}</span> &bull;
                    <span>{{ $doc->NgayTaiLen ? \Carbon\Carbon::parse($doc->NgayTaiLen)->format('d/m/Y H:i') : '—' }}</span>
                </div>
            </div>
        </div>

        <div class="stu-reader-actions">
            @if($fileExists && $ext === 'pdf')
                <div class="stu-btn-group" style="display: inline-flex; align-items: center; background: #f1f5f9; border-radius: 6px; padding: 2px;">
                    <button type="button" id="fullPdfPrevBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 7px;" title="Trang trước">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <span id="fullPdfPageIndicator" style="font-size: 11.5px; font-weight: 700; padding: 0 6px; color: #0f172a;">1 / 1</span>
                    <button type="button" id="fullPdfNextBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 7px;" title="Trang sau">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            @endif

            @if($fileExists && ($ext === 'pdf' || $isImageExt || $isHtmlZoomable))
                <div class="stu-btn-group" style="display: inline-flex; align-items: center; background: #f1f5f9; border-radius: 6px; padding: 2px;">
                    <button type="button" id="fullZoomOutBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 8px;" title="Thu nhỏ">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                    </button>
                    <span id="fullZoomLevel" style="font-size: 11.5px; font-weight: 600; padding: 0 6px; color: #475569; min-width: 44px; text-align: center;">100%</span>
                    <button type="button" id="fullZoomInBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 8px;" title="Phóng to">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </button>
                    @if($ext === 'pdf')
                        <button type="button" id="fullZoomFitBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 7px; font-size: 11px; font-weight: 600;" title="Vừa chiều ngang">
                            Vừa khung
                        </button>
                    @endif
                </div>
            @endif

            @if($fileExists && ($ext === 'pdf' || $isImageExt))
                <button type="button" id="fullRotateBtn" class="stu-btn stu-btn-outline stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;" title="Xoay 90°">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/></svg>
                    <span>Xoay</span>
                </button>
            @endif

            @if($fileExists && $ext === 'pdf')
                <a href="{{ route('documents.view', ['id' => $doc->MaTaiLieu, 'raw' => 1]) }}" target="_blank" class="stu-btn stu-btn-ghost stu-btn-sm" title="Mở tệp PDF gốc bằng trình xem mặc định của trình duyệt (hỗ trợ Ctrl+F)">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>PDF gốc</span>
                </a>
            @endif

            @if($fileExists)
                <button type="button" id="fullPrintBtn" class="stu-btn stu-btn-outline stu-btn-sm" title="In văn bản">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>In</span>
                </button>
            @endif

            <a href="{{ route('documents.download', $doc->MaTaiLieu) }}" class="stu-btn stu-btn-primary stu-btn-sm">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Tải về</span>
            </a>

            <a href="{{ $backUrl }}" onclick="handleDocBack(event)" class="stu-btn stu-btn-secondary stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;" title="Đóng trình xem">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>Đóng</span>
            </a>
        </div>
    </header>

    <!-- Vùng đọc tài liệu toàn màn hình -->
    <main class="stu-reader-body" id="fullDocPreviewBody">
        @if(!$fileExists)
            <div style="width:100%; max-width:560px; margin:40px auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:32px 28px; text-align:center; box-shadow:0 8px 24px -6px rgba(15,23,42,0.08);">
                <div style="width:56px; height:56px; margin:0 auto 14px; border-radius:14px; background:#eff6ff; color:#1d4ed8; display:flex; align-items:center; justify-content:center;">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <span style="display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; margin-bottom:10px;">
                    {{ $extUpper }} &bull; Chưa có tệp vật lý
                </span>
                <h4 style="margin:0 0 8px 0; font-size:16px; font-weight:700; color:#0f172a; line-height:1.4;">
                    {{ $doc->TenTaiLieu }}
                </h4>
                <p style="margin:0 0 20px 0; font-size:13.5px; color:#64748b; line-height:1.55;">
                    Bản ghi tài liệu này hiện chưa có tệp đính kèm vật lý trên máy chủ (hoặc là dữ liệu minh họa). Bạn vẫn có thể tải bản văn bản chuẩn về máy.
                </p>
                <a href="{{ route('documents.download', $doc->MaTaiLieu) }}" class="stu-btn stu-btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Tải về máy (.pdf)</span>
                </a>
            </div>
        @elseif($ext === 'pdf')
            <div id="fullPagePdfContainer" style="width: 100%; display: flex; justify-content: center;">
                <div style="padding: 36px; color: #475569; font-weight: 600;">Đang tải tài liệu PDF...</div>
            </div>
        @elseif(in_array($ext, ['docx', 'doc', 'txt', 'csv']) || ($ext === 'xls' && $previewHtml) || ($ext === 'ppt' && $previewHtml))
            <div class="stu-reader-zoom-wrap" id="fullDocZoomWrap">
                <div class="doc-a4-sheet" id="fullDocContentArea">
                    {!! $previewHtml ?: '<p style="color:#64748b;">Tệp không có nội dung văn bản hiển thị.</p>' !!}
                </div>
            </div>
        @elseif($ext === 'xlsx')
            <div id="fullDocContentArea" style="width: 100%; max-width: 1220px; background: #ffffff; padding: 24px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
                @if(!empty($sheets))
                    <div style="display: flex; flex-wrap: wrap; border-bottom: 2px solid #cbd5e1; margin-bottom: 16px;">
                        @foreach($sheets as $idx => $s)
                            <div class="xlsx-sheet-tab {{ $idx === 0 ? 'active' : '' }}" onclick="switchSheet({{ $idx }})">
                                {{ $s['name'] }}
                            </div>
                        @endforeach
                    </div>
                    @foreach($sheets as $idx => $s)
                        <div id="sheet_pane_{{ $idx }}" class="xlsx-sheet-pane" style="{{ $idx !== 0 ? 'display: none;' : '' }}">
                            {!! $s['html'] !!}
                        </div>
                    @endforeach
                @else
                    <div style="text-align: center; padding: 32px; color: #64748b;">Không có dữ liệu bảng tính trong tệp này.</div>
                @endif
            </div>
        @elseif($ext === 'pptx')
            <div class="stu-reader-zoom-wrap" id="fullDocZoomWrap">
                <div id="fullDocContentArea" style="width: 100%; max-width: 920px;">
                    @if(!empty($slides))
                        @foreach($slides as $sl)
                            <div class="pptx-slide-card">
                                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px;">
                                    <span style="background: #ea580c; color: #fff; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">Slide {{ $sl['index'] }}</span>
                                    <strong style="font-size: 15px; color: #0f172a;">{{ $sl['title'] }}</strong>
                                </div>
                                <ul style="margin: 0; padding-left: 20px; line-height: 1.6; color: #334155;">
                                    @foreach($sl['content'] as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    @else
                        <div style="text-align: center; padding: 32px; background: #fff; border-radius: 8px; color: #64748b;">Không trích xuất được nội dung slide.</div>
                    @endif
                </div>
            </div>
        @elseif($isImageExt)
            <div id="fullDocContentArea" style="display: flex; align-items: center; justify-content: center; width: 100%; min-height: 75vh;">
                <img id="fullImagePreviewEl" src="{{ route('documents.view', ['id' => $doc->MaTaiLieu, 'raw' => 1]) }}" alt="{{ $doc->TenTaiLieu }}" style="max-width: 100%; max-height: 84vh; object-fit: contain; border-radius: 8px; box-shadow: 0 6px 20px rgba(0,0,0,0.12); background: #ffffff; transition: transform 0.18s ease;">
            </div>
        @else
            <div class="doc-a4-sheet" id="fullDocContentArea">
                {!! $previewHtml ?: '<p style="color:#64748b;">Định dạng tệp này chưa hỗ trợ xem trực tiếp. Vui lòng nhấn Tải về máy.</p>' !!}
            </div>
        @endif
    </main>
</div>

<script src="{{ asset('js/stu-doc-viewer.js') }}?v={{ file_exists(public_path('js/stu-doc-viewer.js')) ? filemtime(public_path('js/stu-doc-viewer.js')) : '1' }}"></script>
<script>
    function handleDocBack(e) {
        if (window.opener && !window.opener.closed) {
            e.preventDefault();
            window.close();
            return;
        }
        if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) {
            e.preventDefault();
            window.history.back();
        }
    }

    function switchSheet(index) {
        document.querySelectorAll('.xlsx-sheet-tab').forEach((tab, i) => {
            tab.classList.toggle('active', i === index);
        });
        document.querySelectorAll('.xlsx-sheet-pane').forEach((pane, i) => {
            pane.style.display = (i === index) ? 'block' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!window.STUDocViewer) return;

        const docTitle = @json($doc->TenTaiLieu);
        const viewUrl = @json(route('documents.view', $doc->MaTaiLieu));
        const downloadUrl = @json(route('documents.download', $doc->MaTaiLieu));
        const fileExists = @json($fileExists);
        const docExt = @json($ext);
        const isImage = @json($isImageExt);
        const isHtmlZoomable = @json($isHtmlZoomable);

        if (!fileExists) return;

        const zoomLevelEl = document.getElementById('fullZoomLevel');

        if (docExt === 'pdf') {
            const containerEl = document.getElementById('fullPagePdfContainer');
            const scrollEl = document.getElementById('fullDocPreviewBody');
            const pageEl = document.getElementById('fullPdfPageIndicator');

            const session = window.STUDocViewer.createPdfSession({
                container: containerEl,
                scrollRoot: scrollEl,
                title: docTitle,
                viewUrl,
                downloadUrl,
                pdfJsUrl: @json(asset('vendor/pdfjs/pdf.min.js')),
                workerUrl: @json(asset('vendor/pdfjs/pdf.worker.min.js')),
                onState: (st) => {
                    if (st.status === 'ready') {
                        if (pageEl) pageEl.textContent = `${st.currentPage} / ${st.totalPages}`;
                        if (zoomLevelEl) zoomLevelEl.textContent = Math.round(st.scale * 100) + '%';
                    } else if (st.status === 'error') {
                        containerEl.innerHTML = `<div class="stu-alert stu-alert-danger" style="margin:24px;">${window.STUDocViewer.escapeHtml(st.errorMessage || 'Không thể kết xuất PDF.')}</div>`;
                    }
                },
            });

            document.getElementById('fullZoomInBtn')?.addEventListener('click', () => session.setZoom(session.getState().scale + 0.15));
            document.getElementById('fullZoomOutBtn')?.addEventListener('click', () => session.setZoom(session.getState().scale - 0.15));
            document.getElementById('fullZoomFitBtn')?.addEventListener('click', () => session.fitWidth());
            document.getElementById('fullRotateBtn')?.addEventListener('click', () => session.rotate(90));
            document.getElementById('fullPdfPrevBtn')?.addEventListener('click', () => session.goToPage(Math.max(1, session.getState().currentPage - 1)));
            document.getElementById('fullPdfNextBtn')?.addEventListener('click', () => session.goToPage(Math.min(session.getState().totalPages, session.getState().currentPage + 1)));
            document.getElementById('fullPrintBtn')?.addEventListener('click', () => {
                window.STUDocViewer.printDocumentContent({ title: docTitle, pdfUrl: viewUrl });
            });
            return;
        }

        if (isImage) {
            let zoom = 1.0;
            let rotation = 0;
            const img = document.getElementById('fullImagePreviewEl');
            const applyImg = () => {
                if (img) img.style.transform = `scale(${zoom}) rotate(${rotation}deg)`;
                if (zoomLevelEl) zoomLevelEl.textContent = Math.round(zoom * 100) + '%';
            };
            document.getElementById('fullZoomInBtn')?.addEventListener('click', () => { zoom = Math.min(2.2, zoom + 0.15); applyImg(); });
            document.getElementById('fullZoomOutBtn')?.addEventListener('click', () => { zoom = Math.max(0.5, zoom - 0.15); applyImg(); });
            document.getElementById('fullRotateBtn')?.addEventListener('click', () => { rotation = (rotation + 90) % 360; applyImg(); });
        } else if (isHtmlZoomable) {
            let zoom = 1.0;
            const wrap = document.getElementById('fullDocZoomWrap');
            const applyHtmlZoom = () => {
                if (wrap) wrap.style.transform = `scale(${zoom})`;
                if (zoomLevelEl) zoomLevelEl.textContent = Math.round(zoom * 100) + '%';
            };
            document.getElementById('fullZoomInBtn')?.addEventListener('click', () => { zoom = Math.min(2.0, zoom + 0.15); applyHtmlZoom(); });
            document.getElementById('fullZoomOutBtn')?.addEventListener('click', () => { zoom = Math.max(0.5, zoom - 0.15); applyHtmlZoom(); });
        }

        document.getElementById('fullPrintBtn')?.addEventListener('click', () => {
            window.STUDocViewer.printDocumentContent({
                title: docTitle,
                element: document.getElementById('fullDocContentArea'),
            });
        });
    });
</script>
</body>
</html>
