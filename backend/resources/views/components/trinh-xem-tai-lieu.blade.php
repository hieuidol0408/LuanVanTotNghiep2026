{{--
  Modal Trình Xem Tài Liệu Trực Tuyến Toàn Hệ Thống (gọi khi bấm nút Xem tài liệu có class `.btn-view-doc` hoặc `[data-doc-view]`).
  Hỗ trợ:
  - PDF (Offline PDF.js): trang trước/sau, zoom HiDPI nét, vừa khung, xoay 90°, in vector, tải về.
  - Hình ảnh (PNG/JPG/WEBP/GIF/SVG): xem trực tiếp, zoom, xoay 90°, in sạch.
  - Word / Excel / PowerPoint / TXT / CSV: nạp nội dung HTML từ `/documents/{id}/content`, zoom, in tách biệt khỏi layout.
  - Tệp minh họa chưa có file vật lý: hiển thị thông báo rõ ràng + nút tải văn bản mẫu, không lồng giao diện vào iframe.
--}}
<div class="stu-modal-backdrop" id="stuDocViewerModal" role="dialog" aria-modal="true" style="z-index: 9999;">
    <div class="stu-modal" style="width: 95vw; max-width: 1240px; height: 92vh; max-height: 92vh; display: flex; flex-direction: column; background: #f8fafc;">
        <!-- Header -->
        <div class="stu-modal-header" style="background: #ffffff; border-bottom: 1px solid var(--color-border); padding: 10px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; flex-shrink: 0;">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1 1 260px;">
                <span id="docViewerBadge" style="background: var(--color-primary); color: #fff; font-size: 11px; font-weight: 800; padding: 4px 8px; border-radius: 4px; text-transform: uppercase; flex-shrink: 0;">
                    DOC
                </span>
                <div style="min-width: 0;">
                    <h3 id="docViewerTitle" style="margin: 0; font-size: 14.5px; font-weight: 700; color: var(--color-text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 480px;">
                        Tên tài liệu
                    </h3>
                    <div id="docViewerMeta" style="font-size: 11.5px; color: var(--color-text-muted); margin-top: 2px;">
                        Đang chuẩn bị trình xem tài liệu...
                    </div>
                </div>
            </div>

            <!-- Toolbar & Actions -->
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <!-- PDF Page Navigation -->
                <div class="stu-btn-group" id="docViewerPageControls" style="display: none; align-items: center; background: #f1f5f9; border-radius: 6px; padding: 2px;">
                    <button type="button" id="docPagePrevBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 7px;" title="Trang trước">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <span id="docPageIndicator" style="font-size: 11.5px; font-weight: 700; padding: 0 6px; color: var(--color-text-main); white-space: nowrap;">1 / 1</span>
                    <button type="button" id="docPageNextBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 7px;" title="Trang sau">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>

                <!-- Zoom controls -->
                <div class="stu-btn-group" id="docViewerZoomControls" style="display: inline-flex; align-items: center; background: #f1f5f9; border-radius: 6px; padding: 2px;">
                    <button type="button" id="docZoomOutBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 8px;" title="Thu nhỏ (-)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                    </button>
                    <span id="docZoomLevel" style="font-size: 11.5px; font-weight: 600; padding: 0 6px; color: var(--color-text-secondary); min-width: 44px; text-align: center;">100%</span>
                    <button type="button" id="docZoomInBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="padding: 4px 8px;" title="Phóng to (+)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </button>
                    <button type="button" id="docZoomFitBtn" class="stu-btn stu-btn-ghost stu-btn-xs" style="display: none; padding: 4px 7px; font-size: 11px; font-weight: 600;" title="Vừa chiều ngang khung">
                        Vừa khung
                    </button>
                </div>

                <!-- Rotate button (PDF & Image) -->
                <button type="button" id="docRotateBtn" class="stu-btn stu-btn-outline stu-btn-sm" style="display: none; align-items: center; gap: 4px;" title="Xoay 90° theo chiều kim đồng hồ">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9"/></svg>
                    <span>Xoay</span>
                </button>

                <!-- Print button -->
                <button type="button" id="docViewerPrintBtn" class="stu-btn stu-btn-outline stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;" title="In nội dung tài liệu">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>In</span>
                </button>

                <!-- Open in new tab -->
                <a id="docViewerOpenTab" href="#" target="_blank" class="stu-btn stu-btn-outline stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;" title="Mở trang xem riêng trong tab mới">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Tab mới</span>
                </a>

                <!-- Download -->
                <a id="docViewerDownloadBtn" href="#" class="stu-btn stu-btn-primary stu-btn-sm" style="display: inline-flex; align-items: center; gap: 4px;" title="Tải về máy">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Tải về</span>
                </a>

                <!-- Close -->
                <button type="button" class="stu-modal-close" data-modal-close aria-label="Đóng" style="margin-left: 4px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="stu-modal-body" id="docViewerBody" style="flex: 1; padding: 20px; overflow: auto; display: flex; justify-content: center; align-items: flex-start; background: #e2e8f0; position: relative;">
            <!-- Loading indicator -->
            <div id="docViewerLoading" style="position: absolute; inset: 0; background: rgba(255, 255, 255, 0.88); display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 10;">
                <div class="stu-spinner" style="width: 40px; height: 40px; border: 3px solid #cbd5e1; border-top-color: var(--color-primary); border-radius: 50%; animation: stuSpin 0.8s linear infinite;"></div>
                <div style="margin-top: 12px; font-size: 13px; font-weight: 600; color: var(--color-text-secondary);">Đang nạp và phân tích tài liệu...</div>
            </div>

            <!-- Content Container -->
            <div id="docViewerContentContainer" style="width: 100%; display: flex; justify-content: center; transition: transform 0.18s ease; transform-origin: top center;">
                <!-- Nội dung động được render ở đây -->
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes stuSpin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .modal-doc-a4-sheet {
        background: #ffffff;
        width: 100%;
        max-width: 860px;
        min-height: 900px;
        padding: 40px 48px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
        border-radius: 4px;
        color: #1e293b;
        font-family: 'Times New Roman', 'Inter', serif;
        font-size: 14.5px;
        line-height: 1.65;
    }
    .modal-doc-a4-sheet p {
        margin: 0 0 6px 0;
    }
    .modal-doc-a4-sheet table {
        width: 100%;
        border-collapse: collapse;
        margin: 12px 0;
        font-size: 13px;
    }
    .modal-doc-a4-sheet table th, .modal-doc-a4-sheet table td {
        border: 1px solid #cbd5e1;
        padding: 6px 10px;
    }
    .modal-doc-a4-sheet table th {
        background-color: #f1f5f9;
        font-weight: 700;
    }
    .modal-sheet-tab.active {
        background: #ffffff !important;
        color: var(--color-primary) !important;
        border: 1px solid #cbd5e1 !important;
        border-bottom-color: #ffffff !important;
    }
