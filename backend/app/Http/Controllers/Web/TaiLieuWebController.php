<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TaiLieu;
use App\Services\DocumentPreviewService;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller Kho Văn bản & Tài liệu số (Routes `/documents/*` - BR-05, BR-06).
 *
 * Công dụng:
 * - Tập trung tra cứu, tải về, stream trực tiếp hoặc xem trước (preview) các tệp PDF, Word, Excel, PowerPoint.
 * - Kiểm soát quyền truy cập nghiêm ngặt: chặn `UNIT_REP`, `EXECUTING_UNIT`, `RECTOR_OFFICE` xem/tải tài liệu `INTERNAL`.
 */
class TaiLieuWebController extends Controller
{
    /**
     * Inject DocumentPreviewService qua Constructor (Dependency Injection của Laravel) để parse file Office sang HTML.
     */
    public function __construct(
        protected DocumentPreviewService $previewService
    ) {}

    /**
     * Danh sách tài liệu và văn bản số (BR-05, BR-06)
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isCouncilMember = $user && in_array($user->role, ['CHAIR', 'VICE_CHAIR', 'SECRETARY', 'MEMBER', 'ADMIN']);

        $query = TaiLieu::with(['nguoiDung', 'phienHop', 'nghiQuyet', 'hoSoTrinh']);

        // Tìm kiếm theo mã (#TL-..., #1, 1) hoặc tên tài liệu
        if ($search = trim((string) $request->input('search'))) {
            $docId = SearchCodeHelper::extractNumericId($search, ['tl']);

            $query->where(function ($q) use ($search, $docId) {
                $q->where('TenTaiLieu', 'like', "%{$search}%");

                if ($docId !== null) {
                    $q->orWhere('MaTaiLieu', $docId);
                }
            });
        }

        // Lọc theo loại tài liệu
        if ($type = $request->input('type')) {
            if ($type !== 'ALL') {
                $query->where('LoaiTaiLieu', $type);
            }
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $documents = $query->orderBy('MaTaiLieu', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $types = TaiLieu::select('LoaiTaiLieu')->distinct()->pluck('LoaiTaiLieu')->filter();

        return view('pages.tailieu.danhsach', compact('documents', 'types', 'isCouncilMember'));
    }

    /**
     * Tải lên tài liệu mới vào Kho tài liệu số (POST /documents — bảng TAI_LIEU).
     */
    public function store(Request $request): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'], true)) {
            return redirect()->route('documents.index')
                ->with('error', 'Bạn không có thẩm quyền thêm tài liệu vào Kho tài liệu số.');
        }

        $validated = $request->validate([
            'TenTaiLieu' => ['required', 'string', 'max:255'],
            'LoaiTaiLieu' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,png,jpg,jpeg'],
        ], [
            'TenTaiLieu.required' => 'Vui lòng nhập tên tài liệu.',
            'LoaiTaiLieu.required' => 'Vui lòng chọn phân loại tài liệu.',
            'file.required' => 'Vui lòng chọn tập tin tải lên.',
            'file.max' => 'Dung lượng tệp không được vượt quá 20MB.',
            'file.extensions' => 'Định dạng tập tin không được hỗ trợ (PDF, Word, Excel, PowerPoint, ảnh hoặc nén .zip/.rar).',
        ]);

        $tenTaiLieu = trim($validated['TenTaiLieu']);
        if (DuplicateNameChecker::exists(TaiLieu::query(), 'TenTaiLieu', $tenTaiLieu)) {
            return DuplicateNameChecker::failWeb('TenTaiLieu', "Tài liệu có tên \"{$tenTaiLieu}\" đã tồn tại trong Kho tài liệu số.");
        }

        $uploadedFile = $request->file('file');
        $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
        $fileName = time() . '_' . $safeName;
        $path = $uploadedFile->storeAs('documents/library', $fileName, 'public');

        $doc = TaiLieu::create([
            'TenTaiLieu' => $tenTaiLieu,
            'LoaiTaiLieu' => trim($validated['LoaiTaiLieu']),
            'DuongDan' => '/storage/' . $path,
            'DinhDang' => strtolower((string) $uploadedFile->getClientOriginalExtension()),
            'DungLuong' => (int) $uploadedFile->getSize(),
            'NgayTaiLen' => now(),
            'MaNguoiDung' => Auth::user()?->MaNguoiDung ?? 1,
        ]);

        return redirect()->route('documents.index')
            ->with('success', "Đã tải lên Tài liệu #TL-{$doc->MaTaiLieu} (\"{$doc->TenTaiLieu}\") vào Kho tài liệu số thành công.");
    }

    /**
     * Cập nhật thông tin hoặc thay thế tập tin Tài liệu (PUT /documents/{id} — bảng TAI_LIEU).
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'], true)) {
            return redirect()->route('documents.index')
                ->with('error', 'Bạn không có thẩm quyền cập nhật tài liệu.');
        }

        $doc = TaiLieu::findOrFail($id);

        $validated = $request->validate([
            'TenTaiLieu' => ['required', 'string', 'max:255'],
            'LoaiTaiLieu' => ['required', 'string', 'max:100'],
            'file' => ['nullable', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,png,jpg,jpeg'],
        ], [
            'TenTaiLieu.required' => 'Vui lòng nhập tên tài liệu.',
            'LoaiTaiLieu.required' => 'Vui lòng chọn phân loại tài liệu.',
            'file.max' => 'Dung lượng tệp không được vượt quá 20MB.',
            'file.extensions' => 'Định dạng tập tin không được hỗ trợ.',
        ]);

        $tenTaiLieu = trim($validated['TenTaiLieu']);
        if (DuplicateNameChecker::exists(TaiLieu::where('MaTaiLieu', '!=', $doc->MaTaiLieu), 'TenTaiLieu', $tenTaiLieu)) {
            return DuplicateNameChecker::failWeb('TenTaiLieu', "Tài liệu có tên \"{$tenTaiLieu}\" đã tồn tại trong Kho tài liệu số.");
        }

        $updateData = [
            'TenTaiLieu' => $tenTaiLieu,
            'LoaiTaiLieu' => trim($validated['LoaiTaiLieu']),
        ];

        if ($request->hasFile('file')) {
            $uploadedFile = $request->file('file');
            $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
            $fileName = time() . '_' . $safeName;
            $path = $uploadedFile->storeAs('documents/library', $fileName, 'public');

            $updateData['DuongDan'] = '/storage/' . $path;
            $updateData['DinhDang'] = strtolower((string) $uploadedFile->getClientOriginalExtension());
            $updateData['DungLuong'] = (int) $uploadedFile->getSize();
            $updateData['NgayTaiLen'] = now();
        }

        $doc->update($updateData);

        return redirect()->route('documents.index')
            ->with('success', "Đã cập nhật Tài liệu #TL-{$doc->MaTaiLieu} (\"{$doc->TenTaiLieu}\") thành công.");
    }

    /**
     * Tải tệp tài liệu an toàn có kiểm soát phân quyền (Access Control Matrix)
     */
    public function download(int $id): Response|RedirectResponse
    {
        $user = Auth::user();
        $doc = TaiLieu::findOrFail($id);

        $isCouncilMember = $user && in_array($user->role, ['CHAIR', 'VICE_CHAIR', 'SECRETARY', 'MEMBER', 'ADMIN']);

        // [Security] Chặn người ngoài/đại diện đơn vị tải tài liệu nội bộ HĐT
        if ($doc->LoaiTaiLieu === 'INTERNAL' && !$isCouncilMember) {
            return back()->with('error', 'Bạn không có thẩm quyền truy cập tài liệu nội bộ bảo mật của Hội đồng trường.');
        }

        $realPath = $this->getRealFilePath($doc);
        if ($realPath && file_exists($realPath)) {
            $ext = pathinfo($realPath, PATHINFO_EXTENSION);
            $downloadName = $doc->TenTaiLieu;
            if (!str_ends_with(strtolower($downloadName), '.' . strtolower($ext))) {
                $downloadName .= '.' . $ext;
            }
            return response()->download($realPath, $downloadName);
        }

        // Fallback: Trả về file văn bản bảo mật nếu là file minh họa
        $fallbackName = $doc->TenTaiLieu;
        if (!str_ends_with(strtolower($fallbackName), '.pdf')) {
            $fallbackName .= '.pdf';
        }
        $content = "%PDF-1.4\n% STU Council Official Document: {$doc->TenTaiLieu}\n1 0 obj\n<< /Title ({$doc->TenTaiLieu}) >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fallbackName . '"',
        ]);
    }

    /**
     * Xem tệp trực tiếp trong trình duyệt (Stream Inline) không ép tải về
     */
    public function view(int $id): Response|RedirectResponse
    {
        $doc = TaiLieu::findOrFail($id);

        if (!$this->canAccessDocument($doc)) {
            if (request()->expectsJson() || request()->boolean('raw')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có thẩm quyền xem tài liệu nội bộ này.',
                ], 403);
            }
            return back()->with('error', 'Bạn không có thẩm quyền xem tài liệu nội bộ này.');
        }

        $realPath = $this->getRealFilePath($doc);
        $ext = strtolower($doc->DinhDang ?: pathinfo($realPath ?: $doc->DuongDan, PATHINFO_EXTENSION));

        // Đối với file Office (.docx, .xlsx, .pptx), trình duyệt không thể xem raw trực tiếp mà sẽ tự tải về,
        // do đó chuyển hướng sang trang preview trực quan của hệ thống
        if (in_array($ext, ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'])) {
            return redirect()->route('documents.preview', $id);
        }

        if ($realPath && file_exists($realPath)) {
            $mime = match ($ext) {
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                'txt' => 'text/plain; charset=UTF-8',
                'csv' => 'text/csv; charset=UTF-8',
                default => mime_content_type($realPath) ?: 'application/octet-stream',
            };

            return response()->file($realPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . rawurlencode($doc->TenTaiLieu) . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (request()->expectsJson() || request()->boolean('raw')) {
            return response()->json([
                'success' => false,
                'file_missing' => true,
                'message' => 'Tệp tài liệu vật lý chưa tồn tại trên máy chủ.',
            ], 404);
        }

        return redirect()->route('documents.preview', $id);
    }

    /**
     * Trang xem trước tài liệu trực tiếp toàn màn hình (Trình xem trực tuyến chuyên dụng)
     */
    public function preview(int $id): View|RedirectResponse
    {
        $doc = TaiLieu::with(['hoSoTrinh', 'phienHop', 'nghiQuyet'])->findOrFail($id);

        if (!$this->canAccessDocument($doc)) {
            return redirect()->route('submissions.index')->with('error', 'Bạn không có thẩm quyền xem tài liệu nội bộ này.');
        }

        $backUrl = route('submissions.index');
        if (request('back')) {
            $backUrl = request('back');
        } elseif ($doc->hoSoTrinh->isNotEmpty()) {
            $backUrl = route('submissions.show', $doc->hoSoTrinh->first()->MaHoSo);
        } elseif ($doc->phienHop->isNotEmpty()) {
            $backUrl = route('meetings.show', ['id' => $doc->phienHop->first()->MaPhienHop, 'tab' => 'docs']);
        } elseif ($doc->nghiQuyet->isNotEmpty()) {
            $backUrl = route('resolutions.show', $doc->nghiQuyet->first()->MaNghiQuyet);
        } elseif (url()->previous() && url()->previous() !== url()->current()) {
            $backUrl = url()->previous();
        }

        $payload = $this->buildPreviewPayload($doc);

        return view('pages.tailieu.xemtruoc', [
            'doc' => $doc,
            'ext' => $payload['ext'],
            'fileExists' => $payload['file_exists'],
            'previewHtml' => $payload['html'],
            'sheets' => $payload['sheets'],
            'slides' => $payload['slides'],
            'realPath' => $payload['real_path'],
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * API trả về nội dung phân tích để hiển thị ngay trong popup modal
     */
    public function content(int $id): JsonResponse
    {
        $doc = TaiLieu::findOrFail($id);

        if (!$this->canAccessDocument($doc)) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền truy cập tài liệu này.',
            ], 403);
        }

        $payload = $this->buildPreviewPayload($doc);

        return response()->json([
            'success' => true,
            'id' => $doc->MaTaiLieu,
            'title' => $doc->TenTaiLieu,
            'type' => $doc->LoaiTaiLieu ?? 'Tài liệu đính kèm',
            'extension' => $payload['ext'],
            'file_exists' => $payload['file_exists'],
            'size' => $doc->DungLuong,
            'size_formatted' => $doc->DungLuong ? number_format($doc->DungLuong / 1024, 1) . ' KB' : '—',
            'view_url' => route('documents.view', $doc->MaTaiLieu),
            'preview_url' => route('documents.preview', $doc->MaTaiLieu),
            'download_url' => route('documents.download', $doc->MaTaiLieu),
            'html' => $payload['html'],
            'sheets' => $payload['sheets'],
            'slides' => $payload['slides'],
        ]);
    }

    /**
     * Kiểm tra quyền xem/tải tài liệu (chặn tài liệu INTERNAL với đơn vị ngoài HĐT).
     */
    protected function canAccessDocument(TaiLieu $doc): bool
    {
        if ($doc->LoaiTaiLieu !== 'INTERNAL') {
            return true;
        }

        $user = Auth::user();
        return $user && in_array($user->role, ['CHAIR', 'VICE_CHAIR', 'SECRETARY', 'MEMBER', 'ADMIN']);
    }

    /**
     * Chuẩn bị nội dung xem trước dùng chung cho cả trang `preview()` và API modal `content()`.
     *
     * @return array{ext: string, file_exists: bool, real_path: ?string, html: string, sheets: array, slides: array}
     */
    protected function buildPreviewPayload(TaiLieu $doc): array
    {
        $realPath = $this->getRealFilePath($doc);
        $ext = strtolower($doc->DinhDang ?: pathinfo($realPath ?: $doc->DuongDan, PATHINFO_EXTENSION));
        $fileExists = ($realPath !== null && file_exists($realPath));

        $html = '';
        $sheets = [];
        $slides = [];

        if ($fileExists) {
            if (in_array($ext, ['docx', 'doc'])) {
                $html = $this->previewService->convertDocxToHtml($realPath);
            } elseif ($ext === 'xls') {
                $html = $this->previewService->legacyOfficeNotice('XLS', '.xlsx hoặc .pdf');
            } elseif ($ext === 'xlsx') {
                $res = $this->previewService->convertXlsxToHtml($realPath);
                $sheets = $res['sheets'] ?? [];
            } elseif ($ext === 'ppt') {
                $html = $this->previewService->legacyOfficeNotice('PPT', '.pptx hoặc .pdf');
            } elseif ($ext === 'pptx') {
                $res = $this->previewService->convertPptxToHtml($realPath);
                $slides = $res['slides'] ?? [];
            } elseif (in_array($ext, ['txt', 'csv'])) {
                $content = file_get_contents($realPath);
                $html = '<pre style="padding:16px; background:#f8fafc; border-radius:6px; font-size:13px; line-height:1.55; white-space:pre-wrap; word-break:break-word;">'
                    . htmlspecialchars((string) $content) . '</pre>';
            }
        }

        return [
            'ext' => $ext,
            'file_exists' => $fileExists,
            'real_path' => $realPath,
            'html' => $html,
            'sheets' => $sheets,
            'slides' => $slides,
        ];
    }

    /**
     * Ẩn tài liệu (Soft Delete - bảo toàn dữ liệu trong CSDL)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (!in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền ẩn tài liệu.');
        }

        $doc = TaiLieu::findOrFail($id);
        $doc->delete();

        return back()->with('success', "Đã ẩn tài liệu \"{$doc->TenTaiLieu}\" khỏi danh sách hiển thị (dữ liệu được bảo toàn).");
    }

    /**
     * Xác định đường dẫn vật lý thực tế của file trên server
     */
    protected function getRealFilePath(TaiLieu $doc): ?string
    {
        $cleanRel = str_replace(['/storage/', 'storage/'], '', $doc->DuongDan);
        if (Storage::disk('public')->exists($cleanRel)) {
            return Storage::disk('public')->path($cleanRel);
        }

        $localPath = public_path($doc->DuongDan);
        if (file_exists($localPath)) {
            return $localPath;
        }

        $storagePath = storage_path('app/public/' . $cleanRel);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        return null;
    }
}
