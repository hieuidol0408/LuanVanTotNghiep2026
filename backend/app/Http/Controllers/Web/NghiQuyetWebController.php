<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DonVi;
use App\Models\HoSoTrinh;
use App\Models\NghiQuyet;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Support\DuplicateNameChecker;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller Quản lý Nghị quyết Hội đồng trường (Routes `/resolutions/*`).
 *
 * Công dụng:
 * - Soạn thảo dự thảo (`store`), gắn liên kết đa chiều N-N với Hồ sơ trình & Nội dung biểu quyết (`syncResolutionLinks`),
 *   đính kèm văn bản scan, Ký ban hành (đặc quyền CHAIR) và Công bố hiệu lực toàn trường (`publish`).
 */
class NghiQuyetWebController extends Controller
{
    /**
     * Danh sách Nghị quyết kèm bộ lọc khoảng ngày, trạng thái, phiên họp, năm và tìm kiếm mã #NQ- (GET /resolutions).
     */
    public function index(Request $request): View
    {
        // Quy định phản biện: Chỉ lấy các Nghị quyết thuộc Phiên họp ĐÃ KẾT THÚC (scopeFromEndedMeetings)
        // Kèm chuỗi quan hệ nhiemVu -> phanCongNhiemVu -> baoCao để tính % tiến độ thực hiện thực tế từ CSDL
        $query = NghiQuyet::fromEndedMeetings()
            ->with([
                'phienHop',
                'hoSoTrinh',
                'nhiemVu.phanCongNhiemVu.baoCao',
                'taiLieu',
            ]);

        // 1. Tìm kiếm theo từ khóa & mã nghị quyết (#NQ-..., #1, 1, số hiệu, trích yếu, nội dung)
        if ($search = trim((string) $request->input('search'))) {
            $resolutionId = SearchCodeHelper::extractNumericId($search, ['nq']);

            $query->where(function ($q) use ($search, $resolutionId) {
                $q->where('SoNghiQuyet', 'like', "%{$search}%")
                    ->orWhere('TrichYeu', 'like', "%{$search}%")
                    ->orWhere('NoiDung', 'like', "%{$search}%");

                if ($resolutionId !== null) {
                    $q->orWhere('MaNghiQuyet', $resolutionId);
                }

                // Hỗ trợ tìm kiếm thông minh theo từng từ khóa nếu chuỗi có nhiều từ
                $words = array_filter(explode(' ', $search));
                if (count($words) > 1) {
                    $q->orWhere(function ($subQ) use ($words) {
                        foreach ($words as $w) {
                            $subQ->where(function ($wQ) use ($w) {
                                $wQ->where('TrichYeu', 'like', "%{$w}%")
                                    ->orWhere('NoiDung', 'like', "%{$w}%")
                                    ->orWhere('SoNghiQuyet', 'like', "%{$w}%");
                            });
                        }
                    });
                }
            });
        }

        // 2. Tìm kiếm nâng cao: Lọc theo khoảng thời gian ban hành (Từ ngày - Đến ngày)
        if ($fromDate = $request->input('from_date')) {
            $query->whereDate('NgayBanHanh', '>=', $fromDate);
        }
        if ($toDate = $request->input('to_date')) {
            $query->whereDate('NgayBanHanh', '<=', $toDate);
        }

        // 2. Lọc theo trạng thái
        if ($status = $request->input('status')) {
            if ($status !== 'ALL') {
                if ($status === 'DRAFT') {
                    $query->whereIn('TrangThai', ['DRAFT', 'Dự thảo']);
                } elseif ($status === 'SIGNED') {
                    $query->whereIn('TrangThai', ['SIGNED', 'Đã ký ban hành', 'Đã ký']);
                } elseif ($status === 'PUBLISHED') {
                    $query->whereIn('TrangThai', ['PUBLISHED', 'Đã công bố hiệu lực', 'Đã công bố']);
                } else {
                    $query->where('TrangThai', $status);
                }
            }
        }

        // 3. Lọc theo phiên họp
        if ($meetingId = $request->input('meeting_id')) {
            if ($meetingId !== 'ALL') {
                $query->where('MaPhienHop', $meetingId);
            }
        }

        // 4. Lọc theo năm
        if ($year = $request->input('year')) {
            if ($year !== 'ALL') {
                $query->whereYear('NgayBanHanh', $year);
            }
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $resolutions = $query->orderBy('MaNghiQuyet', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $linkable = $this->loadLinkableEntities();
        $meetings = $linkable['meetings'];
        $dossiers = $linkable['dossiers'];
        $votings = $linkable['votings'];

        $years = NghiQuyet::selectRaw('YEAR(NgayBanHanh) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->filter();

        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        $suggestedResolutionNumber = $this->suggestNextResolutionNumber();

        return view('pages.nghiquyet.danhsach', compact('resolutions', 'meetings', 'years', 'dossiers', 'votings', 'role', 'suggestedResolutionNumber'));
    }

    /**
     * Biểu mẫu soạn thảo Nghị quyết mới
     */
    public function create(Request $request): View|RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('resolutions.index')->with('error', 'Bạn không có thẩm quyền soạn thảo Nghị quyết.');
        }

        $meetings = PhienHop::ended()->orderBy('ThoiGianBatDau', 'desc')->get();
        $selectedMeetingId = $request->input('meeting_id') ?? $meetings->first()?->MaPhienHop;

        // Lấy danh sách hồ sơ trình và nội dung biểu quyết của đúng phiên họp đã chọn
        $dossiers = $selectedMeetingId
            ? HoSoTrinh::whereHas('chuongTrinhHop', fn ($q) => $q->where('MaPhienHop', $selectedMeetingId))->get()
            : collect([]);

        $votings = $selectedMeetingId
            ? NoiDungBieuQuyet::whereHas('chuongTrinhHop', fn ($q) => $q->where('MaPhienHop', $selectedMeetingId))->get()
            : collect([]);

        $suggestedResolutionNumber = $this->suggestNextResolutionNumber();

        return view('pages.nghiquyet.taomoi', compact('meetings', 'selectedMeetingId', 'dossiers', 'votings', 'role', 'suggestedResolutionNumber'));
    }

    /**
     * Gợi ý số hiệu Nghị quyết kế tiếp trong năm hiện tại, tránh trùng các số đang hiệu lực/dự thảo.
     */
    private function suggestNextResolutionNumber(): string
    {
        $year = date('Y');
        $activeCodes = NghiQuyet::pluck('SoNghiQuyet');

        $maxSeq = 0;
        $existingMap = [];
        foreach ($activeCodes as $code) {
            $trimmed = trim((string) $code);
            if ($trimmed === '') {
                continue;
            }
            $existingMap[mb_strtolower($trimmed)] = true;
            if (str_contains($trimmed, $year) && preg_match('/^0*([1-9][0-9]*)\b/u', $trimmed, $matches)) {
                $maxSeq = max($maxSeq, (int) $matches[1]);
            }
        }

        $seq = $maxSeq + 1;
        do {
            $candidate = str_pad((string) $seq, 2, '0', STR_PAD_LEFT) . '/NQ-HĐT-' . $year;
            $seq++;
        } while (isset($existingMap[mb_strtolower($candidate)]));

        return $candidate;
    }

    /**
     * Lưu Nghị quyết mới (Dự thảo)
     */
    public function store(Request $request): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('resolutions.index')->with('error', 'Bạn không có thẩm quyền ban hành Nghị quyết.');
        }