</style>

<script src="{{ asset('js/stu-doc-viewer.js') }}?v={{ file_exists(public_path('js/stu-doc-viewer.js')) ? filemtime(public_path('js/stu-doc-viewer.js')) : '1' }}"></script>
<script>
(function () {
    const PDFJS_URL = "{{ asset('vendor/pdfjs/pdf.min.js') }}";
    const PDF_WORKER_URL = "{{ asset('vendor/pdfjs/pdf.worker.min.js') }}";
    const IMAGE_EXTS = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'];

    let currentMode = 'html';
    let currentZoom = 1.0;
    let currentRotation = 0;
    let activePdfSession = null;
    let activeDocMeta = { title: '', ext: '', viewUrl: '', downloadUrl: '' };

    function cleanupViewerSession() {
        if (activePdfSession) {
            activePdfSession.destroy();
            activePdfSession = null;
        }
        currentRotation = 0;
        currentZoom = 1.0;
    }

    function updateZoomLabel(val) {
        const zoomText = document.getElementById('docZoomLevel');
        if (zoomText) zoomText.textContent = Math.round(val * 100) + '%';
    }

    function applyTransformToContent() {
        const container = document.getElementById('docViewerContentContainer');
        if (!container) return;
        if (currentMode === 'image') {
            container.style.transform = 'none';
            const imgEl = container.querySelector('img');
            if (imgEl) {
                imgEl.style.transform = `scale(${currentZoom}) rotate(${currentRotation}deg)`;
                imgEl.style.transition = 'transform 0.18s ease';
            }
        } else if (currentMode === 'html') {
            container.style.transform = `scale(${currentZoom})`;
        } else {
            container.style.transform = 'none';
        }
        updateZoomLabel(currentZoom);
    }

    function configureToolbarForMode(mode) {
        currentMode = mode;
        const pageControls = document.getElementById('docViewerPageControls');
        const zoomControls = document.getElementById('docViewerZoomControls');
        const zoomFitBtn = document.getElementById('docZoomFitBtn');
        const rotateBtn = document.getElementById('docRotateBtn');
        const printBtn = document.getElementById('docViewerPrintBtn');

        if (pageControls) pageControls.style.display = (mode === 'pdf') ? 'inline-flex' : 'none';
        if (zoomControls) zoomControls.style.display = (mode === 'none') ? 'none' : 'inline-flex';
        if (zoomFitBtn) zoomFitBtn.style.display = (mode === 'pdf') ? 'inline-flex' : 'none';
        if (rotateBtn) rotateBtn.style.display = (mode === 'pdf' || mode === 'image') ? 'inline-flex' : 'none';
        if (printBtn) printBtn.style.display = (mode === 'none') ? 'none' : 'inline-flex';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modalBackdrop = document.getElementById('stuDocViewerModal');
        const loadingEl = document.getElementById('docViewerLoading');
        const containerEl = document.getElementById('docViewerContentContainer');
        const bodyEl = document.getElementById('docViewerBody');

        // Dọn PDF session khi đóng modal
        if (modalBackdrop) {
            modalBackdrop.addEventListener('click', function (e) {
                if (e.target === modalBackdrop || e.target.closest('[data-modal-close]')) {
                    cleanupViewerSession();
                }
            });
            const observer = new MutationObserver(() => {
                if (!modalBackdrop.classList.contains('show')) {
                    cleanupViewerSession();
                }
            });
            observer.observe(modalBackdrop, { attributes: true, attributeFilter: ['class'] });
        }

        // Zoom buttons
        document.getElementById('docZoomInBtn')?.addEventListener('click', () => {
            if (currentMode === 'pdf' && activePdfSession) {
                activePdfSession.setZoom(activePdfSession.getState().scale + 0.15);
            } else {
                currentZoom = Math.min(2.2, currentZoom + 0.15);
                applyTransformToContent();
            }
        });
        document.getElementById('docZoomOutBtn')?.addEventListener('click', () => {
            if (currentMode === 'pdf' && activePdfSession) {
                activePdfSession.setZoom(activePdfSession.getState().scale - 0.15);
            } else {
                currentZoom = Math.max(0.5, currentZoom - 0.15);
                applyTransformToContent();
            }
        });
        document.getElementById('docZoomFitBtn')?.addEventListener('click', () => {
            if (currentMode === 'pdf' && activePdfSession) {
                activePdfSession.fitWidth();
            }
        });

        // Page navigation (PDF)
        document.getElementById('docPagePrevBtn')?.addEventListener('click', () => {
            if (activePdfSession) {
                const st = activePdfSession.getState();
                activePdfSession.goToPage(Math.max(1, st.currentPage - 1));
            }
        });
        document.getElementById('docPageNextBtn')?.addEventListener('click', () => {
            if (activePdfSession) {
                const st = activePdfSession.getState();
                activePdfSession.goToPage(Math.min(st.totalPages, st.currentPage + 1));
            }
        });

        // Rotate button (PDF & Image)
        document.getElementById('docRotateBtn')?.addEventListener('click', () => {
            if (currentMode === 'pdf' && activePdfSession) {
                activePdfSession.rotate(90);
            } else if (currentMode === 'image') {
                currentRotation = (currentRotation + 90) % 360;
                applyTransformToContent();
            }
        });

        // Clean Print
        document.getElementById('docViewerPrintBtn')?.addEventListener('click', () => {
            if (!window.STUDocViewer) {
                window.print();
                return;
            }
            if (currentMode === 'pdf' && activeDocMeta.viewUrl) {
                window.STUDocViewer.printDocumentContent({
                    title: activeDocMeta.title,
                    pdfUrl: activeDocMeta.viewUrl,
                });
            } else {
                window.STUDocViewer.printDocumentContent({
                    title: activeDocMeta.title,
                    element: containerEl,
                });
            }
        });

        // Click listener toàn cục cho nút `.btn-view-doc` hoặc `[data-doc-view]`
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-view-doc, [data-doc-view]');
            if (!btn || !window.STUDocViewer) return;

            e.preventDefault();
            cleanupViewerSession();

            const docId = btn.getAttribute('data-doc-id');
            const docTitle = btn.getAttribute('data-doc-title') || 'Tài liệu';
            const docExt = (btn.getAttribute('data-doc-ext') || 'pdf').toLowerCase();
            const previewUrl = btn.getAttribute('data-preview-url') || `/documents/${docId}/preview`;
            const downloadUrl = btn.getAttribute('data-download-url') || `/documents/${docId}/download`;
            const viewUrl = btn.getAttribute('data-view-url') || `/documents/${docId}/view`;

            activeDocMeta = { title: docTitle, ext: docExt, viewUrl, downloadUrl };

            const titleEl = document.getElementById('docViewerTitle');
            const badgeEl = document.getElementById('docViewerBadge');
            const metaEl = document.getElementById('docViewerMeta');
            const openTabEl = document.getElementById('docViewerOpenTab');
            const downloadBtn = document.getElementById('docViewerDownloadBtn');
            const pageIndicator = document.getElementById('docPageIndicator');

            if (titleEl) titleEl.textContent = docTitle;
            if (badgeEl) {
                badgeEl.textContent = docExt.toUpperCase();
                badgeEl.style.background = (docExt === 'pdf') ? '#dc2626'
                    : (docExt.includes('xls') ? '#16a34a'
                    : (docExt.includes('ppt') ? '#ea580c'
                    : (IMAGE_EXTS.includes(docExt) ? '#0d9488' : '#2563eb')));
            }
            if (metaEl) metaEl.textContent = 'Đang kiểm tra dữ liệu tệp...';
            if (openTabEl) openTabEl.href = previewUrl;
            if (downloadBtn) downloadBtn.href = downloadUrl;
            if (pageIndicator) pageIndicator.textContent = '1 / 1';
            if (loadingEl) loadingEl.style.display = 'flex';
            if (containerEl) {
                containerEl.innerHTML = '';
                containerEl.style.transform = 'none';
            }

            if (window.STUModal) {
                window.STUModal.open('stuDocViewerModal');
            }

            if (docExt === 'pdf') {
                configureToolbarForMode('pdf');
                if (metaEl) metaEl.textContent = 'Định dạng PDF • Trình xem PDF.js nội bộ';

                activePdfSession = window.STUDocViewer.createPdfSession({
                    container: containerEl,
                    scrollRoot: bodyEl,
                    title: docTitle,
                    viewUrl,
                    downloadUrl,
                    pdfJsUrl: PDFJS_URL,
                    workerUrl: PDF_WORKER_URL,
                    onState: (st) => {
                        if (st.status === 'loading') {
                            if (loadingEl) loadingEl.style.display = 'flex';
                            return;
                        }
                        if (loadingEl) loadingEl.style.display = 'none';

                        if (st.status === 'ready') {
                            if (pageIndicator) pageIndicator.textContent = `${st.currentPage} / ${st.totalPages}`;
                            updateZoomLabel(st.scale);
                        } else if (st.status === 'missing') {
                            configureToolbarForMode('none');
                            if (metaEl) metaEl.textContent = 'Tệp minh họa (chưa có file vật lý trên máy chủ)';
                        } else if (st.status === 'error') {
                            configureToolbarForMode('none');
                            const safeMsg = window.STUDocViewer.escapeHtml(st.errorMessage || 'Không thể đọc tệp PDF.');
                            const safeDl = window.STUDocViewer.escapeHtml(downloadUrl);
                            if (containerEl) {
                                containerEl.innerHTML = `
                                    <div class="stu-alert stu-alert-danger" style="margin:24px; max-width:560px;">
                                        <div style="font-weight:700; margin-bottom:6px;">${safeMsg}</div>
                                        <a href="${safeDl}" class="stu-btn stu-btn-primary stu-btn-sm">Tải tệp về máy</a>
                                    </div>
                                `;
                            }
                        }
                    },
                });
                return;
            }

            if (IMAGE_EXTS.includes(docExt)) {
                configureToolbarForMode('image');
                updateZoomLabel(1.0);
                const imgSrc = window.STUDocViewer.appendQueryParam(viewUrl, 'raw', '1');
                const img = document.createElement('img');
                img.alt = docTitle;
                img.style.cssText = 'max-width:100%; max-height:78vh; object-fit:contain; border-radius:8px; box-shadow:0 4px 14px rgba(0,0,0,0.12); background:#fff;';
                img.onload = function () {
                    if (loadingEl) loadingEl.style.display = 'none';
                    if (metaEl) metaEl.textContent = `Hình ảnh ${docExt.toUpperCase()} (${img.naturalWidth}×${img.naturalHeight})`;
                };
                img.onerror = function () {
                    if (loadingEl) loadingEl.style.display = 'none';
                    configureToolbarForMode('none');
                    if (metaEl) metaEl.textContent = 'Không tìm thấy tệp hình ảnh trên máy chủ';
                    window.STUDocViewer.renderMissingFileCard(containerEl, docTitle, docExt, downloadUrl);
                };
                img.src = imgSrc;
                if (containerEl) containerEl.appendChild(img);
                return;
            }

            // Word / Excel / PowerPoint / TXT / CSV -> Fetch HTML từ backend
            configureToolbarForMode('html');
            updateZoomLabel(1.0);

            fetch(`/documents/${docId}/content`, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            })
            .then((res) => res.json())
            .then((data) => {
                if (loadingEl) loadingEl.style.display = 'none';
                if (!data.success) {
                    configureToolbarForMode('none');
                    const safeMsg = window.STUDocViewer.escapeHtml(data.message || 'Không thể hiển thị tệp này.');
                    containerEl.innerHTML = `<div class="stu-alert stu-alert-danger" style="margin:20px;">${safeMsg}</div>`;
                    return;
                }

                if (metaEl) {
                    metaEl.innerHTML = `Phân loại: <strong>${window.STUDocViewer.escapeHtml(data.type)}</strong> &bull; Dung lượng: <strong>${window.STUDocViewer.escapeHtml(data.size_formatted)}</strong>`;
                }

                if (!data.file_exists) {
                    configureToolbarForMode('none');
                    window.STUDocViewer.renderMissingFileCard(containerEl, docTitle, docExt, downloadUrl);
                    return;
                }

                if (['docx', 'doc', 'txt', 'csv'].includes(docExt)) {
                    containerEl.innerHTML = `<div class="modal-doc-a4-sheet">${data.html || '<p style="color:#64748b;">Tệp không có nội dung văn bản.</p>'}</div>`;
                } else if (['xlsx', 'xls'].includes(docExt)) {
                    if (docExt === 'xls' && data.html) {
                        containerEl.innerHTML = `<div class="modal-doc-a4-sheet">${data.html}</div>`;
                        return;
                    }
                    let sheetsHtml = '';
                    if (data.sheets && data.sheets.length > 0) {
                        sheetsHtml += '<div style="width:100%; max-width:1100px; background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 15px rgba(0,0,0,0.06);">';
                        sheetsHtml += '<div style="display:flex; flex-wrap:wrap; border-bottom:2px solid #cbd5e1; margin-bottom:14px;">';
                        data.sheets.forEach((sh, idx) => {
                            const safeName = window.STUDocViewer.escapeHtml(sh.name || `Sheet ${idx + 1}`);
                            sheetsHtml += `<button type="button" class="stu-btn stu-btn-ghost stu-btn-xs modal-sheet-tab ${idx === 0 ? 'active' : ''}" data-sheet-idx="${idx}" style="font-weight:700; margin-right:4px; border-radius:6px 6px 0 0;">${safeName}</button>`;
                        });
                        sheetsHtml += '</div>';
                        data.sheets.forEach((sh, idx) => {
                            sheetsHtml += `<div id="modal_sheet_${idx}" class="modal-sheet-pane" style="${idx !== 0 ? 'display:none;' : ''}">${sh.html}</div>`;
                        });
                        sheetsHtml += '</div>';
                    } else {
                        sheetsHtml = '<div style="background:#fff; padding:32px; border-radius:8px;">Không có dữ liệu bảng tính.</div>';
                    }
                    containerEl.innerHTML = sheetsHtml;

                    containerEl.querySelectorAll('.modal-sheet-tab').forEach((tab) => {
                        tab.addEventListener('click', function () {
                            const sIdx = this.getAttribute('data-sheet-idx');
                            containerEl.querySelectorAll('.modal-sheet-tab').forEach((t) => t.classList.remove('active'));
                            containerEl.querySelectorAll('.modal-sheet-pane').forEach((p) => { p.style.display = 'none'; });
                            this.classList.add('active');
                            const pane = document.getElementById(`modal_sheet_${sIdx}`);
                            if (pane) pane.style.display = 'block';
                        });
                    });
                } else if (['pptx', 'ppt'].includes(docExt)) {
                    if (docExt === 'ppt' && data.html) {
                        containerEl.innerHTML = `<div class="modal-doc-a4-sheet">${data.html}</div>`;
                        return;
                    }
                    let slidesHtml = '<div style="width:100%; max-width:860px;">';
                    if (data.slides && data.slides.length > 0) {
                        data.slides.forEach((sl) => {
                            const safeTitle = window.STUDocViewer.escapeHtml(sl.title);
                            const safeItems = (sl.content || []).map((c) => `<li>${window.STUDocViewer.escapeHtml(c)}</li>`).join('');
                            slidesHtml += `
                                <div class="pptx-slide-card" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; padding:18px; margin-bottom:14px; box-shadow:0 2px 6px rgba(0,0,0,0.04);">
                                    <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e2e8f0; padding-bottom:8px; margin-bottom:10px; gap:10px;">
                                        <span style="background:#ea580c; color:#fff; font-size:11px; font-weight:700; padding:2px 8px; border-radius:4px; white-space:nowrap;">Slide ${Number(sl.index) || 1}</span>
                                        <strong style="font-size:14px; color:#0f172a;">${safeTitle}</strong>
                                    </div>
                                    <ul style="margin:0; padding-left:20px; line-height:1.6; color:#334155; font-size:13.5px;">
                                        ${safeItems}
                                    </ul>
                                </div>
                            `;
                        });
                    } else {
                        slidesHtml += '<div style="background:#fff; padding:32px; border-radius:8px;">Không trích xuất được nội dung slide.</div>';
                    }
                    slidesHtml += '</div>';
                    containerEl.innerHTML = slidesHtml;
                } else {
                    containerEl.innerHTML = `<div class="modal-doc-a4-sheet">${data.html || 'Không thể xem trước tệp định dạng này.'}</div>`;
                }
            })
            .catch((err) => {
                if (loadingEl) loadingEl.style.display = 'none';
                configureToolbarForMode('none');
                if (containerEl) {
                    const safeErr = window.STUDocViewer.escapeHtml(err && err.message ? err.message : 'Lỗi kết nối');
                    containerEl.innerHTML = `<div class="stu-alert stu-alert-danger" style="margin:20px;">Lỗi kết nối khi tải tài liệu: ${safeErr}</div>`;
                }
            });
        });
    });
})();
</script>
