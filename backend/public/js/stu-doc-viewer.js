/**
 * STU Document Viewer Engine (Offline PDF.js + Image Zoom/Rotate + Clean Print).
 * Dùng chung cho Modal Trình Xem (<x-trinh-xem-tai-lieu />) và Trang Xem Trước Toàn Màn Hình.
 */
(function (global) {
    'use strict';

    let pdfJsLoadPromise = null;

    /** Escape ký tự đặc biệt HTML để chống XSS khi dựng nội dung trình xem tài liệu. */
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** Gắn hoặc nối thêm tham số truy vấn (query string) vào URL tải tài liệu. */
    function appendQueryParam(url, key, val) {
        if (!url) return '';
        const sep = url.includes('?') ? '&' : '?';
        return `${url}${sep}${encodeURIComponent(key)}=${encodeURIComponent(val)}`;
    }

    /** Nạp thư viện PDF.js cục bộ (offline) theo cơ chế singleton và cấu hình worker URL. */
    function ensurePdfJs(pdfJsUrl, workerUrl) {
        if (global.pdfjsLib) {
            global.pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;
            return Promise.resolve(global.pdfjsLib);
        }
        if (pdfJsLoadPromise) {
            return pdfJsLoadPromise;
        }
        pdfJsLoadPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = pdfJsUrl;
            script.async = true;
            script.onload = () => {
                if (global.pdfjsLib) {
                    global.pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;
                    resolve(global.pdfjsLib);
                } else {
                    pdfJsLoadPromise = null;
                    reject(new Error('Không thể khởi tạo thư viện PDF.js.'));
                }
            };
            script.onerror = () => {
                pdfJsLoadPromise = null;
                reject(new Error('Không thể tải tệp PDF.js nội bộ.'));
            };
            document.head.appendChild(script);
        });
        return pdfJsLoadPromise;
    }

    /** Hiển thị khung thông báo khi tệp tài liệu không tồn tại hoặc không xem trước được. */
    function renderMissingFileCard(container, title, ext, downloadUrl) {
        if (!container) return;
        const safeTitle = escapeHtml(title || 'Tài liệu đính kèm');
        const safeExt = escapeHtml((ext || 'FILE').toUpperCase());
        const safeDownload = escapeHtml(downloadUrl || '#');

        container.innerHTML = `
            <div style="width:100%; max-width:560px; margin:28px auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:32px 28px; text-align:center; box-shadow:0 8px 24px -6px rgba(15,23,42,0.08);">
                <div style="width:56px; height:56px; margin:0 auto 14px; border-radius:14px; background:#eff6ff; color:#1d4ed8; display:flex; align-items:center; justify-content:center;">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <span style="display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#fef3c7; color:#92400e; margin-bottom:10px;">
                    ${safeExt} &bull; Chưa có tệp vật lý
                </span>
                <h4 style="margin:0 0 8px 0; font-size:16px; font-weight:700; color:#0f172a; line-height:1.4;">
                    ${safeTitle}
                </h4>
                <p style="margin:0 0 20px 0; font-size:13.5px; color:#64748b; line-height:1.55;">
                    Bản ghi tài liệu này hiện chưa có tệp đính kèm vật lý trên máy chủ (hoặc là dữ liệu minh họa). Bạn vẫn có thể tải bản văn bản chuẩn về máy.
                </p>
                <a href="${safeDownload}" class="stu-btn stu-btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Tải về máy (.pdf)</span>
                </a>
            </div>
        `;
    }

    /** Khởi tạo phiên xem PDF (quản lý zoom, xoay trang, render theo khung nhìn và sự kiện trạng thái). */
    function createPdfSession(opts) {
        const container = opts.container;
        const scrollRoot = opts.scrollRoot || container;
        const rawUrl = appendQueryParam(opts.viewUrl, 'raw', '1');
        const onState = typeof opts.onState === 'function' ? opts.onState : function () {};

        let destroyed = false;
        let pdfDoc = null;
        let currentPage = 1;
        let totalPages = 0;
        let scale = 1.0;
        let rotation = 0;
        let observer = null;
        const renderTasks = new Map();
        const renderedSignatures = new Map();

        /** Phát sự kiện cập nhật trạng thái trang/tỉ lệ zoom hiện tại cho giao diện thanh công cụ. */
        function emit(extra) {
            onState(Object.assign({
                totalPages,
                currentPage,
                scale,
                rotation,
                status: 'ready',
            }, extra || {}));
        }

        /** Hủy toàn bộ tác vụ render PDF.js đang chạy dở khi đổi mức zoom hoặc đóng modal. */
        function cancelAllRenderTasks() {
            renderTasks.forEach((task) => {
                try { task.cancel(); } catch (_) {}
            });
            renderTasks.clear();
        }

        /** Trả về danh sách phần tử DOM bọc từng trang PDF trong vùng hiển thị. */
        function getPageWrappers() {
            return container ? Array.from(container.querySelectorAll('.stu-pdf-page-wrap')) : [];
        }

        /** Vẽ nội dung một trang PDF cụ thể lên thẻ canvas theo tỉ lệ zoom và góc xoay hiện tại. */
        async function renderPage(pageNum) {
            if (destroyed || !pdfDoc) return;
            const wrap = container.querySelector(`.stu-pdf-page-wrap[data-page="${pageNum}"]`);
            if (!wrap) return;

            const sig = `${scale.toFixed(3)}:${rotation}`;
            if (renderedSignatures.get(pageNum) === sig) {
                return;
            }

            if (renderTasks.has(pageNum)) {
                try { renderTasks.get(pageNum).cancel(); } catch (_) {}
                renderTasks.delete(pageNum);
            }

            try {
                const page = await pdfDoc.getPage(pageNum);
                if (destroyed) return;

                const dpr = Math.min(global.devicePixelRatio || 1, 2);
                const viewport = page.getViewport({ scale, rotation });

                wrap.style.width = Math.floor(viewport.width) + 'px';
                wrap.style.height = Math.floor(viewport.height) + 'px';

                let canvas = wrap.querySelector('canvas');
                if (!canvas) {
                    canvas = document.createElement('canvas');
                    canvas.style.display = 'block';
                    wrap.innerHTML = '';
                    wrap.appendChild(canvas);
                }

                canvas.width = Math.floor(viewport.width * dpr);
                canvas.height = Math.floor(viewport.height * dpr);
                canvas.style.width = Math.floor(viewport.width) + 'px';
                canvas.style.height = Math.floor(viewport.height) + 'px';

                const ctx = canvas.getContext('2d', { alpha: false });
                const renderContext = {
                    canvasContext: ctx,
                    viewport,
                    transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
                };

                const task = page.render(renderContext);
                renderTasks.set(pageNum, task);
                await task.promise;
                renderTasks.delete(pageNum);

                if (!destroyed) {
                    renderedSignatures.set(pageNum, sig);
                }
            } catch (err) {
                if (err && err.name === 'RenderingCancelledException') {
                    return;
                }
                if (!destroyed) {
                    wrap.innerHTML = `<div style="padding:24px; color:#dc2626; font-size:13px;">Không thể kết xuất trang ${pageNum}.</div>`;
                }
            }
        }

        /** Tạo lại khung chờ cho toàn bộ trang PDF và gắn observer để chỉ render trang sắp cuộn tới. */
        async function rebuildPagePlaceholders() {
            if (destroyed || !pdfDoc || !container) return;
            cancelAllRenderTasks();
            renderedSignatures.clear();

            const firstPage = await pdfDoc.getPage(1);
            if (destroyed) return;
            const defaultViewport = firstPage.getViewport({ scale, rotation });

            const stack = document.createElement('div');
            stack.className = 'stu-pdf-pages';
            stack.style.cssText = 'display:flex; flex-direction:column; align-items:center; gap:14px; width:100%; padding:4px 0 18px 0;';

            for (let i = 1; i <= totalPages; i++) {
                const wrap = document.createElement('div');
                wrap.className = 'stu-pdf-page-wrap';
                wrap.setAttribute('data-page', String(i));
                wrap.style.cssText = `width:${Math.floor(defaultViewport.width)}px; height:${Math.floor(defaultViewport.height)}px; background:#ffffff; border-radius:4px; box-shadow:0 4px 14px rgba(15,23,42,0.12); overflow:hidden; position:relative; flex-shrink:0; display:flex; align-items:center; justify-content:center;`;
                wrap.innerHTML = `<span style="font-size:12px; color:#94a3b8; font-weight:600;">Trang ${i} / ${totalPages}...</span>`;
                stack.appendChild(wrap);
            }

            container.innerHTML = '';
            container.appendChild(stack);

            if (observer) {
                observer.disconnect();
            }

            const ratios = new Map();
            observer = new IntersectionObserver((entries) => {
                if (destroyed) return;
                entries.forEach((entry) => {
                    const p = Number(entry.target.getAttribute('data-page'));
                    if (entry.isIntersecting) {
                        ratios.set(p, entry.intersectionRatio);
                        renderPage(p);
                    } else {
                        ratios.delete(p);
                    }
                });

                if (ratios.size > 0) {
                    let bestPage = currentPage;
                    let bestRatio = -1;
                    ratios.forEach((r, p) => {
                        if (r > bestRatio) {
                            bestRatio = r;
                            bestPage = p;
                        }
                    });
                    if (bestPage !== currentPage) {
                        currentPage = bestPage;
                        emit({ status: 'ready' });
                    }
                }
            }, {
                root: scrollRoot && scrollRoot !== container ? scrollRoot : null,
                rootMargin: '250px 0px',
                threshold: [0.05, 0.25, 0.5, 0.75],
            });

            getPageWrappers().forEach((el) => observer.observe(el));
            renderPage(1);
            if (totalPages > 1) renderPage(2);
        }

        /** Tải tệp PDF từ server, khởi tạo phiên PDF.js và bắt đầu hiển thị trang đầu tiên. */
        async function start() {
            emit({ status: 'loading' });
            try {
                // Kiểm tra trước xem tệp có tồn tại và có quyền truy cập không
                const headRes = await fetch(rawUrl, { credentials: 'same-origin' });
                if (destroyed) return;

                if (!headRes.ok) {
                    if (headRes.status === 404) {
                        renderMissingFileCard(container, opts.title, 'pdf', opts.downloadUrl);
                        emit({ status: 'missing' });
                        return;
                    }
                    let errMsg = `Không thể mở tài liệu (HTTP ${headRes.status}).`;
                    try {
                        const errJson = await headRes.json();
                        if (errJson && errJson.message) errMsg = errJson.message;
                    } catch (_) {}
                    emit({ status: 'error', errorMessage: errMsg });
                    return;
                }

                const contentType = (headRes.headers.get('content-type') || '').toLowerCase();
                if (!contentType.includes('pdf')) {
                    emit({ status: 'error', errorMessage: 'Định dạng phản hồi không phải PDF hợp lệ.' });
                    return;
                }

                const pdfBytes = await headRes.arrayBuffer();
                if (destroyed) return;

                const pdfjsLib = await ensurePdfJs(opts.pdfJsUrl, opts.workerUrl);
                if (destroyed) return;

                const loadingTask = pdfjsLib.getDocument({ data: pdfBytes });
                pdfDoc = await loadingTask.promise;
                if (destroyed) {
                    pdfDoc.destroy();
                    return;
                }

                totalPages = pdfDoc.numPages || 1;
                currentPage = 1;

                // Tính tỷ lệ fit-to-width tự động dựa trên khung cuộn hiện tại
                const firstPage = await pdfDoc.getPage(1);
                if (destroyed) return;
                const naturalViewport = firstPage.getViewport({ scale: 1.0, rotation: 0 });
                const availableWidth = Math.max(320, ((scrollRoot && scrollRoot.clientWidth) ? scrollRoot.clientWidth : 860) - 56);
                scale = Math.min(1.45, Math.max(0.75, availableWidth / naturalViewport.width));

                await rebuildPagePlaceholders();
                emit({ status: 'ready' });
            } catch (err) {
                if (destroyed) return;
                emit({
                    status: 'error',
                    errorMessage: (err && err.message) ? err.message : 'Lỗi kết xuất PDF.',
                });
            }
        }

        start();

        return {
            async setZoom(nextScale) {
                if (destroyed || !pdfDoc) return;
                const clamped = Math.min(2.25, Math.max(0.5, nextScale));
                if (Math.abs(clamped - scale) < 0.01) return;
                scale = clamped;
                const prevPage = currentPage;
                await rebuildPagePlaceholders();
                emit({ status: 'ready' });
                const target = container.querySelector(`.stu-pdf-page-wrap[data-page="${prevPage}"]`);
                if (target) target.scrollIntoView({ behavior: 'auto', block: 'start' });
            },
            async fitWidth() {
                if (destroyed || !pdfDoc) return;
                const page = await pdfDoc.getPage(currentPage || 1);
                const vp = page.getViewport({ scale: 1.0, rotation });
                const availableWidth = Math.max(320, ((scrollRoot && scrollRoot.clientWidth) ? scrollRoot.clientWidth : 860) - 56);
                await this.setZoom(Math.min(1.6, Math.max(0.6, availableWidth / vp.width)));
            },
            async rotate(deltaDeg) {
                if (destroyed || !pdfDoc) return;
                rotation = (rotation + deltaDeg + 360) % 360;
                const prevPage = currentPage;
                await rebuildPagePlaceholders();
                emit({ status: 'ready' });
                const target = container.querySelector(`.stu-pdf-page-wrap[data-page="${prevPage}"]`);
                if (target) target.scrollIntoView({ behavior: 'auto', block: 'start' });
            },
            goToPage(pageNum) {
                if (destroyed || !pdfDoc) return;
                const targetNum = Math.min(totalPages, Math.max(1, Number(pageNum) || 1));
                const wrap = container.querySelector(`.stu-pdf-page-wrap[data-page="${targetNum}"]`);
                if (wrap) {
                    wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    currentPage = targetNum;
                    emit({ status: 'ready' });
                }
            },
            getState() {
                return { totalPages, currentPage, scale, rotation };
            },
            destroy() {
                destroyed = true;
                cancelAllRenderTasks();
                if (observer) {
                    observer.disconnect();
                    observer = null;
                }
                if (pdfDoc) {
                    try { pdfDoc.destroy(); } catch (_) {}
                    pdfDoc = null;
                }
            },
        };
    }

    /** Mở luồng in tài liệu sạch (iframe ẩn cho PDF/ảnh/HTML) giữ nguyên bố cục trang. */
    function printDocumentContent(opts) {
        if (opts && opts.pdfUrl) {
            const iframe = document.createElement('iframe');
            iframe.style.cssText = 'position:fixed; right:0; bottom:0; width:0; height:0; border:0; visibility:hidden;';
            iframe.src = appendQueryParam(opts.pdfUrl, 'raw', '1');
            document.body.appendChild(iframe);
            iframe.onload = function () {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (_) {
                    global.open(opts.pdfUrl, '_blank');
                }
                setTimeout(() => iframe.remove(), 60000);
            };
            return;
        }

        const sourceEl = opts && opts.element;
        if (!sourceEl) {
            global.print();
            return;
        }

        const iframe = document.createElement('iframe');
        iframe.style.cssText = 'position:fixed; right:0; bottom:0; width:0; height:0; border:0; visibility:hidden;';
        document.body.appendChild(iframe);

        const doc = iframe.contentWindow.document;
        const safeTitle = escapeHtml((opts && opts.title) || 'Tài liệu Hội đồng trường STU');

        doc.open();
        doc.write(`<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>${safeTitle}</title>
<style>
  @page { size: A4; margin: 14mm; }
  body {
    font-family: 'Times New Roman', Georgia, serif;
    color: #0f172a;
    margin: 0;
    padding: 0;
    line-height: 1.55;
    font-size: 13.5pt;
  }
  .modal-doc-a4-sheet, .doc-a4-sheet {
    box-shadow: none !important;
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    min-height: auto !important;
    transform: none !important;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
    font-size: 11pt;
  }
  th, td {
    border: 1px solid #cbd5e1;
    padding: 6px 8px;
    vertical-align: top;
  }
  th {
    background: #f1f5f9 !important;
    font-weight: 700;
  }
  img {
    max-width: 100% !important;
    height: auto !important;
    transform: none !important;
  }
  .pptx-slide-card {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 14px;
    margin-bottom: 12px;
    page-break-inside: avoid;
  }
</style>
</head>
<body>${sourceEl.innerHTML}</body>
</html>`);
        doc.close();

        setTimeout(() => {
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } finally {
                setTimeout(() => iframe.remove(), 60000);
            }
        }, 120);
    }

    global.STUDocViewer = {
        escapeHtml,
        appendQueryParam,
        renderMissingFileCard,
        createPdfSession,
        printDocumentContent,
    };
})(window);