        $validated = $request->validate([
            'SoNghiQuyet' => [
                'required',
                'string',
                'max:191',
                Rule::unique('nghi_quyet', 'SoNghiQuyet')->where(fn ($q) => $q->whereNull('deleted_at')->where('TrangThai', '!=', 'Đã ẩn')),
            ],
            'TrichYeu' => ['required', 'string', 'min:5', 'max:255'],
            'NoiDung' => ['required', 'string'],
            'MaPhienHop' => ['required', 'integer', 'exists:phien_hop,MaPhienHop'],
            'NgayBanHanh' => ['required', 'date'],
            'dossier_ids' => ['nullable', 'array'],
            'dossier_ids.*' => ['integer', 'exists:ho_so_trinh,MaHoSo'],
            'voting_ids' => ['nullable', 'array'],
            'voting_ids.*' => ['integer', 'exists:noi_dung_bieu_quyet,MaNoiDung'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf'],
            'file_dinh_kem' => ['nullable', 'file', 'max:20480', 'mimes:pdf'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf'],
        ], [
            'SoNghiQuyet.required' => 'Vui lòng nhập số hiệu nghị quyết (ví dụ: 15/NQ-HĐT).',
            'SoNghiQuyet.unique' => 'Số hiệu nghị quyết này đã tồn tại trong hệ thống.',
            'TrichYeu.required' => 'Vui lòng nhập trích yếu nghị quyết.',
            'NoiDung.required' => 'Vui lòng nhập toàn văn nội dung nghị quyết.',
            'MaPhienHop.required' => 'Vui lòng chọn phiên họp liên kết.',
            'NgayBanHanh.required' => 'Vui lòng chọn ngày ban hành.',
            'file.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf).',
            'file_dinh_kem.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf).',
            'files.*.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf), không nhận file Word.',
        ]);

        // [Chốt chặn 1] Chỉ cho phép tạo Nghị quyết cho Phiên họp ĐÃ KẾT THÚC (đã chốt ThoiGianKetThuc)
        $meeting = PhienHop::findOrFail($validated['MaPhienHop']);
        if (! $meeting->isEnded()) {
            $msg = 'Chỉ được phép tạo và ban hành Nghị quyết cho phiên họp đã kết thúc và đã chốt thời gian kết thúc.';
            return back()->withInput()->with('error', $msg)->withErrors(['MaPhienHop' => $msg]);
        }

        // [Chốt chặn 2] Hồ sơ trình & Biểu quyết căn cứ đính kèm phải thuộc đúng Phiên họp này, không đổ lẫn phiên khác
        if ($linkErr = $this->validateEvidenceBelongsToMeeting(
            (int) $meeting->MaPhienHop,
            $validated['dossier_ids'] ?? [],
            $validated['voting_ids'] ?? []
        )) {
            return $linkErr;
        }

        // [Chốt chặn 3] Chống trùng tên / Trích yếu Nghị quyết (không phân biệt hoa thường & khoảng trắng)
        $trimmedTrichYeu = trim($validated['TrichYeu']);
        if (DuplicateNameChecker::exists(NghiQuyet::query(), 'TrichYeu', $trimmedTrichYeu)) {
            return DuplicateNameChecker::failWeb(
                'TrichYeu',
                "Tên / Trích yếu nghị quyết \"{$trimmedTrichYeu}\" đã tồn tại trong hệ thống. Vui lòng nhập nội dung khác."
            );
        }

        // Mở Transaction lưu đồng bộ Nghị quyết + bảng trung gian liên kết + tệp PDF đính kèm
        $resolution = DB::transaction(function () use ($validated, $trimmedTrichYeu, $request) {
            // Giải phóng số hiệu nếu từng bị giữ bởi Nghị quyết cũ đã xóa mềm
            $this->releaseArchivedResolutionNumber($validated['SoNghiQuyet']);

            $record = NghiQuyet::create([
                'SoNghiQuyet' => $validated['SoNghiQuyet'],
                'TrichYeu' => $trimmedTrichYeu,
                'NoiDung' => $validated['NoiDung'],
                'NgayBanHanh' => $validated['NgayBanHanh'],
                'TrangThai' => 'Dự thảo',
                'MaPhienHop' => $validated['MaPhienHop'],
            ]);

            // Ghi vào 2 bảng trung gian: nghi_quyet_ho_so và nghi_quyet_bieu_quyet
            $this->syncResolutionLinks(
                $record,
                $validated['dossier_ids'] ?? [],
                $validated['voting_ids'] ?? []
            );

            // Lưu các tệp PDF văn bản Nghị quyết vào `tai_lieu` & bảng `tai_lieu_nghi_quyet`
            $this->storeAndAttachDocuments($record, $request);

            return $record;
        });

        return redirect()->route('resolutions.show', $resolution->MaNghiQuyet)
            ->with('success', 'Soạn thảo dự thảo Nghị quyết thành công (Số hiệu: ' . $resolution->SoNghiQuyet . ')!');
    }

    /**
     * Xem chi tiết toàn văn Nghị quyết & Danh sách nhiệm vụ phân rã
     */
    public function show(int|string $id): View
    {
        $resolution = NghiQuyet::with([
            'phienHop',
            'hoSoTrinh.donVi',
            'noiDungBieuQuyet.chuongTrinhHop.phienHop',
            'taiLieu' => fn ($q) => $q->orderBy('tai_lieu.MaTaiLieu', 'asc'),
            'nhiemVu.phanCongNhiemVu.donVi',
            'nhiemVu.phanCongNhiemVu.baoCao',
        ])->findOrFail($id);

        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        // Tổng hợp tình hình thực hiện nghị quyết dựa trên các nhiệm vụ phân rã (dùng helper thống nhất)
        $executionSummary = $resolution->executionSummary();
        $totalTasks = $executionSummary['total_tasks'];
        $completedTasks = $executionSummary['completed_tasks'];
        $overallProgress = $executionSummary['overall_progress'];

        $linkable = $this->loadLinkableEntities();
        $meetings = $linkable['meetings'];
        $dossiers = $linkable['dossiers'];
        $votings = $linkable['votings'];
        $departments = DonVi::whereIn('TrangThai', ['ACTIVE', 'Hoạt động'])
            ->orderBy('TenDonVi')
            ->get();

        return view('pages.nghiquyet.chitiet', compact(
            'resolution',
            'role',
            'totalTasks',
            'completedTasks',
            'overallProgress',
            'executionSummary',
            'meetings',
            'dossiers',
            'votings',
            'departments'
        ));
    }

    /**
     * Biểu mẫu chỉnh sửa Nghị quyết (chỉ khi chưa công bố hoặc là Chủ tịch/Admin)
     */
    public function edit(int|string $id): View|RedirectResponse
    {
        return redirect()->route('resolutions.show', ['id' => $id, 'edit' => 1]);
    }

    /**
     * Cập nhật Nghị quyết (hỗ trợ đồng bộ liên kết hồ sơ/biểu quyết & đính kèm văn bản)
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('resolutions.show', $id)->with('error', 'Từ chối quyền chỉnh sửa.');
        }

        $resolution = NghiQuyet::findOrFail($id);

        $validated = $request->validate([
            'SoNghiQuyet' => [
                'required',
                'string',
                'max:191',
                Rule::unique('nghi_quyet', 'SoNghiQuyet')
                    ->ignore($resolution->MaNghiQuyet, 'MaNghiQuyet')
                    ->where(fn ($q) => $q->whereNull('deleted_at')->where('TrangThai', '!=', 'Đã ẩn')),
            ],
            'TrichYeu' => ['required', 'string', 'min:5', 'max:255'],
            'NoiDung' => ['required', 'string'],
            'MaPhienHop' => ['required', 'integer', 'exists:phien_hop,MaPhienHop'],
            'NgayBanHanh' => ['required', 'date'],
            'TrangThai' => ['required', 'string'],
            'dossier_ids' => ['nullable', 'array'],
            'dossier_ids.*' => ['integer', 'exists:ho_so_trinh,MaHoSo'],
            'voting_ids' => ['nullable', 'array'],
            'voting_ids.*' => ['integer', 'exists:noi_dung_bieu_quyet,MaNoiDung'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf'],
        ], [
            'file.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf).',
            'files.*.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf), không nhận file Word.',
        ]);

        $meeting = PhienHop::findOrFail($validated['MaPhienHop']);
        if (! $meeting->isEnded()) {
            $msg = 'Chỉ được phép liên kết Nghị quyết với phiên họp đã kết thúc.';
            return back()->withInput()->with('error', $msg)->withErrors(['MaPhienHop' => $msg]);
        }

        if ($request->boolean('sync_links')) {
            if ($linkErr = $this->validateEvidenceBelongsToMeeting(
                (int) $meeting->MaPhienHop,
                $validated['dossier_ids'] ?? [],
                $validated['voting_ids'] ?? []
            )) {
                return $linkErr;
            }
        }

        DB::transaction(function () use ($resolution, $validated, $request) {
            $this->releaseArchivedResolutionNumber($validated['SoNghiQuyet'], (int) $resolution->MaNghiQuyet);

            $resolution->update([
                'SoNghiQuyet' => $validated['SoNghiQuyet'],
                'TrichYeu' => $validated['TrichYeu'],
                'NoiDung' => $validated['NoiDung'],
                'MaPhienHop' => $validated['MaPhienHop'],
                'NgayBanHanh' => $validated['NgayBanHanh'],
                'TrangThai' => $validated['TrangThai'],
            ]);

            if ($request->boolean('sync_links')) {
                $this->syncResolutionLinks(
                    $resolution,
                    $validated['dossier_ids'] ?? [],
                    $validated['voting_ids'] ?? []
                );
            }

            $this->storeAndAttachDocuments($resolution, $request);
        });

        return redirect()->route('resolutions.show', $resolution->MaNghiQuyet)
            ->with('success', 'Cập nhật nội dung Nghị quyết thành công!');
    }

    /**
     * Đính kèm thêm văn bản / bản scan có chữ ký & đóng dấu vào Nghị quyết (hỗ trợ mọi trạng thái)
     */
    public function attachDocument(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền đính kèm văn bản vào Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);

        $request->validate([
            'file' => ['required_without:files', 'nullable', 'file', 'max:20480', 'mimes:pdf'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf'],
            'LoaiTaiLieu' => ['nullable', 'string', 'max:100'],
        ], [
            'file.required_without' => 'Vui lòng chọn ít nhất một tệp PDF (.pdf) để đính kèm.',
            'file.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf), không nhận file Word.',
            'files.*.mimes' => 'Văn bản Nghị quyết đính kèm chỉ hỗ trợ định dạng PDF (.pdf), không nhận file Word.',
        ]);

        $resolutionDocQuery = TaiLieu::whereHas('nghiQuyet', fn ($q) => $q->where('nghi_quyet.MaNghiQuyet', $resolution->MaNghiQuyet));
        $incomingFiles = array_merge(
            $request->hasFile('file') ? [$request->file('file')] : [],
            $request->hasFile('files') ? (array) $request->file('files') : []
        );
        foreach ($incomingFiles as $incoming) {
            if ($incoming instanceof UploadedFile) {
                $docName = trim($incoming->getClientOriginalName());
                if (DuplicateNameChecker::exists($resolutionDocQuery, 'TenTaiLieu', $docName)) {
                    $msg = "Tài liệu có tên \"{$docName}\" đã tồn tại trong Nghị quyết {$resolution->SoNghiQuyet}.";
                    return back()->with('error', $msg)->withErrors(['files' => $msg]);
                }
            }
        }

        $docType = trim((string) $request->input('LoaiTaiLieu')) ?: 'Văn bản Nghị quyết chính thức';
        $attachedCount = DB::transaction(fn () => $this->storeAndAttachDocuments($resolution, $request, $docType));

        if ($attachedCount === 0) {
            return back()->with('error', 'Không có tệp hợp lệ nào được tải lên.');
        }

        return back()->with('success', "Đã đính kèm thành công {$attachedCount} văn bản vào Nghị quyết {$resolution->SoNghiQuyet}!");
    }

    /**
     * Gỡ văn bản đính kèm khỏi Nghị quyết
     */
    public function detachDocument(int|string $id, int|string $docId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền gỡ văn bản đính kèm khỏi Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);

        DB::transaction(function () use ($resolution, $docId) {
            $resolution->taiLieu()->detach($docId);

            $stillReferenced = DB::table('tai_lieu_nghi_quyet')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_phien_hop')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_ho_so')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_bao_cao')->where('MaTaiLieu', $docId)->exists();

            if (! $stillReferenced) {
                TaiLieu::where('MaTaiLieu', $docId)->delete();
            }
        });

