<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChuongTrinhHop;
use App\Models\KetQuaBieuQuyet;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\UyQuyenBieuQuyet;
use App\Support\DuplicateNameChecker;
use App\Support\RolePermissions;
use App\Support\SearchCodeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Quản lý Biểu quyết & Bỏ phiếu điện tử (Routes `/votes/*` - BR-04, BR-07, BR-09, BR-11).
 *
 * Công dụng:
 * - Điều phối vòng đời biểu quyết: Khởi tạo (`store`) -> Mở cổng (`open`) -> Thành viên bỏ phiếu (`vote`) -> Đóng & Kiểm phiếu (`close`) -> Xử lý hòa phiếu (`decideTie`).
 * - Bảo vệ tuyệt đối: Chỉ Thành viên HĐT có quyền biểu quyết (`CoQuyenBieuQuyet`) và điểm danh Có mặt mới được bỏ phiếu, mỗi người chỉ bỏ 1 phiếu trực tiếp.
 */
class BieuQuyetWebController extends Controller
{
    /**
     * Danh sách các nội dung biểu quyết kèm tìm kiếm theo mã #BQ-, lọc phiên họp/trạng thái và thống kê nhanh (GET /votes).
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'votes')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Biểu quyết & Bỏ phiếu.');
        }
        $query = NoiDungBieuQuyet::with([
            'chuongTrinhHop.phienHop',
            'ketQuaBieuQuyet',
            'nghiQuyet',
            'taiLieu',
        ]);

        // 1. Tìm kiếm theo nội dung hoặc mã biểu quyết (#BQ-001, #1, 1)
        if ($search = trim((string) $request->input('search'))) {
            $votingId = SearchCodeHelper::extractNumericId($search, ['bq']);

            $query->where(function ($q) use ($search, $votingId) {
                $q->where('NoiDung', 'like', "%{$search}%");

                if ($votingId !== null) {
                    $q->orWhere('MaNoiDung', $votingId);
                }
            });
        }

        // 2. Lọc theo phiên họp
        if ($meetingId = $request->input('meeting_id')) {
            if ($meetingId !== 'ALL') {
                $query->whereHas('chuongTrinhHop', function ($q) use ($meetingId) {
                    $q->where('MaPhienHop', $meetingId);
                });
            }
        }

        // 3. Lọc theo trạng thái
        if ($status = $request->input('status')) {
            if ($status !== 'ALL') {
                if ($status === 'OPENING') {
                    $query->whereIn('TrangThai', ['OPENING', 'Đang mở biểu quyết', 'Đang mở']);
                } elseif ($status === 'CLOSED') {
                    $query->whereIn('TrangThai', ['CLOSED', 'Đã đóng', 'Đã kết thúc']);
                } elseif ($status === 'PENDING') {
                    $query->whereIn('TrangThai', ['PENDING', 'Chưa mở', 'Dự thảo']);
                } else {
                    $query->where('TrangThai', $status);
                }
            }
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 50, 100])) {
            $perPage = 10;
        }

        $votings = $query->orderBy('MaNoiDung', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $meetings = PhienHop::with('taiLieu')->orderBy('MaPhienHop', 'asc')->get();
        $agendaItems = ChuongTrinhHop::with(['phienHop.taiLieu', 'hoSoTrinh'])
            ->whereHas('phienHop', fn ($q) => $q->notEnded())
            ->orderBy('MaPhienHop', 'asc')
            ->orderBy('ThuTu')
            ->get();
        $role = Auth::user()?->role ?? (session('user_role') ?? 'CHAIR');

        // Thống kê nhanh
        $allVotes = NoiDungBieuQuyet::with([
            'chuongTrinhHop.phienHop.thamDu.thanhVienHdt',
            'ketQuaBieuQuyet',
        ])->get();
        $passedCount = $allVotes->filter(function ($v) {
            $stats = $v->calculateStats();
            return $stats['total'] > 0 && $stats['is_passed'];
        })->count();

        $stats = [
            'total' => $allVotes->count(),
            'opening' => NoiDungBieuQuyet::whereIn('TrangThai', ['OPENING', 'Đang mở biểu quyết', 'Đang mở'])->count(),
            'closed' => NoiDungBieuQuyet::whereIn('TrangThai', ['CLOSED', 'Đã đóng'])->count(),
            'passed' => $passedCount,
        ];

        return view('pages.bieuquyet.danhsach', compact('votings', 'meetings', 'agendaItems', 'role', 'stats'));
    }

    /**
     * Chặn thao tác điều hành biểu quyết nếu không phải CHAIR hoặc SECRETARY (luôn chặn ADMIN).
     */
    private function denyIfNotModerator(string $actionLabel): ?RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (NoiDungBieuQuyet::isModeratorRole($role)) {
            return null;
        }

        if ($role === 'ADMIN') {
            return back()->with('error', "Tài khoản Quản trị hệ thống (ADMIN) không có quyền {$actionLabel}. Quyền này thuộc về Chủ tịch hoặc Thư ký Hội đồng trường.");
        }

