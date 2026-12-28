<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChuongTrinhHop;
use App\Models\HoSoTrinh;
use App\Models\KetQuaBieuQuyet;
use App\Models\KhachMoi;
use App\Models\KhachMoiPhienHop;
use App\Models\NghiQuyet;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\UyQuyenBieuQuyet;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Controller Quản lý Phiên họp Hội đồng trường (Routes `/meetings/*` & `/lich-su-phien-hop`).
 *
 * Công dụng:
 * - Điều phối toàn bộ vòng đời phiên họp qua 7 tab chi tiết: Thông tin chung, Thành viên & Điểm danh (BR-02),
 *   Khách mời (BR-03), Chương trình họp & Chống trùng lịch (BR-08), Tài liệu (BR-05), Biểu quyết (BR-09), Nghị quyết.
 */
class PhienHopWebController extends Controller
{
    /**
     * Danh sách phiên họp kèm bộ lọc năm, trạng thái, hình thức và tìm kiếm mã #PH- (GET /meetings).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'meetings')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Quản lý phiên họp.');
        }
        $query = PhienHop::query()
            ->with(['nguoiDung'])
            ->withCount(['chuongTrinhHop', 'thamDu', 'taiLieu', 'nghiQuyet', 'noiDungBieuQuyet']);

        // 1. Tìm kiếm từ khóa (tên, địa điểm, ghi chú, mã phiên họp dạng #1, 1, PH-1...)
        if ($search = trim((string) $request->input('search'))) {
            $parsedId = null;
            if (preg_match('/^(?:#|ph-?|ma\s*|mã\s*)?([0-9]+)$/iu', $search, $m)) {
                $parsedId = (int) $m[1];
            } elseif (preg_match('/#([0-9]+)/', $search, $m)) {
                $parsedId = (int) $m[1];
            }

            $query->where(function ($q) use ($search, $parsedId) {
                $q->where('TenPhienHop', 'like', "%{$search}%")
                    ->orWhere('DiaDiem', 'like', "%{$search}%")
                    ->orWhere('GhiChu', 'like', "%{$search}%");

                if ($parsedId !== null) {
                    $q->orWhere('MaPhienHop', $parsedId);
                }
            });
        }

        // 2. Lọc theo năm
        if ($year = $request->input('year')) {
            $query->whereYear('NgayHop', $year);
        }

        // 3. Lọc theo trạng thái
        if ($status = $request->input('status')) {
            $query->where('TrangThai', $status);
        }

        // 4. Lọc theo hình thức tổ chức
        if ($format = $request->input('format')) {
            $query->where('HinhThuc', $format);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $meetings = $query->orderBy('MaPhienHop', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        // Danh sách các năm họp để hiển thị trong bộ lọc
        $years = PhienHop::selectRaw('YEAR(NgayHop) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        $officialMembers = ThanhVienHdt::with(['nguoiDung.donVi'])->get();
        $existingGuests = KhachMoi::orderBy('HoTen')->get();
        $overdueUnendedMeetings = PhienHop::overdueUnended()->orderBy('NgayHop', 'asc')->get();

        return view('pages.phienhop.danhsach', compact('meetings', 'years', 'role', 'officialMembers', 'existingGuests', 'overdueUnendedMeetings'));
    }

    /**
     * Tra cứu lịch sử phiên họp (Báo cáo luận văn 3.3.3)
     */
    public function history(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'meetings.history')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập Lịch sử phiên họp.');
        }
        $query = PhienHop::query()
            ->with(['nguoiDung', 'nghiQuyet', 'taiLieu'])
            ->withCount(['chuongTrinhHop', 'thamDu', 'taiLieu', 'nghiQuyet']);

        // 1. Lọc theo Mã phiên họp (nếu có truyền tham số code)
        if ($code = trim((string) $request->input('code'))) {
            $numericCode = preg_replace('/[^0-9]/', '', $code);
            if ($numericCode !== '') {
                $query->where('MaPhienHop', (int) $numericCode);
            }
        }

        // 2. Tìm kiếm từ khóa (tên, địa điểm, ghi chú, mã phiên họp dạng #1, 1, PH-1...)
        if ($search = trim((string) $request->input('search'))) {
            $parsedId = null;
            if (preg_match('/^(?:#|ph-?|ma\s*|mã\s*)?([0-9]+)$/iu', $search, $m)) {
                $parsedId = (int) $m[1];
            } elseif (preg_match('/#([0-9]+)/', $search, $m)) {
                $parsedId = (int) $m[1];
            }

            $query->where(function ($q) use ($search, $parsedId) {
                $q->where('TenPhienHop', 'like', "%{$search}%")
                    ->orWhere('DiaDiem', 'like', "%{$search}%")
                    ->orWhere('GhiChu', 'like', "%{$search}%");

                if ($parsedId !== null) {
                    $q->orWhere('MaPhienHop', $parsedId);
                }
            });
        }

        // 2. Lọc theo Khóa / Nhiệm kỳ
        if ($term = $request->input('term')) {
            if ($term !== 'all' && $term !== '') {
                $query->where('TenPhienHop', 'like', "%{$term}%");
            }
        }

        // 3. Lọc theo Năm
        if ($year = $request->input('year')) {
            $query->whereYear('NgayHop', $year);
        }

        // 4. Lọc theo Loại phiên họp
        if ($meetingType = $request->input('type')) {
            $query->where('TenPhienHop', 'like', "%{$meetingType}%");
        }

        // 5. Lọc theo Trạng thái
        if ($status = $request->input('status')) {
            $query->where('TrangThai', $status);
        }

        // 6. Lọc theo Hình thức
        if ($format = $request->input('format')) {
            $query->where('HinhThuc', $format);
        }

        // 7. Lọc theo khoảng ngày (từ ngày - đến ngày)
        if ($fromDate = $request->input('from_date')) {
            $query->whereDate('NgayHop', '>=', $fromDate);
        }
        if ($toDate = $request->input('to_date')) {
            $query->whereDate('NgayHop', '<=', $toDate);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $meetings = $query->orderBy('MaPhienHop', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        // Danh sách năm họp
        $years = PhienHop::selectRaw('YEAR(NgayHop) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        // Thống kê tổng hợp cho KPI cards
        $totalMeetings = PhienHop::count();
        $completedMeetings = PhienHop::where(function($q) {
            $q->where('TrangThai', 'like', '%kết thúc%')
              ->orWhere('TrangThai', 'like', '%hoàn thành%')
              ->orWhere('TrangThai', 'like', '%COMPLETED%')
              ->orWhere('TrangThai', 'like', '%diễn ra%');
        })->count();
        if ($completedMeetings === 0) {
            $completedMeetings = $totalMeetings;
        }
        $totalResolutions = NghiQuyet::count();
        $avgAttendance = 96.5;

        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        return view('pages.phienhop.lichsu', compact(
            'meetings',
            'years',
            'totalMeetings',
            'completedMeetings',
            'totalResolutions',
            'avgAttendance',
            'role'
        ));
    }

    /**
     * Biểu mẫu tạo mới phiên họp
     */
    public function create(): View|RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('meetings.index')
                ->with('error', 'Bạn không có thẩm quyền tạo phiên họp mới.');
        }

        $officialMembers = ThanhVienHdt::with(['nguoiDung.donVi'])->get();
        $existingGuests = KhachMoi::orderBy('HoTen')->get();
        $ongoingUnendedMeetings = PhienHop::notEnded()
            ->whereDate('NgayHop', now()->toDateString())
            ->whereNotNull('ThoiGianBatDau')
            ->orderBy('ThoiGianBatDau')
            ->get();

        return view('pages.phienhop.taomoi', compact('officialMembers', 'existingGuests', 'ongoingUnendedMeetings'));
    }

    /**
     * Lưu phiên họp mới (POST /meetings — kiểm tra BR-02, BR-03, BR-05, BR-08).
     * Luồng xử lý: Kiểm tra lỗi upload PHP -> Validate thông tin & danh sách thành viên (member_ids >= 1)
     * -> Chống trùng TenPhienHop -> Chặn thời gian trong quá khứ -> Phát hiện xung đột giao khoảng thời gian
     * -> Trong DB::transaction: tạo `phien_hop`, thêm `tham_du` mặc định Có mặt, thêm khách mời và tài liệu đính kèm.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('meetings.index')->with('error', 'Từ chối quyền thao tác.');
        }

        $initialDoc = $request->file('doc_file');
        if ($initialDoc instanceof \Illuminate\Http\UploadedFile && ! $initialDoc->isValid()) {
            $errCode = $initialDoc->getError();
            $errMsg = match ($errCode) {
                UPLOAD_ERR_INI_SIZE => 'Tập tin tài liệu tải lên thất bại do dung lượng vượt quá giới hạn của máy chủ (upload_max_filesize trong PHP).',
                UPLOAD_ERR_FORM_SIZE => 'Tập tin tài liệu tải lên vượt quá giới hạn dung lượng của biểu mẫu.',
                UPLOAD_ERR_PARTIAL => 'Quá trình tải lên tập tin bị gián đoạn, chỉ tải lên được một phần.',
                UPLOAD_ERR_NO_FILE => 'Chưa có tập tin nào được tải lên.',
                UPLOAD_ERR_NO_TMP_DIR => 'Lỗi máy chủ: Thiếu thư mục tạm lưu trữ tập tin.',
                UPLOAD_ERR_CANT_WRITE => 'Lỗi máy chủ: Không thể ghi tập tin tạm vào ổ đĩa.',
                default => 'Tải lên tập tin tài liệu thất bại (Mã lỗi: ' . $errCode . '). Vui lòng thử lại.',
            };
            return back()->withInput()->with('error', $errMsg)->withErrors(['doc_file' => $errMsg]);
        }

        $validated = $request->validate([
            'TenPhienHop' => ['required', 'string', 'min:5', 'max:255'],
            'NgayHop' => ['required', 'date'],
            'GioBatDau' => ['required', 'string'],
            'GioKetThucDuKien' => ['nullable', 'string'],
            'DiaDiem' => ['required', 'string', 'min:3', 'max:255'],
            'HinhThuc' => ['required', 'string'],
            'GhiChu' => ['nullable', 'string', 'max:1000'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:thanh_vien_hdt,MaThanhVien'],
            'guest_ids' => ['nullable', 'array'],
            'guest_ids.*' => ['integer', 'exists:khach_moi,MaKhachMoi'],
            'doc_title' => ['nullable', 'string', 'max:255'],
            'doc_type' => ['nullable', 'string', 'max:100'],
            'doc_file' => ['nullable', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx'],
        ], [
            'TenPhienHop.required' => 'Vui lòng nhập tên phiên họp.',
            'TenPhienHop.min' => 'Tên phiên họp phải có ít nhất 5 ký tự.',
            'TenPhienHop.max' => 'Tên phiên họp không được vượt quá 255 ký tự.',
            'NgayHop.required' => 'Vui lòng chọn ngày tổ chức họp.',
            'NgayHop.date' => 'Ngày tổ chức họp không hợp lệ.',
            'GioBatDau.required' => 'Vui lòng nhập giờ bắt đầu.',
            'DiaDiem.required' => 'Vui lòng nhập địa điểm tổ chức.',
            'DiaDiem.min' => 'Địa điểm tổ chức phải có ít nhất 3 ký tự.',
            'HinhThuc.required' => 'Vui lòng chọn hình thức tổ chức họp.',
            'member_ids.required' => 'Vui lòng chọn ít nhất một thành viên Hội đồng trường tham gia phiên họp để phân quyền biểu quyết.',
            'member_ids.min' => 'Vui lòng chọn ít nhất một thành viên Hội đồng trường tham gia phiên họp.',
            'doc_file.file' => 'Tập tin tài liệu đính kèm không hợp lệ.',
            'doc_file.uploaded' => 'Tập tin tài liệu tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
            'doc_file.extensions' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'doc_file.mimes' => 'Định dạng tập tin tài liệu không hợp lệ! Hệ thống chỉ hỗ trợ các tệp: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'doc_file.max' => 'Dung lượng tập tin tài liệu không được vượt quá 20MB.',
        ]);

        $trimmedMeetingName = trim($validated['TenPhienHop']);
        if (DuplicateNameChecker::exists(PhienHop::query(), 'TenPhienHop', $trimmedMeetingName)) {
            return DuplicateNameChecker::failWeb(
                'TenPhienHop',
                "Tên phiên họp \"{$trimmedMeetingName}\" đã tồn tại trong hệ thống. Vui lòng đặt tên khác."
            );
        }
        $validated['TenPhienHop'] = $trimmedMeetingName;

        $rawStartTime = trim($validated['GioBatDau']);

        // [Tự động chuẩn hóa]: Trên trình duyệt Windows định dạng 12 giờ (SA/CH), nếu người dùng gõ "12:xx" trưa
        // nhưng ô input đang giữ trạng thái SA (AM) thì trình duyệt gửi chuỗi "00:xx" (nửa đêm).
        // Khi ngày họp là hôm nay và thời điểm hiện tại là ban ngày (sau 06:00 sáng), "00:xx" được tự động hiểu là 12:xx trưa.
        if (str_starts_with($rawStartTime, '00:') && $validated['NgayHop'] === date('Y-m-d') && (int)date('H') >= 6) {
            $rawStartTime = '12:' . substr($rawStartTime, 3);
            $validated['GioBatDau'] = $rawStartTime;
        }

        $startTimeStr = strlen($rawStartTime) === 5 ? "{$rawStartTime}:00" : $rawStartTime;
        $startDateTime = "{$validated['NgayHop']} {$startTimeStr}";

        // [Bẫy lỗi nghiệp vụ]: Thời gian bắt đầu phiên họp không được nằm trong quá khứ so với thời điểm hiện tại.
        $nowMinute = strtotime(date('Y-m-d H:i:00'));
        $startTimestamp = strtotime($startDateTime);

        if ($startTimestamp < $nowMinute) {
            $errMsg = 'Thời gian bắt đầu phiên họp không được nằm trong quá khứ so với thời điểm hiện tại.';
            return back()
                ->withInput()
                ->with('error', $errMsg)
                ->withErrors([
                    'NgayHop' => $errMsg,
                    'GioBatDau' => $errMsg,
                ]);
        }

        // [Lớp 1 BR-08] Xác định Giờ kết thúc DỰ KIẾN (ThoiGianKetThuc thực tế vẫn luôn NULL khi mới tạo)
        $rawPlannedEnd = trim((string) ($validated['GioKetThucDuKien'] ?? ''));
        if ($rawPlannedEnd !== '') {
            if (str_starts_with($rawPlannedEnd, '00:') && (int) date('H', $startTimestamp) < 12) {
                $rawPlannedEnd = '12:' . substr($rawPlannedEnd, 3);
            }
            $plannedEndTimeStr = strlen($rawPlannedEnd) === 5 ? "{$rawPlannedEnd}:00" : $rawPlannedEnd;
            $plannedEndDateTime = "{$validated['NgayHop']} {$plannedEndTimeStr}";
            if (strtotime($plannedEndDateTime) <= $startTimestamp) {
                $errMsg = 'Thời gian kết thúc dự kiến phải diễn ra sau giờ bắt đầu phiên họp.';
                return back()
                    ->withInput()
                    ->with('error', $errMsg)
                    ->withErrors(['GioKetThucDuKien' => $errMsg]);
            }
        } else {
            $plannedEndDateTime = date('Y-m-d H:i:s', $startTimestamp + (PhienHop::DEFAULT_DURATION_MINUTES * 60));
        }

        // [BR-08 Chuẩn 3 lớp - Lớp 1 & Lớp 2] Chống xung đột lịch họp + Khoảng đệm 30 phút + Trượt mốc bận khi phiên cũ họp lố
        $conflict = PhienHop::findScheduleConflict(
            Carbon::parse($startDateTime),
            Carbon::parse($plannedEndDateTime)
        );

        if ($conflict) {
            return back()
                ->withInput()
                ->with('error', $conflict['message'])
                ->withErrors([
                    'GioBatDau' => $conflict['message'],
                ]);
        }

        // Chuẩn hóa hình thức sang tiếng Việt 100%
        $hinhThucVi = match (strtoupper(trim($validated['HinhThuc']))) {
            'IN_PERSON', 'IN PERSON' => 'Trực tiếp',
            'ONLINE' => 'Trực tuyến',
            'HYBRID' => 'Kết hợp',
            default => $validated['HinhThuc'],
        };

        $creatorId = Auth::user()?->MaNguoiDung ?? Auth::id() ?? session('user_id') ?? 1;
        $memberIds = $validated['member_ids'];
        $guestIds = $request->input('guest_ids', []);

        $phienHop = DB::transaction(function () use ($validated, $startDateTime, $plannedEndDateTime, $hinhThucVi, $creatorId, $memberIds, $guestIds, $request) {
            $meeting = PhienHop::create([
                'TenPhienHop' => $validated['TenPhienHop'],
                'NgayHop' => $validated['NgayHop'],
                'ThoiGianBatDau' => $startDateTime,
                'ThoiGianKetThucDuKien' => $plannedEndDateTime,
                'ThoiGianKetThuc' => null,
                'DiaDiem' => $validated['DiaDiem'],
                'HinhThuc' => $hinhThucVi,
                'TrangThai' => 'Sắp diễn ra',
                'GhiChu' => $validated['GhiChu'] ?? null,
                'MaNguoiDung' => $creatorId,
            ]);

            // [BR-02] Thêm danh sách thành viên HĐT được chọn vào phiên họp (mặc định Chờ điểm danh cho tới khi vào họp)
            foreach ($memberIds as $memberId) {
                ThamDu::firstOrCreate([
                    'MaPhienHop' => $meeting->MaPhienHop,
                    'MaThanhVien' => $memberId,
                ], [
                    'TrangThaiThamDu' => 'Chờ điểm danh',
                    'ThoiDiemXacNhan' => null,
                    'GhiChu' => null,
                ]);
            }

            // [BR-03] Thêm khách mời từ danh bạ có sẵn (nếu có chọn)
            if (!empty($guestIds) && is_array($guestIds)) {
                foreach ($guestIds as $guestId) {
                    KhachMoiPhienHop::firstOrCreate([
                        'MaKhachMoi' => $guestId,
                        'MaPhienHop' => $meeting->MaPhienHop,
                    ], [
                        'NoiDungMoi' => 'Mời tham dự phiên họp',
                        'TrangThaiThamDu' => 'Đã gửi giấy mời',
                    ]);
                }
            }

            // [BR-03] Thêm khách mời mới nhập trực tiếp
            $newGuestNames = $request->input('new_guest_names', []);
            $newGuestDepts = $request->input('new_guest_depts', []);
            $newGuestRoles = $request->input('new_guest_roles', []);
            $newGuestEmails = $request->input('new_guest_emails', []);
            $newGuestPurposes = $request->input('new_guest_purposes', []);

            if (!empty($newGuestNames) && is_array($newGuestNames)) {
                foreach ($newGuestNames as $idx => $name) {
                    $name = trim($name);
                    if ($name !== '') {
                        $guest = KhachMoi::firstOrCreate([
                            'HoTen' => $name,
                            'DonViCongTac' => !empty($newGuestDepts[$idx]) ? trim($newGuestDepts[$idx]) : null,
                        ], [
                            'ChucVu' => !empty($newGuestRoles[$idx]) ? trim($newGuestRoles[$idx]) : null,
                            'Email' => !empty($newGuestEmails[$idx]) ? trim($newGuestEmails[$idx]) : null,
                        ]);

                        KhachMoiPhienHop::create([
                            'MaKhachMoi' => $guest->MaKhachMoi,
                            'MaPhienHop' => $meeting->MaPhienHop,
                            'NoiDungMoi' => !empty($newGuestPurposes[$idx]) ? trim($newGuestPurposes[$idx]) : 'Mời tham dự phiên họp',
                            'TrangThaiThamDu' => 'Đã gửi giấy mời',
                        ]);
                    }
                }
            }

            // [BR-05] Đính kèm tài liệu phiên họp nếu có tải lên ngay lúc tạo
            if ($request->hasFile('doc_file')) {
                $docFile = $request->file('doc_file');
                $docFileName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $docFile->getClientOriginalName());
                $docPath = $docFile->storeAs('documents/meetings', $docFileName, 'public');

                $taiLieu = TaiLieu::create([
                    'TenTaiLieu' => $request->input('doc_title') ?: pathinfo($docFile->getClientOriginalName(), PATHINFO_FILENAME),
                    'LoaiTaiLieu' => $request->input('doc_type') ?: 'Kịch bản họp',
                    'DuongDan' => '/storage/' . $docPath,
                    'DinhDang' => $docFile->getClientOriginalExtension(),
                    'DungLuong' => $docFile->getSize(),
                    'NgayTaiLen' => now(),
                    'MaNguoiDung' => $creatorId,
                ]);

                DB::table('tai_lieu_phien_hop')->insertOrIgnore([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaPhienHop' => $meeting->MaPhienHop,
                ]);
            }

            return $meeting;
        });

        $countMembers = count($memberIds);
        if ($request->hasFile('doc_file')) {
            return redirect()->route('meetings.show', ['id' => $phienHop->MaPhienHop, 'tab' => 'docs'])
                ->with('success', "Tạo phiên họp mới thành công! Đã thiết lập danh sách {$countMembers} thành viên và tải lên tài liệu phiên họp.");
        }

        return redirect()->route('meetings.show', ['id' => $phienHop->MaPhienHop, 'tab' => 'docs', 'upload_doc' => 1])
            ->with('success', "Tạo phiên họp mới thành công! Bạn có thể tiếp tục đẩy kịch bản, dự thảo tài liệu cho phiên họp ngay tại đây.");
    }

    /**
     * Màn hình chi tiết phiên họp với 7 TAB nghiệp vụ chuyên sâu
     */
    public function show(int|string $id): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'meetings')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Quản lý phiên họp.');
        }
        $meeting = PhienHop::with([
            'nguoiDung.vaiTro',
            'thamDu.thanhVienHdt.nguoiDung.donVi',
            'khachMoiPhienHop.khachMoi',
            'chuongTrinhHop.hoSoTrinh.donVi',
            'chuongTrinhHop.hoSoTrinh.nguoiDung',
            'chuongTrinhHop.hoSoTrinh.taiLieu',
            'chuongTrinhHop.nguoiDung.vaiTro',
            'chuongTrinhHop.noiDungBieuQuyet',
            'taiLieu.hoSoTrinh',
            'noiDungBieuQuyet.ketQuaBieuQuyet',
        ])->findOrFail($id);

        // Danh sách hồ sơ trình đã được đưa vào Chương trình họp của phiên này (kèm tài liệu gốc của từng hồ sơ)
        $meetingDossiers = $meeting->chuongTrinhHop
            ->sortBy('ThuTu')
            ->filter(fn ($agenda) => $agenda->hoSoTrinh !== null)
            ->unique('MaHoSo')
            ->map(function ($agenda) {
                $dossier = $agenda->hoSoTrinh;
                $dossier->agenda_order = $agenda->ThuTu;
                $dossier->agenda_content = $agenda->NoiDung ?: $dossier->TieuDe;
                return $dossier;
            })
            ->values();

        // Danh sách nghị quyết thuộc phiên họp này
        $resolutions = NghiQuyet::where('MaPhienHop', $id)->get();

        // Danh sách thành viên HĐT chưa được thêm vào phiên (để modal chọn thêm không trùng theo BR-02)
        $existingMemberIds = $meeting->thamDu->pluck('MaThanhVien')->toArray();
        $availableMembers = ThanhVienHdt::with('nguoiDung')
            ->whereNotIn('MaThanhVien', $existingMemberIds)
            ->get();

        // Danh sách khách mời chưa được thêm vào phiên họp (BR-03)
        $existingGuestIds = $meeting->khachMoiPhienHop->pluck('MaKhachMoi')->toArray();
        $availableGuests = KhachMoi::whereNotIn('MaKhachMoi', $existingGuestIds)
            ->orderBy('HoTen')
            ->get();

        // Danh sách hồ sơ trình đủ điều kiện có thể đưa vào chương trình họp (tùy chọn gắn kèm)
        $existingDossierIds = $meeting->chuongTrinhHop->pluck('MaHoSo')->filter()->toArray();
        $availableDossiers = HoSoTrinh::with(['donVi', 'nguoiDung'])
            ->whereIn('TrangThai', ChuongTrinhHop::ELIGIBLE_DOSSIER_STATUSES)
            ->whereNotIn('MaHoSo', $existingDossierIds)
            ->orderBy('MaHoSo', 'asc')
            ->get();

        // Thống kê kết quả biểu quyết bảo mật (BR-09): Tính thống nhất theo số thành viên có quyền biểu quyết và có mặt (BR-07)
        $presentOfficialCount = $meeting->thamDu->filter(function ($att) {
            $hasRight = (bool) ($att->thanhVienHdt?->CoQuyenBieuQuyet ?? true);
            $isPresent = in_array($att->TrangThaiThamDu, ['PRESENT', 'Có mặt']);
            return $hasRight && $isPresent;
        })->count();

        $votingSummaries = [];
        foreach ($meeting->noiDungBieuQuyet as $voteContent) {
            $votingSummaries[$voteContent->MaNoiDung] = $voteContent->calculateStats($presentOfficialCount);
        }

        // Danh sách MaThamDu đã phát sinh phiếu biểu quyết trong phiên (khóa đổi sang Vắng/Chờ điểm danh)
        $votedAttendeeIds = $meeting->noiDungBieuQuyet
            ->flatMap(fn ($vote) => $vote->ketQuaBieuQuyet->pluck('MaThamDu'))
            ->unique()
            ->values()
            ->all();

        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        return view('pages.phienhop.chitiet', compact(
            'meeting',
            'resolutions',
            'availableMembers',
            'availableGuests',
            'availableDossiers',
            'meetingDossiers',
            'votingSummaries',
            'votedAttendeeIds',
            'role'
        ));
    }

    /**
     * Biểu mẫu chỉnh sửa phiên họp
     */
    public function edit(int|string $id): View|RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('meetings.show', $id)
                ->with('error', 'Bạn không có quyền chỉnh sửa phiên họp.');
        }

        return redirect()->route('meetings.show', ['id' => $id, 'edit' => 1]);
    }

    /**
     * Cập nhật thông tin phiên họp
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('meetings.show', $id)->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::findOrFail($id);

        $validated = $request->validate([
            'TenPhienHop' => ['required', 'string', 'min:5', 'max:255'],
            'NgayHop' => ['required', 'date'],
            'GioBatDau' => ['required', 'string'],
            'GioKetThucDuKien' => ['nullable', 'string'],
            'GioKetThuc' => ['nullable', 'string'],
            'DiaDiem' => ['required', 'string', 'min:3', 'max:255'],
            'HinhThuc' => ['required', 'string'],
            'TrangThai' => ['required', 'string'],
            'GhiChu' => ['nullable', 'string', 'max:1000'],
        ], [
            'TenPhienHop.required' => 'Vui lòng nhập tên phiên họp.',
            'TenPhienHop.min' => 'Tên phiên họp phải có ít nhất 5 ký tự.',
            'NgayHop.required' => 'Vui lòng chọn ngày tổ chức họp.',
            'GioBatDau.required' => 'Vui lòng nhập giờ bắt đầu.',
            'DiaDiem.required' => 'Vui lòng nhập địa điểm tổ chức.',
            'HinhThuc.required' => 'Vui lòng chọn hình thức tổ chức.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái phiên họp.',
        ]);

        $startTimeStr = strlen($validated['GioBatDau']) === 5 ? "{$validated['GioBatDau']}:00" : $validated['GioBatDau'];
        $startDateTime = "{$validated['NgayHop']} {$startTimeStr}";
        $startTs = strtotime($startDateTime);

        // Xử lý Giờ kết thúc DỰ KIẾN
        $rawPlannedEnd = trim((string) ($validated['GioKetThucDuKien'] ?? ''));
        if ($rawPlannedEnd !== '') {
            if (str_starts_with($rawPlannedEnd, '00:') && (int) date('H', $startTs) < 12) {
                $rawPlannedEnd = '12:' . substr($rawPlannedEnd, 3);
            }
            $plannedEndStr = strlen($rawPlannedEnd) === 5 ? "{$rawPlannedEnd}:00" : $rawPlannedEnd;
            $plannedEndDateTime = "{$validated['NgayHop']} {$plannedEndStr}";
            if (strtotime($plannedEndDateTime) <= $startTs) {
                $errMsg = 'Thời gian kết thúc dự kiến phải diễn ra sau thời gian bắt đầu.';
                return back()
                    ->withInput()
                    ->with('error', $errMsg)
                    ->withErrors(['GioKetThucDuKien' => $errMsg]);
            }
        } elseif ($meeting->ThoiGianKetThucDuKien) {
            $existingDurationSec = max(1800, strtotime((string) $meeting->ThoiGianKetThucDuKien) - strtotime((string) $meeting->ThoiGianBatDau));
            $plannedEndDateTime = date('Y-m-d H:i:s', $startTs + $existingDurationSec);
        } else {
            $plannedEndDateTime = date('Y-m-d H:i:s', $startTs + (PhienHop::DEFAULT_DURATION_MINUTES * 60));
        }

        $isMarkedEnded = in_array(mb_strtoupper(trim($validated['TrangThai']), 'UTF-8'), ['ĐÃ KẾT THÚC', 'COMPLETED', 'ĐÃ DIỄN RA'], true)
            || $meeting->isEnded();
        $isMarkedCancelled = in_array(mb_strtoupper(trim($validated['TrangThai']), 'UTF-8'), ['HỦY', 'ĐÃ HỦY', 'CANCELLED', 'ĐÃ ẨN'], true);

        $endDateTime = $meeting->ThoiGianKetThuc?->format('Y-m-d H:i:s');
        if ($isMarkedEnded) {
            if (! empty($validated['GioKetThuc'])) {
                $endTimeStr = strlen($validated['GioKetThuc']) === 5 ? "{$validated['GioKetThuc']}:00" : $validated['GioKetThuc'];
                $endDateTime = "{$validated['NgayHop']} {$endTimeStr}";
                if (strtotime($endDateTime) <= $startTs) {
                    $errMsg = 'Thời gian kết thúc phải diễn ra sau thời gian bắt đầu.';
                    return back()
                        ->withInput()
                        ->with('error', $errMsg)
                        ->withErrors(['GioKetThuc' => $errMsg]);
                }
            } elseif (! $endDateTime) {
                $endDateTime = now()->format('Y-m-d H:i:s');
            }
        } else {
            // Phiên họp chưa kết thúc thì không lưu thời gian kết thúc thực tế trước
            $endDateTime = null;
        }

        $conflictWindowEnd = $endDateTime ?? $plannedEndDateTime;

        // [BR-08 Chuẩn 3 lớp - Lớp 1 & Lớp 2] Kiểm tra chống xung đột + khoảng đệm 30 phút khi cập nhật lịch (nếu chưa hủy)
        if (! $isMarkedCancelled) {
            $conflict = PhienHop::findScheduleConflict(
                Carbon::parse($startDateTime),
                Carbon::parse($conflictWindowEnd),
                (int) $id
            );

            if ($conflict) {
                return back()
                    ->withInput()
                    ->with('error', $conflict['message'])
                    ->withErrors([
                        'GioBatDau' => $conflict['message'],
                    ]);
            }
        }

        $hinhThucVi = match (strtoupper(trim($validated['HinhThuc']))) {
            'IN_PERSON', 'IN PERSON' => 'Trực tiếp',
            'ONLINE' => 'Trực tuyến',
            'HYBRID' => 'Kết hợp',
            default => $validated['HinhThuc'],
        };

        $autoClosedVotes = DB::transaction(function () use ($meeting, $validated, $startDateTime, $plannedEndDateTime, $endDateTime, $hinhThucVi) {
            $meeting->update([
                'TenPhienHop' => $validated['TenPhienHop'],
                'NgayHop' => $validated['NgayHop'],
                'ThoiGianBatDau' => $startDateTime,
                'ThoiGianKetThucDuKien' => $plannedEndDateTime,
                'ThoiGianKetThuc' => $endDateTime,
                'DiaDiem' => $validated['DiaDiem'],
                'HinhThuc' => $hinhThucVi,
                'TrangThai' => $validated['TrangThai'],
                'GhiChu' => $validated['GhiChu'] ?? null,
            ]);

            if ($meeting->fresh()->isClosedOrCancelled()) {
                return $meeting->closeOpenVotes($endDateTime ?? now()->format('Y-m-d H:i:s'));
            }

            return 0;
        });

        $voteNote = $autoClosedVotes > 0 ? " Đồng thời đã tự động đóng {$autoClosedVotes} cổng biểu quyết đang mở." : '';
        return redirect()->route('meetings.show', $meeting->MaPhienHop)
            ->with('success', 'Đã cập nhật lịch họp, thời gian dự kiến và thông tin phiên họp thành công!' . $voteNote);
    }

    /**
     * Kết thúc / đóng phiên họp và chốt Thời gian kết thúc thực tế (POST /meetings/{id}/end).
     * [Lớp 3 BR-08]: Không chặn chốt giờ kết thúc thực tế nếu họp lố giờ; tự động đóng biểu quyết đang mở
     * và phát cảnh báo dời lịch nếu giờ kết thúc thực tế lấn sang phiên họp kế tiếp.
     */
    public function endMeeting(Request $request, int|string $id): RedirectResponse
    {
        // Chỉ Chủ tịch, Thư ký hoặc Admin được kết thúc phiên họp (VP Hiệu trưởng đã bị chặn từ module)
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Chỉ Chủ tịch hoặc Thư ký Hội đồng trường mới có quyền kết thúc phiên họp.');
        }

        $meeting = PhienHop::findOrFail($id);

        // Nếu người dùng tự nhập GioKetThuc trên form đóng phiên -> kiểm tra phải lớn hơn ThoiGianBatDau; nếu bỏ trống -> lấy giờ hiện tại
        $rawEndTime = trim((string) $request->input('GioKetThuc', ''));
        if ($rawEndTime !== '') {
            $meetingDate = $meeting->NgayHop ? date('Y-m-d', strtotime($meeting->NgayHop)) : now()->toDateString();
            $endTimeStr = strlen($rawEndTime) === 5 ? "{$rawEndTime}:00" : $rawEndTime;
            $endDateTime = str_contains($rawEndTime, '-') ? $rawEndTime : "{$meetingDate} {$endTimeStr}";

            if ($meeting->ThoiGianBatDau && strtotime($endDateTime) <= strtotime($meeting->ThoiGianBatDau)) {
                $errMsg = 'Thời gian kết thúc phải diễn ra sau thời gian bắt đầu phiên họp.';
                return back()->withInput()->with('error', $errMsg)->withErrors(['GioKetThuc' => $errMsg]);
            }
        } else {
            $endDateTime = now()->format('Y-m-d H:i:s');
        }

        // Cập nhật trạng thái Đã kết thúc + ghi ThoiGianKetThuc + tự động đóng mọi cổng biểu quyết đang mở của phiên này
        $autoClosedVotes = DB::transaction(function () use ($meeting, $endDateTime) {
            $meeting->update([
                'TrangThai' => 'Đã kết thúc',
                'ThoiGianKetThuc' => $endDateTime,
            ]);

            return $meeting->closeOpenVotes($endDateTime);
        });

        // [Lớp 3 BR-08] Kiểm tra giờ kết thúc thực tế có lấn sang hoặc thiếu đệm 30 phút với phiên họp kế tiếp không
        $overlappedUpcoming = $meeting->findOverlappedUpcomingMeetings(Carbon::parse($endDateTime));
        $overrunPayload = $overlappedUpcoming->map(function (PhienHop $next) use ($endDateTime) {
            $nextStart = Carbon::parse($next->ThoiGianBatDau);
            $actualEnd = Carbon::parse($endDateTime);
            $suggestedStart = $actualEnd->copy()->addMinutes(PhienHop::SCHEDULE_BUFFER_MINUTES)->format('H:i');

            return [
                'id' => $next->MaPhienHop,
                'name' => $next->TenPhienHop,
                'start' => $nextStart->format('H:i'),
                'date' => $nextStart->format('d/m/Y'),
                'is_direct_overlap' => $nextStart->lt($actualEnd),
                'suggested_start' => $suggestedStart,
                'edit_url' => route('meetings.show', ['id' => $next->MaPhienHop, 'modal' => 'editMeetingModal']),
            ];
        })->values()->all();

        $formattedEnd = date('H:i d/m/Y', strtotime($endDateTime));
        $voteNote = $autoClosedVotes > 0 ? " Đồng thời đã tự động đóng {$autoClosedVotes} cổng biểu quyết đang mở." : '';
        $redirect = redirect()->route('meetings.show', $meeting->MaPhienHop)
            ->with('success', "Đã chốt kết thúc phiên họp #{$meeting->MaPhienHop} lúc {$formattedEnd}.{$voteNote} Từ thời điểm này có thể lập Nghị quyết phiên họp.");

        if (! empty($overrunPayload)) {
            $firstConflict = $overrunPayload[0];
            $warnMsg = "Cảnh báo lấn lịch (Lớp 3 BR-08): Giờ kết thúc thực tế ({$formattedEnd}) đang lấn sang hoặc không đủ 30 phút đệm tới phiên họp \"{$firstConflict['name']}\" (bắt đầu {$firstConflict['start']}). Vui lòng dời lịch phiên kế tiếp sang từ {$firstConflict['suggested_start']} trở đi.";
            $redirect->with('warning', $warnMsg)
                ->with('schedule_overrun_conflicts', $overrunPayload);
        }

        return $redirect;
    }

    /**
     * Ẩn phiên họp (Soft Delete - không xóa cứng khỏi CSDL)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return redirect()->route('meetings.index')->with('error', 'Bạn không có thẩm quyền ẩn phiên họp.');
        }

        $meeting = PhienHop::findOrFail($id);

        if ($meeting->nghiQuyet()->exists() || $meeting->noiDungBieuQuyet()->exists()) {
            return back()->with('error', 'Không thể ẩn phiên họp đã phát sinh Biểu quyết hoặc Nghị quyết nhằm bảo toàn dữ liệu pháp lý liên quan.');
        }

        $meeting->update(['TrangThai' => 'Đã ẩn']);
        $meeting->delete();

        return redirect()->route('meetings.index')
            ->with('success', "Đã ẩn phiên họp #{$meeting->MaPhienHop} khỏi danh sách hiển thị (dữ liệu vẫn được bảo toàn trong CSDL).");
    }

    /**
     * [BR-02] Thêm thành viên vào danh sách tham dự
     */
    public function addMember(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể bổ sung thành viên tham dự.');
        }

        $validated = $request->validate([
            'MaThanhVien' => ['required', 'integer', 'exists:thanh_vien_hdt,MaThanhVien'],
            'TrangThaiThamDu' => ['required', 'string'],
            'GhiChu' => ['nullable', 'string'],
        ], [
            'MaThanhVien.required' => 'Vui lòng chọn thành viên Hội đồng trường.',
            'TrangThaiThamDu.required' => 'Vui lòng chọn trạng thái tham dự ban đầu.',
        ]);

        // Chống tạo trùng lặp theo ràng buộc BR-02 (xử lý khôi phục bản ghi nếu đã từng xóa mềm)
        $existing = ThamDu::withTrashed()
            ->where('MaPhienHop', $id)
            ->where('MaThanhVien', $validated['MaThanhVien'])
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
                $existing->update([
                    'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
                    'ThoiDiemXacNhan' => $validated['TrangThaiThamDu'] === 'Có mặt' ? now() : null,
                    'GhiChu' => $validated['GhiChu'] ?? null,
                ]);
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
                    ->with('success', 'Đã thêm lại thành viên vào danh sách tham dự phiên họp thành công.');
            }
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
                ->with('warning', 'Thành viên này đã có trong danh sách mời của phiên họp (Tuân thủ BR-02).');
        }

        ThamDu::create([
            'MaPhienHop' => $id,
            'MaThanhVien' => $validated['MaThanhVien'],
            'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
            'ThoiDiemXacNhan' => $validated['TrangThaiThamDu'] === 'Có mặt' ? now() : null,
            'GhiChu' => $validated['GhiChu'] ?? null,
        ]);

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
            ->with('success', 'Đã thêm thành viên vào danh sách tham dự phiên họp thành công.');
    }

    /**
     * Bớt thành viên khỏi danh sách tham dự phiên họp (DELETE /meetings/{id}/members/{attendeeId}).
     * Bảo toàn dữ liệu (BR-09, BR-04): Chặn không cho bớt nếu thành viên đã bỏ phiếu trong `ket_qua_bieu_quyet`
     * hoặc đang đứng tên trong văn bản ủy quyền `uy_quyen_bieu_quyet` của phiên họp này.
     */
    public function removeMember(int|string $id, int|string $attendeeId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể gỡ thành viên tham dự.');
        }

        $attendee = ThamDu::with('thanhVienHdt.nguoiDung')
            ->where('MaPhienHop', $id)
            ->where('MaThamDu', $attendeeId)
            ->firstOrFail();

        // 1. Ràng buộc bảo toàn kết quả biểu quyết (BR-09): Không thể bớt thành viên đã biểu quyết trong phiên
        $hasVotes = KetQuaBieuQuyet::where('MaThamDu', $attendeeId)->exists();
        if ($hasVotes) {
            return back()->with('error', 'Không thể bớt thành viên này khỏi phiên họp vì thành viên đã thực hiện biểu quyết (nhằm bảo toàn dữ liệu kết quả bỏ phiếu).');
        }

        // 2. Ràng buộc ủy quyền: Không thể bớt thành viên có giấy ủy quyền liên quan đến phiên họp này
        $hasDelegation = UyQuyenBieuQuyet::where('MaPhienHop', $id)
            ->where(function ($q) use ($attendee) {
                $q->where('MaThanhVienUyQuyen', $attendee->MaThanhVien)
                  ->orWhere('MaThanhVienNhanUyQuyen', $attendee->MaThanhVien);
            })->exists();

        if ($hasDelegation) {
            return back()->with('error', 'Không thể bớt thành viên này khỏi phiên họp vì đang có giấy ủy quyền biểu quyết liên quan trong phiên.');
        }

        $memberName = $attendee->thanhVienHdt?->nguoiDung?->HoTen ?? "Thành viên #{$attendee->MaThanhVien}";
        $attendee->delete();

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
            ->with('success', "Đã ẩn thành viên \"{$memberName}\" khỏi danh sách tham dự phiên họp thành công.");
    }

    /**
     * Cập nhật điểm danh thành viên
     */
    public function updateAttendance(Request $request, int|string $id, int|string $attendeeId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác điểm danh.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể thay đổi trạng thái điểm danh (nhằm bảo toàn túc số lịch sử).');
        }

        $validated = $request->validate([
            'TrangThaiThamDu' => ['required', 'string', 'in:Chờ điểm danh,Có mặt,Vắng'],
        ]);

        $thamDu = ThamDu::where('MaPhienHop', $id)->where('MaThamDu', $attendeeId)->firstOrFail();

        // Ràng buộc bảo toàn kết quả biểu quyết & túc số (BR-09): Thành viên đã bỏ phiếu không thể đổi sang Vắng / Chờ điểm danh
        if ($validated['TrangThaiThamDu'] !== 'Có mặt' && KetQuaBieuQuyet::where('MaThamDu', $thamDu->MaThamDu)->exists()) {
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
                ->with('error', 'Thành viên này đã bỏ phiếu biểu quyết trong phiên họp, không thể chuyển sang trạng thái "' . $validated['TrangThaiThamDu'] . '" (nhằm bảo toàn tính hợp lệ và túc số biểu quyết).');
        }

        $thamDu->update([
            'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
            'ThoiDiemXacNhan' => $validated['TrangThaiThamDu'] === 'Chờ điểm danh' ? null : now(),
        ]);

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
            ->with('success', 'Đã cập nhật trạng thái điểm danh.');
    }

    /**
     * Điểm danh nhanh toàn bộ thành viên HĐT trong phiên sang trạng thái Có mặt (POST /meetings/{id}/attendance-all).
     */
    public function markAllPresent(int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác điểm danh.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể thay đổi trạng thái điểm danh.');
        }

        $updated = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)->update([
            'TrangThaiThamDu' => 'Có mặt',
            'ThoiDiemXacNhan' => now(),
        ]);

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'members'])
            ->with('success', "Đã điểm danh Có mặt cho toàn bộ {$updated} thành viên Hội đồng trường.");
    }

    /**
     * [BR-03] Thêm khách mời vào phiên họp
     */
    public function addGuest(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể bổ sung khách mời.');
        }

        $validated = $request->validate([
            'MaKhachMoi' => ['nullable', 'integer', 'exists:khach_moi,MaKhachMoi'],
            'HoTen' => ['required_without:MaKhachMoi', 'nullable', 'string', 'max:255'],
            'DonViCongTac' => ['nullable', 'string', 'max:255'],
            'ChucVu' => ['nullable', 'string', 'max:255'],
            'Email' => ['nullable', 'email', 'max:191'],
            'SoDienThoai' => ['nullable', 'string', 'max:30'],
            'NoiDungMoi' => ['required', 'string', 'max:500'],
            'TrangThaiThamDu' => ['required', 'string', 'max:100'],
        ], [
            'HoTen.required_without' => 'Vui lòng chọn khách mời có sẵn hoặc nhập họ tên khách mời mới.',
            'NoiDungMoi.required' => 'Vui lòng nhập nội dung mời tham gia.',
            'TrangThaiThamDu.required' => 'Vui lòng chọn trạng thái tham dự ban đầu.',
        ]);

        if (!empty($validated['MaKhachMoi'])) {
            $guest = KhachMoi::findOrFail($validated['MaKhachMoi']);
        } else {
            $trimmedGuestName = trim((string) $validated['HoTen']);
            $normalizedGuestName = DuplicateNameChecker::normalize($trimmedGuestName);
            $matchedGuest = KhachMoi::all()->first(
                fn ($g) => DuplicateNameChecker::normalize($g->HoTen) === $normalizedGuestName
            );

            if ($matchedGuest) {
                $alreadyInMeeting = KhachMoiPhienHop::where('MaPhienHop', $id)
                    ->where('MaKhachMoi', $matchedGuest->MaKhachMoi)
                    ->exists();

                if ($alreadyInMeeting) {
                    return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
                        ->with('warning', 'Khách mời này đã được mời tham gia phiên họp (Tuân thủ BR-03).');
                }

                $errMsg = "Tên khách mời \"{$trimmedGuestName}\" đã tồn tại trong danh bạ. Vui lòng chọn từ danh sách có sẵn hoặc kiểm tra lại.";
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests', 'add_guest' => 1])
                    ->withInput()
                    ->with('error', $errMsg)
                    ->withErrors(['HoTen' => $errMsg]);
            }

            // Tạo khách mời nếu chưa có trong danh bạ
            $guest = KhachMoi::create([
                'HoTen' => $trimmedGuestName,
                'DonViCongTac' => !empty($validated['DonViCongTac']) ? trim($validated['DonViCongTac']) : null,
                'ChucVu' => !empty($validated['ChucVu']) ? trim($validated['ChucVu']) : null,
                'Email' => !empty($validated['Email']) ? trim($validated['Email']) : null,
                'SoDienThoai' => !empty($validated['SoDienThoai']) ? trim($validated['SoDienThoai']) : null,
            ]);
        }

        // Kiểm tra chống trùng khách mời trong phiên (BR-03, xử lý khôi phục bản ghi nếu đã từng xóa mềm)
        $existingGuest = KhachMoiPhienHop::withTrashed()
            ->where('MaPhienHop', $id)
            ->where('MaKhachMoi', $guest->MaKhachMoi)
            ->first();

        if ($existingGuest) {
            if ($existingGuest->trashed()) {
                $existingGuest->restore();
                $existingGuest->update([
                    'NoiDungMoi' => $validated['NoiDungMoi'],
                    'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
                ]);
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
                    ->with('success', "Đã thêm lại khách mời \"{$guest->HoTen}\" vào phiên họp thành công.");
            }
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
                ->with('warning', 'Khách mời này đã được mời tham gia phiên họp (Tuân thủ BR-03).');
        }

        KhachMoiPhienHop::create([
            'MaPhienHop' => $id,
            'MaKhachMoi' => $guest->MaKhachMoi,
            'NoiDungMoi' => $validated['NoiDungMoi'],
            'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
        ]);

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
            ->with('success', "Đã thêm khách mời \"{$guest->HoTen}\" vào phiên họp thành công.");
    }

    /**
     * Hủy lời mời / Bớt khách mời khỏi phiên họp
     */
    public function removeGuest(int|string $id, int|string $inviteId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể gỡ khách mời.');
        }

        $invite = KhachMoiPhienHop::with('khachMoi')
            ->where('MaPhienHop', $id)
            ->where('MaMoi', $inviteId)
            ->firstOrFail();

        $guestName = $invite->khachMoi?->HoTen ?? 'Khách mời';
        $invite->delete();

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
            ->with('success', "Đã ẩn khách mời \"{$guestName}\" khỏi danh sách phiên họp thành công.");
    }

    /**
     * Cập nhật trạng thái điểm danh khách mời trong phiên họp (POST /meetings/{id}/guests/{inviteId}/attendance).
     */
    public function updateGuestAttendance(Request $request, int|string $id, int|string $inviteId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác điểm danh khách mời.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể thay đổi trạng thái tham dự của khách mời.');
        }

        $validated = $request->validate([
            'TrangThaiThamDu' => ['required', 'string', 'in:Đã gửi giấy mời,Xác nhận tham dự,Có mặt,Vắng'],
        ]);

        $invite = KhachMoiPhienHop::where('MaPhienHop', $id)
            ->where('MaMoi', $inviteId)
            ->firstOrFail();

        $invite->update([
            'TrangThaiThamDu' => $validated['TrangThaiThamDu'],
        ]);

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'guests'])
            ->with('success', 'Đã cập nhật trạng thái tham dự của khách mời.');
    }

    /**
     * [BR-08] Thêm mục vào chương trình họp (POST /meetings/{id}/agenda).
     * Công dụng: Cho phép nhập trực tiếp `NoiDung` chương trình họp và/hoặc gắn `MaHoSo` đủ điều kiện;
     * chặn thêm vào phiên họp đã kết thúc/hủy, chống trùng hồ sơ và chống trùng ThuTu trong cùng phiên.
     */
    public function addAgendaItem(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Chỉ Chủ tịch hoặc Thư ký Hội đồng trường mới có quyền cập nhật chương trình họp.');
        }

        $meeting = PhienHop::findOrFail($id);
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Không thể thêm mục chương trình vào phiên họp đã kết thúc hoặc đã hủy.');
        }

        $validated = $request->validate([
            'NoiDung' => ['required_without:MaHoSo', 'nullable', 'string', 'min:3', 'max:2000'],
            'MaHoSo' => ['nullable', 'integer', 'exists:ho_so_trinh,MaHoSo'],
            'ThuTu' => ['nullable', 'integer', 'min:1'],
            'TrangThai' => ['nullable', 'string', 'in:' . implode(',', ChuongTrinhHop::STATUSES)],
            'GhiChu' => ['nullable', 'string', 'max:1000'],
        ], [
            'NoiDung.required_without' => 'Vui lòng nhập nội dung chương trình họp.',
            'NoiDung.min' => 'Nội dung chương trình họp phải có ít nhất 3 ký tự.',
            'ThuTu.min' => 'Thứ tự xem xét phải lớn hơn hoặc bằng 1.',
        ]);

        $dossierId = ! empty($validated['MaHoSo']) ? (int) $validated['MaHoSo'] : null;
        $noiDung = trim((string) ($validated['NoiDung'] ?? ''));

        if ($dossierId !== null) {
            $dossier = HoSoTrinh::findOrFail($dossierId);
            if (! in_array($dossier->TrangThai, ChuongTrinhHop::ELIGIBLE_DOSSIER_STATUSES, true)) {
                $msg = 'Chỉ những hồ sơ đã thẩm định "Đủ điều kiện" mới được phép đưa vào chương trình họp.';
                return back()->withInput()->with('error', $msg)->withErrors(['MaHoSo' => $msg]);
            }

            // [Ràng buộc 1] Chống đưa trùng hồ sơ vào phiên họp (BR-08)
            $dossierExists = ChuongTrinhHop::where('MaPhienHop', $id)
                ->where('MaHoSo', $dossierId)
                ->exists();
            if ($dossierExists) {
                $msg = 'Hồ sơ trình này đã có trong chương trình họp của phiên này (Tuân thủ BR-08).';
                return back()
                    ->withInput()
                    ->with('error', $msg)
                    ->withErrors(['MaHoSo' => $msg]);
            }

            if ($noiDung === '') {
                $noiDung = $dossier->TieuDe;
            }
        }

        // [Ràng buộc 2] Cột Thứ Tự không được trùng khi thêm mới trong cùng một phiên họp
        if (! empty($validated['ThuTu'])) {
            $thuTu = (int) $validated['ThuTu'];
            $orderConflict = ChuongTrinhHop::where('MaPhienHop', $id)
                ->where('ThuTu', $thuTu)
                ->first();
            if ($orderConflict) {
                $conflictName = $orderConflict->NoiDung ?: ($orderConflict->hoSoTrinh?->TieuDe ?? ('Mục #' . $orderConflict->ThuTu));
                $msg = "Thứ tự xem xét #{$thuTu} đã được sử dụng cho mục: \"{$conflictName}\" trong phiên họp này. Vui lòng chọn số thứ tự khác hoặc để trống để hệ thống tự động tăng.";
                return back()
                    ->withInput()
                    ->with('error', $msg)
                    ->withErrors(['ThuTu' => $msg]);
            }
        } else {
            $maxOrder = ChuongTrinhHop::where('MaPhienHop', $id)->max('ThuTu') ?? 0;
            $thuTu = $maxOrder + 1;
        }

        DB::transaction(function () use ($id, $dossierId, $noiDung, $thuTu, $validated) {
            ChuongTrinhHop::create([
                'MaPhienHop' => $id,
                'MaHoSo' => $dossierId,
                'NoiDung' => $noiDung,
                'ThuTu' => $thuTu,
                'TrangThai' => $validated['TrangThai'] ?? 'Chưa xem xét',
                'GhiChu' => $validated['GhiChu'] ?? null,
                'MaNguoiDung' => Auth::id(),
            ]);

            ChuongTrinhHop::syncDossierScheduledStatus($dossierId);
        });

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'agenda'])
            ->with('success', "Đã thêm nội dung vào chương trình họp (Thứ tự: #{$thuTu}).");
    }

    /**
     * Tải lên tài liệu mới hoặc gắn tài liệu từ Hồ sơ trình thuộc Chương trình họp vào Phiên họp
     * (POST /meetings/{id}/documents — liên kết TAI_LIEU_PHIEN_HOP ↔ TAI_LIEU_HO_SO).
     * Công dụng:
     * - Chế độ `from_dossier`: Chọn các tài liệu sẵn có từ Hồ sơ trình thuộc chương trình họp của phiên này để gắn vào phiên họp.
     * - Chế độ `upload_new` (mặc định): Validate định dạng/20MB, chống trùng TenTaiLieu trong cùng phiên họp,
     *   lưu tệp vào `storage/app/public/documents/meetings`, gắn vào `tai_lieu_phien_hop` và gắn luôn vào `tai_lieu_ho_so` nếu chọn `MaHoSo`.
     */
    public function uploadDocument(Request $request, int|string $id): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        $meeting = PhienHop::with('chuongTrinhHop')->findOrFail($id);
        $meetingDossierIds = $meeting->chuongTrinhHop->pluck('MaHoSo')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
        $docSource = (string) $request->input('doc_source', 'upload_new');

        // CHẾ ĐỘ 1: Gắn tài liệu có sẵn từ Hồ sơ trình đã đưa vào Chương trình họp
        if ($docSource === 'from_dossier') {
            $validator = Validator::make($request->all(), [
                'MaHoSo' => ['required', 'integer', 'exists:ho_so_trinh,MaHoSo'],
                'selected_doc_ids' => ['required', 'array', 'min:1'],
                'selected_doc_ids.*' => ['integer', 'exists:tai_lieu,MaTaiLieu'],
            ], [
                'MaHoSo.required' => 'Vui lòng chọn Hồ sơ trình trong chương trình họp.',
                'selected_doc_ids.required' => 'Vui lòng chọn ít nhất 01 tài liệu của hồ sơ để gắn vào phiên họp.',
                'selected_doc_ids.min' => 'Vui lòng chọn ít nhất 01 tài liệu của hồ sơ để gắn vào phiên họp.',
            ]);

            if ($validator->fails()) {
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                    ->withErrors($validator)
                    ->withInput();
            }

            $dossierId = (int) $request->input('MaHoSo');
            if (! in_array($dossierId, $meetingDossierIds, true)) {
                $errMsg = 'Hồ sơ trình được chọn chưa có trong Chương trình họp của phiên này.';
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                    ->withInput()
                    ->with('error', $errMsg)
                    ->withErrors(['MaHoSo' => $errMsg]);
            }

            $dossier = HoSoTrinh::findOrFail($dossierId);
            $validDocIds = DB::table('tai_lieu_ho_so')
                ->where('MaHoSo', $dossierId)
                ->pluck('MaTaiLieu')
                ->map(fn ($v) => (int) $v)
                ->all();

            $requestedIds = collect($request->input('selected_doc_ids', []))
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values();

            $invalidIds = $requestedIds->reject(fn ($docId) => in_array($docId, $validDocIds, true));
            if ($invalidIds->isNotEmpty()) {
                $errMsg = 'Có tài liệu không thuộc Hồ sơ trình đã chọn. Vui lòng kiểm tra lại.';
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                    ->withInput()
                    ->with('error', $errMsg)
                    ->withErrors(['selected_doc_ids' => $errMsg]);
            }

            $attachedCount = 0;
            foreach ($requestedIds as $docId) {
                $inserted = DB::table('tai_lieu_phien_hop')->insertOrIgnore([
                    'MaTaiLieu' => $docId,
                    'MaPhienHop' => $meeting->MaPhienHop,
                ]);
                if ($inserted > 0) {
                    $attachedCount++;
                }
            }

            if ($attachedCount === 0) {
                return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs'])
                    ->with('warning', "Các tài liệu đã chọn của hồ sơ {$dossier->ma_ho_so_hien_thi} đã được gắn trong phiên họp này trước đó.");
            }

            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs'])
                ->with('success', "Đã gắn {$attachedCount} tài liệu từ Hồ sơ trình {$dossier->ma_ho_so_hien_thi} (Mã HS #{$dossier->MaHoSo}) vào phiên họp thành công.");
        }

        // CHẾ ĐỘ 2: Tải lên tập tin mới cho phiên họp (có thể gắn kèm Mã hồ sơ trình thuộc chương trình họp)
        // Kiểm tra lỗi upload từ phía PHP trước khi validate
        $uploaded = $request->file('file');
        if ($uploaded instanceof \Illuminate\Http\UploadedFile && ! $uploaded->isValid()) {
            $errCode = $uploaded->getError();
            $errMsg = match ($errCode) {
                UPLOAD_ERR_INI_SIZE => 'Tập tin tải lên thất bại do dung lượng vượt quá giới hạn của máy chủ (upload_max_filesize trong PHP).',
                UPLOAD_ERR_FORM_SIZE => 'Tập tin tải lên vượt quá giới hạn dung lượng của biểu mẫu.',
                UPLOAD_ERR_PARTIAL => 'Quá trình tải lên tập tin bị gián đoạn, chỉ tải lên được một phần.',
                UPLOAD_ERR_NO_FILE => 'Chưa có tập tin nào được tải lên.',
                UPLOAD_ERR_NO_TMP_DIR => 'Lỗi máy chủ: Thiếu thư mục tạm lưu trữ tập tin.',
                UPLOAD_ERR_CANT_WRITE => 'Lỗi máy chủ: Không thể ghi tập tin tạm vào ổ đĩa.',
                default => 'Tải lên tập tin thất bại (Mã lỗi: ' . $errCode . '). Vui lòng thử lại.',
            };
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                ->withInput()
                ->with('error', $errMsg)
                ->withErrors(['file' => $errMsg]);
        }

        $validator = Validator::make($request->all(), [
            'TenTaiLieu' => ['required', 'string', 'max:255'],
            'LoaiTaiLieu' => ['required', 'string', 'max:100'],
            'MaHoSo' => ['nullable', 'integer', 'exists:ho_so_trinh,MaHoSo'],
            'file' => ['required', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx'],
        ], [
            'TenTaiLieu.required' => 'Vui lòng nhập tên tài liệu phiên họp.',
            'LoaiTaiLieu.required' => 'Vui lòng chọn phân loại tài liệu.',
            'MaHoSo.exists' => 'Hồ sơ trình liên kết không tồn tại trong hệ thống.',
            'file.required' => 'Vui lòng chọn tập tin tài liệu đính kèm.',
            'file.file' => 'Tập tin tải lên không hợp lệ.',
            'file.uploaded' => 'Tập tin tải lên thất bại! Dung lượng tệp có thể vượt quá cấu hình của máy chủ hoặc đường truyền bị ngắt quãng.',
            'file.extensions' => 'Định dạng tập tin không được hỗ trợ! Vui lòng chỉ tải lên các tệp tài liệu: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.mimes' => 'Định dạng tập tin không được hỗ trợ! Vui lòng chỉ tải lên các tệp tài liệu: PDF (.pdf), Word (.doc, .docx), Excel (.xls, .xlsx) hoặc PowerPoint (.ppt, .pptx).',
            'file.max' => 'Dung lượng tập tin vượt quá giới hạn cho phép (Tối đa 20MB).',
        ]);

        if ($validator->fails()) {
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $linkedDossierId = ! empty($validated['MaHoSo']) ? (int) $validated['MaHoSo'] : null;

        if ($linkedDossierId !== null && ! in_array($linkedDossierId, $meetingDossierIds, true)) {
            $errMsg = 'Chỉ được gắn tài liệu với Hồ sơ trình đã có trong Chương trình họp của phiên này.';
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                ->withInput()
                ->with('error', $errMsg)
                ->withErrors(['MaHoSo' => $errMsg]);
        }

        $trimmedDocTitle = trim($validated['TenTaiLieu']);

        $meetingDocQuery = TaiLieu::whereHas('phienHop', fn ($q) => $q->where('phien_hop.MaPhienHop', $id));
        if (DuplicateNameChecker::exists($meetingDocQuery, 'TenTaiLieu', $trimmedDocTitle)) {
            $errMsg = "Tài liệu có tên \"{$trimmedDocTitle}\" đã tồn tại trong phiên họp này. Vui lòng đặt tên khác.";
            return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs', 'upload_doc' => 1])
                ->withInput()
                ->with('error', $errMsg)
                ->withErrors(['TenTaiLieu' => $errMsg]);
        }

        $uploadedFile = $request->file('file');
        $fileName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $uploadedFile->getClientOriginalName());
        $path = $uploadedFile->storeAs('documents/meetings', $fileName, 'public');

        $user = Auth::user();

        $taiLieu = TaiLieu::create([
            'TenTaiLieu' => $trimmedDocTitle,
            'LoaiTaiLieu' => $validated['LoaiTaiLieu'],
            'DuongDan' => '/storage/' . $path,
            'DinhDang' => $uploadedFile->getClientOriginalExtension(),
            'DungLuong' => $uploadedFile->getSize(),
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $user?->MaNguoiDung ?? 1,
        ]);

        // Liên kết vào bảng trung gian tai_lieu_phien_hop (Khóa chính kép)
        DB::table('tai_lieu_phien_hop')->insertOrIgnore([
            'MaTaiLieu' => $taiLieu->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);

        // Nếu tài liệu gắn với Hồ sơ trình trong chương trình họp -> đồng bộ liên kết vào tai_lieu_ho_so
        $dossierSuffix = '';
        if ($linkedDossierId !== null) {
            DB::table('tai_lieu_ho_so')->insertOrIgnore([
                'MaTaiLieu' => $taiLieu->MaTaiLieu,
                'MaHoSo' => $linkedDossierId,
            ]);
            $linkedDossier = HoSoTrinh::find($linkedDossierId);
            if ($linkedDossier) {
                $dossierSuffix = " và gắn vào Hồ sơ trình {$linkedDossier->ma_ho_so_hien_thi} (Mã HS #{$linkedDossier->MaHoSo})";
            }
        }

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs'])
            ->with('success', "Tải lên tài liệu \"{$taiLieu->TenTaiLieu}\" cho phiên họp{$dossierSuffix} thành công.");
    }

    /**
     * Gỡ tài liệu khỏi phiên họp (chỉ ẩn mềm bản ghi TaiLieu nếu tài liệu không còn gắn ở Hồ sơ trình / Nghị quyết / Biểu quyết / Báo cáo khác).
     */
    public function removeDocument(int|string $id, int|string $docId): RedirectResponse
    {
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'ADMIN'])) {
            return back()->with('error', 'Từ chối quyền thao tác.');
        }

        DB::table('tai_lieu_phien_hop')
            ->where('MaPhienHop', $id)
            ->where('MaTaiLieu', $docId)
            ->delete();

        $stillReferenced = DB::table('tai_lieu_phien_hop')->where('MaTaiLieu', $docId)->exists()
            || DB::table('tai_lieu_ho_so')->where('MaTaiLieu', $docId)->exists()
            || DB::table('tai_lieu_nghi_quyet')->where('MaTaiLieu', $docId)->exists()
            || DB::table('tai_lieu_bao_cao')->where('MaTaiLieu', $docId)->exists()
            || DB::table('tai_lieu_bieu_quyet')->where('MaTaiLieu', $docId)->exists();

        if (! $stillReferenced) {
            $taiLieu = TaiLieu::find($docId);
            if ($taiLieu) {
                $taiLieu->delete();
            }
        }

        return redirect()->route('meetings.show', ['id' => $id, 'tab' => 'docs'])
            ->with('success', $stillReferenced
                ? 'Đã gỡ liên kết tài liệu khỏi phiên họp (tài liệu gốc trong Hồ sơ trình vẫn được giữ nguyên).'
                : 'Đã ẩn tài liệu khỏi phiên họp thành công.');
    }
}