        return back()->with('success', 'Đã gỡ văn bản đính kèm khỏi Nghị quyết.');
    }

    /**
     * Cập nhật liên kết Nghị quyết với Hồ sơ trình và Nội dung biểu quyết
     */
    public function updateLinks(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền cập nhật liên kết căn cứ Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);

        $validated = $request->validate([
            'dossier_ids' => ['nullable', 'array'],
            'dossier_ids.*' => ['integer', 'exists:ho_so_trinh,MaHoSo'],
            'voting_ids' => ['nullable', 'array'],
            'voting_ids.*' => ['integer', 'exists:noi_dung_bieu_quyet,MaNoiDung'],
        ]);

        if ($linkErr = $this->validateEvidenceBelongsToMeeting(
            (int) $resolution->MaPhienHop,
            $validated['dossier_ids'] ?? [],
            $validated['voting_ids'] ?? []
        )) {
            return $linkErr;
        }

        DB::transaction(function () use ($resolution, $validated) {
            $this->syncResolutionLinks(
                $resolution,
                $validated['dossier_ids'] ?? [],
                $validated['voting_ids'] ?? []
            );
        });

        return back()->with('success', 'Đã cập nhật liên kết Hồ sơ trình & Biểu quyết cho Nghị quyết!');
    }

    /**
     * Gỡ liên kết đơn lẻ giữa Nghị quyết với một Hồ sơ trình hoặc Nội dung biểu quyết
     */
    public function detachLink(int|string $id, string $type, int|string $targetId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền gỡ liên kết Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);

        if ($type === 'dossier') {
            $resolution->hoSoTrinh()->detach((int) $targetId);
            return back()->with('success', "Đã gỡ liên kết giữa Nghị quyết {$resolution->SoNghiQuyet} và Hồ sơ trình.");
        }

        if ($type === 'voting') {
            $resolution->noiDungBieuQuyet()->detach((int) $targetId);
            return back()->with('success', "Đã gỡ liên kết giữa Nghị quyết {$resolution->SoNghiQuyet} và Nội dung biểu quyết.");
        }

        abort(404);
    }

    /**
     * Nạp danh sách Phiên họp, Hồ sơ trình và Nội dung biểu quyết dùng để liên kết
     *
     * @return array{meetings: \Illuminate\Support\Collection, dossiers: \Illuminate\Support\Collection, votings: \Illuminate\Support\Collection}
     */
    private function loadLinkableEntities(): array
    {
        return [
            'meetings' => PhienHop::ended()->orderBy('ThoiGianBatDau', 'desc')->get(),
            'dossiers' => HoSoTrinh::with(['donVi', 'chuongTrinhHop'])->orderBy('MaHoSo', 'desc')->get(),
            'votings' => NoiDungBieuQuyet::with(['chuongTrinhHop.hoSoTrinh', 'chuongTrinhHop.phienHop'])->orderBy('MaNoiDung', 'desc')->get(),
        ];
    }

    /**
     * Đảm bảo hồ sơ trình & biểu quyết liên kết thuộc đúng Phiên họp của Nghị quyết.
     */
    private function validateEvidenceBelongsToMeeting(int $meetingId, array $dossierIds, array $votingIds): ?RedirectResponse
    {
        $cleanDossiers = array_values(array_unique(array_filter(array_map('intval', $dossierIds))));
        if (! empty($cleanDossiers)) {
            $validDossierIds = DB::table('chuong_trinh_hop')
                ->where('MaPhienHop', $meetingId)
                ->whereNull('deleted_at')
                ->whereNotNull('MaHoSo')
                ->pluck('MaHoSo')
                ->map(fn ($v) => (int) $v)
                ->all();

            foreach ($cleanDossiers as $dId) {
                if (! in_array($dId, $validDossierIds, true)) {
                    $msg = "Hồ sơ trình #{$dId} không thuộc chương trình họp của Phiên họp #{$meetingId}.";
                    return back()->withInput()->with('error', $msg)->withErrors(['dossier_ids' => $msg]);
                }
            }
        }

        $cleanVotings = array_values(array_unique(array_filter(array_map('intval', $votingIds))));
        if (! empty($cleanVotings)) {
            $validVotingIds = NoiDungBieuQuyet::whereHas('chuongTrinhHop', fn ($q) => $q->where('MaPhienHop', $meetingId))
                ->pluck('MaNoiDung')
                ->map(fn ($v) => (int) $v)
                ->all();

            foreach ($cleanVotings as $vId) {
                if (! in_array($vId, $validVotingIds, true)) {
                    $msg = "Nội dung biểu quyết #BQ-{$vId} không thuộc Phiên họp #{$meetingId}.";
                    return back()->withInput()->with('error', $msg)->withErrors(['voting_ids' => $msg]);
                }
            }
        }

        return null;
    }

    /**
     * Giải phóng số hiệu nghị quyết nếu đang bị giữ bởi bản ghi đã ẩn / xóa mềm.
     * Công dụng: Do cột `SoNghiQuyet` trong MySQL có ràng buộc UNIQUE, khi Nghị quyết cũ đã bị ẩn (Soft Delete),
     * hàm nối thêm hậu tố ` (Đã ẩn #ID)` vào bản ghi cũ để tái sử dụng lại đúng số hiệu đó cho Nghị quyết mới.
     */
    private function releaseArchivedResolutionNumber(string $soNghiQuyet, ?int $excludeId = null): void
    {
        $archivedQuery = NghiQuyet::withoutGlobalScopes()
            ->withTrashed()
            ->where('SoNghiQuyet', $soNghiQuyet)
            ->where(function ($q) {
                $q->whereNotNull('deleted_at')->orWhere('TrangThai', 'Đã ẩn');
            });

        if ($excludeId !== null) {
            $archivedQuery->where('MaNghiQuyet', '!=', $excludeId);
        }

        foreach ($archivedQuery->get() as $archived) {
            $suffix = ' (Đã ẩn #' . $archived->MaNghiQuyet . ')';
            $newCode = mb_substr($soNghiQuyet, 0, 191 - mb_strlen($suffix), 'UTF-8') . $suffix;
            DB::table('nghi_quyet')
                ->where('MaNghiQuyet', $archived->MaNghiQuyet)
                ->update(['SoNghiQuyet' => $newCode]);
        }
    }

    /**
     * Đồng bộ liên kết N-N giữa Nghị quyết với Hồ sơ trình và Nội dung biểu quyết
     *
     * @param  array<int, int|string>  $dossierIds
     * @param  array<int, int|string>  $votingIds
     */
    private function syncResolutionLinks(NghiQuyet $resolution, array $dossierIds, array $votingIds): void
    {
        $resolution->hoSoTrinh()->sync(array_values(array_unique(array_map('intval', $dossierIds))));
        $resolution->noiDungBieuQuyet()->sync(array_values(array_unique(array_map('intval', $votingIds))));
    }

    /**
     * Lưu và đính kèm một hoặc nhiều tệp văn bản vào Nghị quyết
     */
    private function storeAndAttachDocuments(NghiQuyet $resolution, Request $request, string $docType = 'Văn bản Nghị quyết chính thức'): int
    {
        $uploadedFiles = [];
        foreach (['file', 'file_dinh_kem'] as $singleKey) {
            if ($request->hasFile($singleKey) && $request->file($singleKey) instanceof UploadedFile) {
                $uploadedFiles[] = $request->file($singleKey);
            }
        }
        if ($request->hasFile('files')) {
            foreach ((array) $request->file('files') as $item) {
                if ($item instanceof UploadedFile) {
                    $uploadedFiles[] = $item;
                }
            }
        }

        $count = 0;
        foreach ($uploadedFiles as $idx => $file) {
            $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $fileName = 'NQ_' . $resolution->MaNghiQuyet . '_' . time() . '_' . ($idx + 1) . '_' . $safeName;
            $path = $file->storeAs('documents/resolutions', $fileName, 'public');

            $taiLieu = TaiLieu::create([
                'TenTaiLieu' => $file->getClientOriginalName(),
                'LoaiTaiLieu' => $docType,
                'DuongDan' => '/storage/' . $path,
                'DinhDang' => $file->getClientOriginalExtension(),
                'DungLuong' => $file->getSize(),
                'NgayTaiLen' => now(),
                'MaNguoiDung' => Auth::id() ?? 1,
            ]);

            DB::table('tai_lieu_nghi_quyet')->insertOrIgnore([
                'MaTaiLieu' => $taiLieu->MaTaiLieu,
                'MaNghiQuyet' => $resolution->MaNghiQuyet,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Ký ban hành Nghị quyết (Đặc quyền của CHỦ TỊCH HỘI ĐỒNG TRƯỜNG)
     */
    public function sign(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if ($role !== 'CHAIR' && $role !== 'ADMIN') {
            return back()->with('error', 'Chỉ Chủ tịch Hội đồng trường mới có thẩm quyền ký ban hành Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);
        $resolution->update([
            'TrangThai' => 'Đã ký ban hành',
            'NgayBanHanh' => now()->toDateString(),
        ]);

        return back()->with('success', 'Chủ tịch Hội đồng trường đã ký ban hành Nghị quyết thành công!');
    }

    /**
     * Công bố hiệu lực thi hành Nghị quyết toàn trường (Thư ký / Chủ tịch)
     */
    public function publish(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền công bố Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);
        $resolution->update([
            'TrangThai' => 'Đã công bố hiệu lực',
        ]);

        return back()->with('success', 'Nghị quyết đã được công bố hiệu lực thi hành tới các đơn vị trực thuộc STU!');
    }

    /**
     * Ẩn Nghị quyết (Soft Delete - Không xóa cứng khỏi CSDL)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Bạn không có thẩm quyền ẩn Nghị quyết.');
        }

        $resolution = NghiQuyet::findOrFail($id);
        $soNghiQuyet = $resolution->SoNghiQuyet;
        $resolution->update(['TrangThai' => 'Đã ẩn']);
        $resolution->delete();

        return redirect()->route('resolutions.index')
            ->with('success', "Đã ẩn Nghị quyết {$soNghiQuyet} khỏi giao diện (Soft Delete).");
    }
}