        return back()->with('error', "Bạn không có thẩm quyền {$actionLabel}.");
    }

    /**
     * Khởi tạo nội dung biểu quyết mới (Chỉ dành cho Chủ tịch và Thư ký HĐT; chặn ADMIN)
     */
    public function store(Request $request): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('tạo nội dung biểu quyết')) {
            return $deny;
        }

        $validated = $request->validate([
            'MaChuongTrinh' => ['required', 'integer', 'exists:chuong_trinh_hop,MaChuongTrinh'],
            'NoiDung' => ['required', 'string', 'min:5', 'max:255'],
            'GhiChu' => ['nullable', 'string', 'max:1000'],
            'meeting_doc_ids' => ['nullable', 'array'],
            'meeting_doc_ids.*' => ['integer', 'exists:tai_lieu,MaTaiLieu'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'],
        ], [
            'MaChuongTrinh.required' => 'Vui lòng chọn chương trình họp liên kết.',
            'MaChuongTrinh.exists' => 'Chương trình họp không hợp lệ.',
            'NoiDung.required' => 'Vui lòng nhập câu hỏi / nội dung biểu quyết.',
            'NoiDung.min' => 'Nội dung biểu quyết phải có ít nhất 5 ký tự.',
            'NoiDung.max' => 'Nội dung biểu quyết không được vượt quá 255 ký tự.',
            'meeting_doc_ids.*.exists' => 'Tài liệu phiên họp được chọn không tồn tại.',
            'files.*.mimes' => 'Chỉ chấp nhận tệp tài liệu biểu quyết định dạng PDF, Word, Excel, PowerPoint hoặc ảnh (.png, .jpg).',
            'files.*.max' => 'Dung lượng mỗi tệp không được vượt quá 20MB.',
        ]);

        $agenda = ChuongTrinhHop::with('phienHop')->findOrFail($validated['MaChuongTrinh']);
        if (! $agenda->phienHop || $agenda->phienHop->isClosedOrCancelled()) {
            $closedMsg = 'Phiên họp đã kết thúc hoặc đã hủy, không thể tạo thêm nội dung biểu quyết.';
            return back()->withInput()->withErrors(['MaChuongTrinh' => $closedMsg])->with('error', $closedMsg);
        }
        if ($docScopeError = $this->validateMeetingScopedDocIds((int) $agenda->MaPhienHop, (array) ($validated['meeting_doc_ids'] ?? []))) {
            return back()->withInput()->withErrors(['meeting_doc_ids' => $docScopeError])->with('error', $docScopeError);
        }

        $trimmedContent = trim($validated['NoiDung']);
        if (DuplicateNameChecker::exists(NoiDungBieuQuyet::query(), 'NoiDung', $trimmedContent)) {
            return DuplicateNameChecker::failWeb(
                'NoiDung',
                "Nội dung biểu quyết \"{$trimmedContent}\" đã tồn tại trong hệ thống. Vui lòng nhập tên / nội dung khác."
            );
        }

        $user = Auth::user();
        // Khởi tạo metadata JSON trong cột GhiChu: mặc định bỏ phiếu kín (SECRET) & ngưỡng thông qua >= 50%
        $meta = [
            'voting_type' => 'SECRET',
            'pass_threshold' => 50,
            'notes' => ! empty($validated['GhiChu']) ? trim((string) $validated['GhiChu']) : null,
            'created_by_user_id' => $user?->MaNguoiDung,
            'created_by_name' => $user?->HoTen ?? 'Người tạo biểu quyết',
        ];

        // Dùng Transaction để đảm bảo tạo Nội dung biểu quyết và lưu các tệp đính kèm diễn ra đồng bộ (cùng thành công hoặc cùng rollback)
        $vote = DB::transaction(function () use ($trimmedContent, $meta, $validated, $request, $agenda) {
            $createdVote = NoiDungBieuQuyet::create([
                'NoiDung' => $trimmedContent,
                'ThoiGianMo' => null, // Chưa mở cổng biểu quyết khi mới tạo
                'ThoiGianDong' => now()->addMinutes(30),
                'TrangThai' => 'Chưa mở',
                'GhiChu' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'MaChuongTrinh' => $validated['MaChuongTrinh'],
            ]);

            $this->attachExistingMeetingDocuments($createdVote, (array) ($validated['meeting_doc_ids'] ?? []));

            // Hỗ trợ đính kèm nhiều tệp tài liệu biểu quyết ngay lúc tạo (lưu vào bảng tai_lieu_bieu_quyet & tai_lieu_phien_hop)
            $this->storeAndAttachVoteDocuments($createdVote, $request, 'Tài liệu biểu quyết', (int) $agenda->MaPhienHop);

            return $createdVote;
        });

        return redirect()->route('votes.show', $vote->MaNoiDung)
            ->with('success', 'Đã khởi tạo nội dung biểu quyết mới thành công!');
    }

    /**
     * Chi tiết nội dung biểu quyết & Phòng bỏ phiếu bảo mật (BR-09, BR-04)
     */
    public function show(Request $request, int|string $id): View|RedirectResponse
    {
        if (Auth::check() && ! RolePermissions::canAccessModule(RolePermissions::currentRole(), 'votes')) {
            return redirect()->route('dashboard')->with('error', 'Vai trò của bạn không có quyền truy cập phân hệ Biểu quyết & Bỏ phiếu.');
        }
        $vote = NoiDungBieuQuyet::with([
            'chuongTrinhHop.phienHop.thamDu.thanhVienHdt.nguoiDung',
            'chuongTrinhHop.phienHop.taiLieu',
            'ketQuaBieuQuyet',
            'nghiQuyet.phienHop',
            'taiLieu' => fn ($q) => $q->orderBy('tai_lieu.MaTaiLieu', 'asc'),
        ])->findOrFail($id);

        $user = Auth::user();
        $role = $user?->role ?? (session('user_role') ?? 'CHAIR');
        $meeting = $vote->chuongTrinhHop?->phienHop;
        $meetingDocs = $meeting?->taiLieu ?? collect();

        // Đọc cấu hình ngưỡng thông qua & hình thức biểu quyết từ GhiChu và tổng hợp kết quả thống nhất (BR-07, BR-09)
        $voteStats = $vote->calculateStats();
        $votingType = $voteStats['voting_type'];
        $passThreshold = $voteStats['pass_threshold'];

        // 2. Kiểm tra điều kiện bỏ phiếu của người dùng hiện tại
        $canVoteDirect = false;
        $hasVotedDirect = false;
        $directChoice = null;
        $validDelegations = [];

        if ($user && $meeting) {
            $member = ThanhVienHdt::where('MaNguoiDung', $user->MaNguoiDung)->first();
            if ($member && ($member->CoQuyenBieuQuyet ?? true)) {
                $attendance = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)
                    ->where('MaThanhVien', $member->MaThanhVien)
                    ->first();

                // Phải có mặt (PRESENT) tại phiên họp
                if ($attendance && in_array($attendance->TrangThaiThamDu, ['PRESENT', 'Có mặt'])) {
                    $canVoteDirect = true;

                    // Kiểm tra phiếu trực tiếp đã bỏ
                    $myVote = KetQuaBieuQuyet::where('MaNoiDung', $vote->MaNoiDung)
                        ->where('MaThamDu', $attendance->MaThamDu)
                        ->whereNull('MaUyQuyen')
                        ->first();

                    if ($myVote) {
                        $hasVotedDirect = true;
                        $directChoice = $myVote->LuaChon;
                    }

                    // [BR-04] Kiểm tra các quyền ủy quyền hợp lệ mà thành viên này được nhận
                    $authList = UyQuyenBieuQuyet::with('thanhVienUyQuyen.nguoiDung')
                        ->where('MaPhienHop', $meeting->MaPhienHop)
                        ->where('MaThanhVienNhanUyQuyen', $member->MaThanhVien)
                        ->whereIn('TrangThai', ['Hợp lệ', 'ACTIVE'])
                        ->get();

                    foreach ($authList as $auth) {
                        $proxyVote = KetQuaBieuQuyet::where('MaNoiDung', $vote->MaNoiDung)
                            ->where('MaUyQuyen', $auth->MaUyQuyen)
                            ->first();

                        $validDelegations[] = [
                            'auth_id' => $auth->MaUyQuyen,
                            'authorizer_name' => $auth->thanhVienUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên ủy quyền',
                            'scope' => $auth->PhamViUyQuyen,
                            'document' => $auth->TaiLieuUyQuyen,
                            'has_voted' => (bool) $proxyVote,
                            'choice' => $proxyVote?->LuaChon,
                        ];
                    }
                }
            }
        }

        // Danh sách thành viên phục vụ Modal tạo ủy quyền mới (BR-04)
        $officialMembers = $meeting ? ThanhVienHdt::with('nguoiDung')->get() : collect([]);

        // Tính toán túc số thực tế (>= 2/3 thành viên chính thức có quyền biểu quyết có mặt)
        $quorum = $meeting ? $meeting->calculateQuorum() : [
            'present_count' => 0,
            'total_count' => 0,
            'required_count' => 0,
            'percent' => 0.0,
            'is_valid' => false,
        ];

        // Kiểm tra quyền quyết định khi hòa phiếu: thuộc về người tạo/mở cổng biểu quyết (CHAIR/SECRETARY), tuyệt đối chặn ADMIN
        $canDecideTie = $vote->canUserDecideTie($user);

        return view('pages.bieuquyet.chitiet', compact(
            'vote',
            'meeting',
            'votingType',
            'passThreshold',
            'voteStats',
            'quorum',
            'canVoteDirect',
            'hasVotedDirect',
            'directChoice',
            'validDelegations',
            'officialMembers',
            'canDecideTie',
            'role',
            'meetingDocs'
        ));
    }

    /**
     * Mở cổng biểu quyết (POST /votes/{id}/open — Chỉ dành cho Chủ tịch và Thư ký HĐT; chặn ADMIN).
     * Công dụng: Đổi trạng thái sang 'Đang mở biểu quyết', ghi nhận ThoiGianMo và lưu JSON người mở cổng
     * (`opened_by_user_id`, `opened_by_name`) vào cột GhiChu để phân quyền người chốt hòa phiếu nếu có.
     */
    public function open(int|string $id): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('mở cổng biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop.thamDu.thanhVienHdt')->findOrFail($id);

        // Chốt chặn phiên họp đã kết thúc/hủy: không được mở cổng biểu quyết nữa
        $meeting = $vote->chuongTrinhHop?->phienHop;
        if (! $meeting || $meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể mở cổng biểu quyết.');
        }

        // Chốt chặn túc số phiên họp: phải có >= 2/3 thành viên chính thức có quyền biểu quyết có mặt mới được mở cổng biểu quyết
        $quorum = $meeting->calculateQuorum();
        if (! $quorum || ! $quorum['is_valid']) {
            $present = $quorum['present_count'] ?? 0;
            $total = $quorum['total_count'] ?? 0;
            $required = $quorum['required_count'] ?? 0;
            $percent = $quorum['percent'] ?? 0;
            $quorumMsg = $total > 0
                ? "Không đủ túc số để mở cổng biểu quyết: Hiện có {$present}/{$total} ({$percent}%) thành viên chính thức có quyền biểu quyết có mặt. Quy chế yêu cầu tối thiểu 2/3 ({$required}/{$total} thành viên)."
                : 'Không thể mở cổng biểu quyết: Phiên họp chưa có danh sách thành viên chính thức có quyền biểu quyết được điểm danh.';

            return back()->with('error', $quorumMsg);
        }

        $user = Auth::user();
        $meta = $vote->decodeMeta();
        $meta['opened_by_user_id'] = $user?->MaNguoiDung;
        $meta['opened_by_name'] = $user?->HoTen ?? 'Người mở cổng biểu quyết';
        unset($meta['tie_decision'], $meta['decided_by_user_id'], $meta['decided_by_name'], $meta['decided_at']);

        $vote->update([
            'TrangThai' => 'Đang mở biểu quyết',
            'ThoiGianMo' => now(),
            'KetQua' => null,
            'GhiChu' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);

        $msg = 'Đã mở cổng biểu quyết thành công. Các thành viên có mặt có thể tiến hành bỏ phiếu.';
        if (str_contains((string) url()->previous(), '/meetings/') && $vote->chuongTrinhHop?->MaPhienHop) {
            return redirect()->route('meetings.show', ['id' => $vote->chuongTrinhHop->MaPhienHop, 'tab' => 'voting'])->with('success', $msg);
        }

        return back()->with('success', $msg);
    }

    /**
     * Đóng cổng biểu quyết và tính toán kết quả tự động (POST /votes/{id}/close - BR-09).
     * Công dụng: Gọi `calculateStats()` tính % tán thành trên số đại biểu có mặt.
     * Nếu hòa phiếu (Tán thành == Không tán thành > 0), chuyển trạng thái KetQua sang 'Chờ quyết định'
     * để người đã mở cổng biểu quyết trực tiếp phân định.
     */
    public function close(int|string $id): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('đóng cổng biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with(['chuongTrinhHop.phienHop.thamDu.thanhVienHdt', 'ketQuaBieuQuyet'])->findOrFail($id);
        $stats = $vote->calculateStats();
        $passThreshold = $stats['pass_threshold'];
        $agreePercent = $stats['agree_percent'];

        if ($stats['is_tied'] && $stats['tie_decision'] === null) {
            $vote->update([
                'TrangThai' => 'Đã đóng',
                'ThoiGianDong' => now(),
                'KetQua' => 'Chờ quyết định',
            ]);

            $openerName = $stats['opened_by_name'] ?? 'người mở cổng biểu quyết';
            $tieMsg = "Đã đóng cổng biểu quyết! Số phiếu Tán thành ({$stats['agree']}) và Không tán thành ({$stats['disagree']}) đang bằng nhau. Kết quả cuối cùng sẽ do {$openerName} (người mở cổng biểu quyết) quyết định.";

            if (str_contains((string) url()->previous(), '/meetings/') && $vote->chuongTrinhHop?->MaPhienHop) {
                return redirect()->route('meetings.show', ['id' => $vote->chuongTrinhHop->MaPhienHop, 'tab' => 'voting'])->with('warning', $tieMsg);
            }

            return back()->with('warning', $tieMsg);
        }

        $resultVietnamese = $stats['is_passed'] ? 'Đã thông qua' : 'Không thông qua';

        $vote->update([
            'TrangThai' => 'Đã đóng',
            'ThoiGianDong' => now(),
            'KetQua' => $resultVietnamese,
        ]);

        $closeMsg = "Đã kết thúc biểu quyết! Kết quả: {$resultVietnamese} (Tỷ lệ tán thành: {$agreePercent}% - Ngưỡng yêu cầu: {$passThreshold}%).";
        if (str_contains((string) url()->previous(), '/meetings/') && $vote->chuongTrinhHop?->MaPhienHop) {
            return redirect()->route('meetings.show', ['id' => $vote->chuongTrinhHop->MaPhienHop, 'tab' => 'voting'])->with('success', $closeMsg);
        }

        return back()->with('success', $closeMsg);
    }

    /**
     * Chốt kết quả cuối cùng trong trường hợp hòa phiếu (tỷ lệ Tán thành == Không tán thành)
     * Quyền thuộc về người đã mở cổng biểu quyết.
     */
    public function decideTie(Request $request, int|string $id): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:PASSED,REJECTED'],
        ]);

        $vote = NoiDungBieuQuyet::with(['chuongTrinhHop.phienHop.thamDu.thanhVienHdt', 'ketQuaBieuQuyet'])->findOrFail($id);
        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        $isClosed = in_array($vote->TrangThai, ['CLOSED', 'Đã đóng']) || in_array($rawStatus, ['CLOSED', 'ĐÃ ĐÓNG']);

        if (! $isClosed) {
            return back()->with('error', 'Vui lòng đóng cổng biểu quyết trước khi đưa ra quyết định hòa phiếu.');
        }

        $stats = $vote->calculateStats();
        if (! $stats['is_tied']) {
            return back()->with('error', 'Nội dung biểu quyết này không ở trạng thái hòa phiếu.');
        }

        $user = Auth::user();
        $role = RolePermissions::currentRole();

        if ($role === 'ADMIN') {
            return back()->with('error', 'Tài khoản Quản trị hệ thống (ADMIN) không được phép quyết định thông qua hay không thông qua khi hòa phiếu. Quyền này thuộc về người tạo/mở cổng biểu quyết (Chủ tịch hoặc Thư ký HĐT).');
        }

        if (! $vote->canUserDecideTie($user)) {
            $openerName = $stats['opened_by_name'] ?? ($stats['created_by_name'] ?? 'người tạo/mở cổng biểu quyết');
            return back()->with('error', "Chỉ người đã tạo/mở cổng biểu quyết ({$openerName}) mới có quyền quyết định kết quả thông qua hay không thông qua khi tỷ lệ phiếu bằng nhau.");
        }

        $meta = $vote->decodeMeta();
        $meta['tie_decision'] = $validated['decision'];
        $meta['decided_by_user_id'] = $user?->MaNguoiDung;
        $meta['decided_by_name'] = $user?->HoTen ?? ($stats['opened_by_name'] ?? 'Người mở cổng biểu quyết');
        $meta['decided_at'] = now()->format('H:i d/m/Y');

        $resultVietnamese = $validated['decision'] === 'PASSED' ? 'Đã thông qua' : 'Không thông qua';

        $vote->update([
            'KetQua' => $resultVietnamese,
            'GhiChu' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);

        return back()->with('success', "Đã ghi nhận quyết định của người mở cổng biểu quyết: {$resultVietnamese} (Hòa phiếu {$stats['agree']} - {$stats['disagree']}).");
    }

    /**
     * Ẩn nội dung biểu quyết (Soft Delete - Không xóa cứng khỏi CSDL)
     */
    public function destroy(int|string $id): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('ẩn nội dung biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->findOrFail($id);
        if ($vote->chuongTrinhHop?->phienHop?->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể gỡ tài liệu biểu quyết.');
        }
        $vote->update(['TrangThai' => 'Đã ẩn']);
        $vote->delete();

        return redirect()->route('votes.index')
            ->with('success', 'Đã ẩn nội dung biểu quyết #' . $id . ' khỏi giao diện (Soft Delete).');
    }

    /**
     * Gửi phiếu biểu quyết (POST /votes/{id}/vote - Hỗ trợ bỏ phiếu trực tiếp & ủy quyền BR-04, BR-09, BR-11).
     * Các chốt chặn bảo mật:
     * 1) Cổng biểu quyết phải đang mở; 2) User thuộc `thanh_vien_hdt` và `CoQuyenBieuQuyet = true` (BR-07);
     * 3) Đã điểm danh Có mặt (`ThamDu`) tại đúng phiên họp; 4) Chống bỏ trùng bằng `whereNull('MaUyQuyen')` (phiếu trực tiếp)
     * hoặc kiểm tra giấy ủy quyền hợp lệ chưa sử dụng (phiếu thay).
     */
    public function vote(Request $request, int|string $id): RedirectResponse
    {
        $user = Auth::user();
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->findOrFail($id);

        // 1. Kiểm tra trạng thái mở
        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        if (! in_array($rawStatus, ['OPENING', 'ĐANG MỞ', 'ĐANG MỞ BIỂU QUYẾT']) && ! in_array($vote->TrangThai, ['OPENING', 'Đang mở', 'Đang mở biểu quyết'])) {
            return back()->with('error', 'Biểu quyết này hiện không ở trạng thái mở để nhận phiếu.');
        }

        $validated = $request->validate([
            'choice' => ['required', 'string', 'in:VOTE_FOR,VOTE_AGAINST,VOTE_ABSTAIN,Tán thành,Không tán thành,Không có ý kiến'],
            'authorization_id' => ['nullable', 'integer', 'exists:uy_quyen_bieu_quyet,MaUyQuyen'],
        ], [
            'choice.required' => 'Vui lòng chọn phương án biểu quyết.',
        ]);

        // Chuẩn hóa lựa chọn tiếng Việt thống nhất
        $choiceNormalized = match ($validated['choice']) {
            'VOTE_FOR', 'Tán thành' => 'Tán thành',
            'VOTE_AGAINST', 'Không tán thành' => 'Không tán thành',
            default => 'Không có ý kiến',
        };

        // 2. Kiểm tra thành viên HĐT chính thức
        $member = ThanhVienHdt::where('MaNguoiDung', $user?->MaNguoiDung)->first();
        if (! $member) {
            return back()->with('error', 'Chỉ thành viên chính thức của Hội đồng trường mới có quyền bỏ phiếu.');
        }

        if (isset($member->CoQuyenBieuQuyet) && ! $member->CoQuyenBieuQuyet) {
            return back()->with('error', 'Thành viên này không có quyền biểu quyết theo quy chế hoạt động (BR-07).');
        }

        $meeting = $vote->chuongTrinhHop?->phienHop;
        if (! $meeting) {
            return back()->with('error', 'Không tìm thấy phiên họp liên kết.');
        }
        if ($meeting->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể thực hiện biểu quyết.');
        }

        $attendance = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)
            ->where('MaThanhVien', $member->MaThanhVien)
            ->first();

        if (! $attendance || ! in_array($attendance->TrangThaiThamDu, ['PRESENT', 'Có mặt'])) {
            return back()->with('error', 'Bạn chưa được xác nhận có mặt tại phiên họp nên không thể thực hiện biểu quyết.');
        }

        $authId = $validated['authorization_id'] ?? null;

        // 3. Phân nhánh xử lý: Bỏ phiếu theo ủy quyền hay Bỏ phiếu trực tiếp
        if ($authId) {
            // [BR-04] Bỏ phiếu theo ủy quyền
            $auth = UyQuyenBieuQuyet::with('thanhVienUyQuyen.nguoiDung')->findOrFail($authId);

            if ($auth->MaPhienHop != $meeting->MaPhienHop || $auth->MaThanhVienNhanUyQuyen != $member->MaThanhVien) {
                return back()->with('error', 'Giấy ủy quyền này không hợp lệ hoặc bạn không phải người nhận ủy quyền.');
            }

            if (! in_array($auth->TrangThai, ['Hợp lệ', 'ACTIVE'])) {
                return back()->with('error', 'Giấy ủy quyền này chưa được duyệt hoặc đã hết hiệu lực.');
            }

            // Chống bỏ phiếu 2 lần cho cùng một giấy ủy quyền
            $existingProxyVote = KetQuaBieuQuyet::where('MaNoiDung', $id)
                ->where('MaUyQuyen', $authId)
                ->first();

            if ($existingProxyVote) {
                return back()->with('warning', 'Văn bản ủy quyền này đã được thực hiện bỏ phiếu trước đó.');
            }

            KetQuaBieuQuyet::create([
                'LuaChon' => $choiceNormalized,
                'ThoiDiem' => now(),
                'MaNoiDung' => $id,
                'MaThamDu' => $attendance->MaThamDu,
                'MaUyQuyen' => $authId, // [BR-11] Ghi nhận khi bỏ phiếu theo ủy quyền
            ]);

            $authorizerName = $auth->thanhVienUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên ủy quyền';
            return back()->with('success', "Đã ghi nhận phiếu biểu quyết theo ủy quyền của [{$authorizerName}] thành công.");
        } else {
            // Bỏ phiếu trực tiếp cho chính mình (Single Vote Constraint)
            $existingDirectVote = KetQuaBieuQuyet::where('MaNoiDung', $id)
                ->where('MaThamDu', $attendance->MaThamDu)
                ->whereNull('MaUyQuyen')
                ->first();

            if ($existingDirectVote) {
                return back()->with('warning', 'Bạn đã bỏ phiếu trực tiếp cho nội dung này rồi (Mỗi thành viên chỉ được bỏ phiếu 1 lần).');
            }

            KetQuaBieuQuyet::create([
                'LuaChon' => $choiceNormalized,
                'ThoiDiem' => now(),
                'MaNoiDung' => $id,
                'MaThamDu' => $attendance->MaThamDu,
                'MaUyQuyen' => null, // [BR-11] Bắt buộc NULL khi bỏ phiếu trực tiếp
            ]);

            return back()->with('success', 'Đã ghi nhận phiếu biểu quyết của bạn thành công (Bảo mật tuyệt đối danh tính theo BR-09).');
        }
    }

    /**
     * Đăng ký văn bản ủy quyền biểu quyết mới (BR-04)
     */
    public function storeDelegation(Request $request): RedirectResponse
    {
        $role = RolePermissions::currentRole();
        if (! in_array($role, ['CHAIR', 'SECRETARY', 'MEMBER'], true)) {
            return back()->with('error', 'Chỉ Thành viên, Thư ký hoặc Chủ tịch Hội đồng trường mới có quyền lập văn bản ủy quyền biểu quyết.');
        }

        $validated = $request->validate([
            'MaPhienHop' => ['required', 'integer', 'exists:phien_hop,MaPhienHop'],
            'MaThanhVienUyQuyen' => ['required', 'integer', 'exists:thanh_vien_hdt,MaThanhVien'],
            'MaThanhVienNhanUyQuyen' => ['required', 'integer', 'exists:thanh_vien_hdt,MaThanhVien', 'different:MaThanhVienUyQuyen'],
            'PhamViUyQuyen' => ['required', 'string', 'max:255'],
            'NgayUyQuyen' => ['required', 'date'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
        ], [
            'MaThanhVienNhanUyQuyen.different' => 'Người nhận ủy quyền không được trùng với người ủy quyền.',
            'PhamViUyQuyen.required' => 'Vui lòng nhập phạm vi ủy quyền.',
            'NgayUyQuyen.required' => 'Vui lòng chọn ngày lập văn bản ủy quyền.',
        ]);

        $meeting = PhienHop::findOrFail($validated['MaPhienHop']);
        if ($meeting->isClosedOrCancelled()) {
            return back()->withInput()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể đăng ký ủy quyền biểu quyết.');
        }

        $taiLieuPath = null;
        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $fileName = 'uy_quyen_' . time() . '.' . $uploaded->getClientOriginalExtension();
            $path = $uploaded->storeAs('documents/delegations', $fileName, 'public');
            $taiLieuPath = '/storage/' . $path;
        }

        UyQuyenBieuQuyet::create([
            'NgayUyQuyen' => $validated['NgayUyQuyen'],
            'PhamViUyQuyen' => $validated['PhamViUyQuyen'],
            'TaiLieuUyQuyen' => $taiLieuPath ?? 'Văn bản ủy quyền tại chỗ',
            'TrangThai' => 'Hợp lệ',
            'MaPhienHop' => $validated['MaPhienHop'],
            'MaThanhVienUyQuyen' => $validated['MaThanhVienUyQuyen'],
            'MaThanhVienNhanUyQuyen' => $validated['MaThanhVienNhanUyQuyen'],
        ]);

        return back()->with('success', 'Tiếp nhận văn bản ủy quyền biểu quyết thành công (Tuân thủ BR-04).');
    }

    /**
     * Đính kèm một hoặc nhiều tài liệu phục vụ nội dung biểu quyết (POST /votes/{id}/documents).
     */
    public function attachDocument(Request $request, int|string $id): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('đính kèm tài liệu biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->findOrFail($id);
        if ($vote->chuongTrinhHop?->phienHop?->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể đính kèm thêm tài liệu biểu quyết.');
        }

        $validated = $request->validate([
            'file' => ['required_without_all:files,meeting_doc_ids', 'nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg'],
            'meeting_doc_ids' => ['nullable', 'array'],
            'meeting_doc_ids.*' => ['integer', 'exists:tai_lieu,MaTaiLieu'],
            'LoaiTaiLieu' => ['nullable', 'string', 'max:100'],
        ], [
            'file.required_without_all' => 'Vui lòng chọn tài liệu thuộc phiên họp hoặc tải lên ít nhất một tập tin.',
            'files.*.mimes' => 'Chỉ chấp nhận tệp định dạng PDF, Word, Excel, PowerPoint hoặc ảnh (.png, .jpg).',
        ]);

        $meetingId = (int) ($vote->chuongTrinhHop?->MaPhienHop ?? 0);
        if ($meetingId > 0 && ($docScopeError = $this->validateMeetingScopedDocIds($meetingId, (array) ($validated['meeting_doc_ids'] ?? [])))) {
            return back()->withInput()->withErrors(['meeting_doc_ids' => $docScopeError])->with('error', $docScopeError);
        }

        $voteDocQuery = TaiLieu::whereHas('bieuQuyet', fn ($q) => $q->where('noi_dung_bieu_quyet.MaNoiDung', $vote->MaNoiDung));
        $incomingFiles = array_merge(
            $request->hasFile('file') ? [$request->file('file')] : [],
            $request->hasFile('files') ? (array) $request->file('files') : []
        );

        foreach ($incomingFiles as $incoming) {
            if ($incoming instanceof UploadedFile) {
                $docName = trim($incoming->getClientOriginalName());
                if (DuplicateNameChecker::exists($voteDocQuery, 'TenTaiLieu', $docName)) {
                    $msg = "Tài liệu có tên \"{$docName}\" đã tồn tại trong nội dung biểu quyết này.";
                    return back()->with('error', $msg)->withErrors(['files' => $msg]);
                }
            }
        }

        $docType = trim((string) $request->input('LoaiTaiLieu')) ?: 'Tài liệu biểu quyết';
        $attachedCount = DB::transaction(function () use ($vote, $request, $docType, $validated, $meetingId) {
            $linkedExisting = $this->attachExistingMeetingDocuments($vote, (array) ($validated['meeting_doc_ids'] ?? []));
            $uploadedNew = $this->storeAndAttachVoteDocuments($vote, $request, $docType, $meetingId > 0 ? $meetingId : null);

            return $linkedExisting + $uploadedNew;
        });

        if ($attachedCount === 0) {
            return back()->with('error', 'Không có tệp hợp lệ nào được tải lên.');
        }

        return back()->with('success', "Đã đính kèm thành công {$attachedCount} tài liệu cho nội dung biểu quyết!");
    }

    /**
     * Gỡ tài liệu đính kèm khỏi nội dung biểu quyết (DELETE /votes/{id}/documents/{docId}).
     */
    public function detachDocument(int|string $id, int|string $docId): RedirectResponse
    {
        if ($deny = $this->denyIfNotModerator('gỡ tài liệu biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->findOrFail($id);
        if ($vote->chuongTrinhHop?->phienHop?->isClosedOrCancelled()) {
            return back()->with('error', 'Phiên họp đã kết thúc hoặc đã hủy, không thể gỡ tài liệu biểu quyết.');
        }

        DB::transaction(function () use ($vote, $docId) {
            $vote->taiLieu()->detach($docId);

            $stillReferenced = DB::table('tai_lieu_bieu_quyet')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_nghi_quyet')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_phien_hop')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_ho_so')->where('MaTaiLieu', $docId)->exists()
                || DB::table('tai_lieu_bao_cao')->where('MaTaiLieu', $docId)->exists();

            if (! $stillReferenced) {
                TaiLieu::where('MaTaiLieu', $docId)->delete();
            }
        });

        return back()->with('success', 'Đã gỡ tài liệu khỏi nội dung biểu quyết.');
    }

    /**
     * Kiểm tra danh sách MaTaiLieu chọn gắn vào Biểu quyết phải thuộc đúng Phiên họp của chương trình họp đó (`tai_lieu_phien_hop`).
     */
    private function validateMeetingScopedDocIds(int $meetingId, array $docIds): ?string
    {
        $requestedIds = collect($docIds)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->values();
        if ($requestedIds->isEmpty()) {
            return null;
        }

        $allowedIds = DB::table('tai_lieu_phien_hop')
            ->where('MaPhienHop', $meetingId)
            ->pluck('MaTaiLieu')
            ->map(fn ($v) => (int) $v);

        if ($requestedIds->diff($allowedIds)->isNotEmpty()) {
            return 'Chỉ được đính kèm các tài liệu thuộc đúng Phiên họp của nội dung chương trình này.';
        }

        return null;
    }

    /**
     * Gắn các tài liệu có sẵn của Phiên họp vào bảng trung gian `tai_lieu_bieu_quyet`.
     */
    private function attachExistingMeetingDocuments(NoiDungBieuQuyet $vote, array $docIds): int
    {
        $ids = collect($docIds)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->values();
        $count = 0;
        foreach ($ids as $docId) {
            $inserted = DB::table('tai_lieu_bieu_quyet')->insertOrIgnore([
                'MaTaiLieu' => $docId,
                'MaNoiDung' => $vote->MaNoiDung,
            ]);
            $count += (int) $inserted;
        }

        return $count;
    }

    /**
     * Lưu và gắn một hoặc nhiều tệp tài liệu vào bảng trung gian `tai_lieu_bieu_quyet` (đồng thời gắn vào `tai_lieu_phien_hop` của phiên họp đó).
     */
    private function storeAndAttachVoteDocuments(
        NoiDungBieuQuyet $vote,
        Request $request,
        string $docType = 'Tài liệu biểu quyết',
        ?int $meetingId = null
    ): int
    {
        $uploadedFiles = [];
        if ($request->hasFile('file') && $request->file('file') instanceof UploadedFile) {
            $uploadedFiles[] = $request->file('file');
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
            $fileName = 'BQ_' . $vote->MaNoiDung . '_' . time() . '_' . ($idx + 1) . '_' . $safeName;
            $path = $file->storeAs('documents/votes', $fileName, 'public');

            $taiLieu = TaiLieu::create([
                'TenTaiLieu' => $file->getClientOriginalName(),
                'LoaiTaiLieu' => $docType,
                'DuongDan' => '/storage/' . $path,
                'DinhDang' => strtolower($file->getClientOriginalExtension()),
                'DungLuong' => $file->getSize(),
                'NgayTaiLen' => now(),
                'MaNguoiDung' => Auth::id() ?? 1,
            ]);

            DB::table('tai_lieu_bieu_quyet')->insertOrIgnore([
                'MaTaiLieu' => $taiLieu->MaTaiLieu,
                'MaNoiDung' => $vote->MaNoiDung,
            ]);

            if ($meetingId) {
                DB::table('tai_lieu_phien_hop')->insertOrIgnore([
                    'MaTaiLieu' => $taiLieu->MaTaiLieu,
                    'MaPhienHop' => $meetingId,
                ]);
            }
            $count++;
        }

        return $count;
    }
}
