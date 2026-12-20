<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChuongTrinhHop;
use App\Models\KetQuaBieuQuyet;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\UyQuyenBieuQuyet;
use App\Support\SearchCodeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API Controller Biểu quyết & Ủy quyền (`/api/v1/meetings/{id}/votings`, `/api/v1/votings/*`).
 * Công dụng: Phục vụ bỏ phiếu kín (BR-09), kiểm tra điểm danh có mặt + quyền biểu quyết (BR-07), và giấy ủy quyền (BR-04, BR-11) qua JSON API.
 */
class BieuQuyetController extends Controller
{
    /**
     * Chặn thao tác điều hành biểu quyết nếu không phải CHAIR hoặc SECRETARY (luôn chặn ADMIN).
     */
    private function denyIfNotModerator(?object $user, string $actionLabel): ?JsonResponse
    {
        $role = strtoupper(trim((string) ($user?->role ?? '')));
        if (NoiDungBieuQuyet::isModeratorRole($role)) {
            return null;
        }

        $msg = $role === 'ADMIN'
            ? "Tài khoản Quản trị hệ thống (ADMIN) không có quyền {$actionLabel}. Quyền này thuộc về Chủ tịch hoặc Thư ký Hội đồng trường."
            : "Bạn không có thẩm quyền {$actionLabel}.";

        return response()->json([
            'success' => false,
            'message' => $msg,
            'data' => null,
            'errors' => null,
        ], 403);
    }

    /**
     * Danh sách các nội dung biểu quyết của phiên họp
     * GET /api/v1/meetings/{meetingId}/votings
     */
    public function index(Request $request, int|string $meetingId): JsonResponse
    {
        $meeting = PhienHop::find($meetingId);
        if (! $meeting) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy phiên họp.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $agendaIds = ChuongTrinhHop::where('MaPhienHop', $meetingId)->pluck('MaChuongTrinh');

        $votingsQuery = NoiDungBieuQuyet::with(['chuongTrinhHop', 'ketQuaBieuQuyet'])
            ->whereIn('MaChuongTrinh', $agendaIds);

        if ($search = trim((string) $request->query('search'))) {
            $votingId = SearchCodeHelper::extractNumericId($search, ['bq']);

            $votingsQuery->where(function ($q) use ($search, $votingId) {
                $q->where('NoiDung', 'like', "%{$search}%");

                if ($votingId !== null) {
                    $q->orWhere('MaNoiDung', $votingId);
                }
            });
        }

        $votings = $votingsQuery
            ->orderBy('MaNoiDung', 'asc')
            ->get();

        $currentUser = $request->user();
        $items = $votings->map(fn (NoiDungBieuQuyet $vote) => $this->formatVotingSummary($vote, $meetingId, $currentUser));

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách nội dung biểu quyết thành công.',
            'data' => $items,
            'errors' => null,
        ]);
    }

    /**
     * Tạo nội dung biểu quyết mới cho mục chương trình
     * POST /api/v1/meetings/{meetingId}/votings
     */
    public function store(Request $request, int|string $meetingId): JsonResponse
    {
        $user = $request->user();
        if ($deny = $this->denyIfNotModerator($user, 'tạo nội dung biểu quyết')) {
            return $deny;
        }

        $validated = $request->validate([
            'agenda_id' => ['required', 'integer', 'exists:chuong_trinh_hop,MaChuongTrinh'],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'voting_type' => ['nullable', 'string', 'in:OPEN,SECRET'],
            'pass_threshold' => ['nullable', 'integer', 'min:50', 'max:100'],
            'notes' => ['nullable', 'string'],
        ], [
            'agenda_id.required' => 'Vui lòng chọn mục chương trình họp liên kết.',
            'title.required' => 'Vui lòng nhập nội dung biểu quyết.',
        ]);

        $agenda = ChuongTrinhHop::with('phienHop')->findOrFail($validated['agenda_id']);
        if (! $agenda->phienHop || $agenda->phienHop->isClosedOrCancelled()) {
            $closedMsg = 'Phiên họp đã kết thúc hoặc đã hủy, không thể tạo thêm nội dung biểu quyết.';
            return response()->json([
                'success' => false,
                'message' => $closedMsg,
                'data' => null,
                'errors' => ['agenda_id' => [$closedMsg]],
            ], 422);
        }

        $trimmedTitle = trim($validated['title']);
        if (\App\Support\DuplicateNameChecker::exists(NoiDungBieuQuyet::query(), 'NoiDung', $trimmedTitle)) {
            \App\Support\DuplicateNameChecker::failApi(
                'title',
                "Nội dung biểu quyết \"{$trimmedTitle}\" đã tồn tại trong hệ thống."
            );
        }

        $votingType = $validated['voting_type'] ?? 'SECRET';
        $passThreshold = $validated['pass_threshold'] ?? 50;

        $vote = NoiDungBieuQuyet::create([
            'NoiDung' => $trimmedTitle,
            'ThoiGianMo' => null,
            'ThoiGianDong' => now()->addMinutes(30),
            'TrangThai' => 'PENDING',
            'KetQua' => 'PENDING',
            'GhiChu' => json_encode([
                'voting_type' => $votingType,
                'pass_threshold' => $passThreshold,
                'user_notes' => $validated['notes'] ?? null,
                'created_by_user_id' => $user?->MaNguoiDung,
                'created_by_name' => $user?->HoTen ?? 'Người tạo biểu quyết',
            ], JSON_UNESCAPED_UNICODE),
            'MaChuongTrinh' => $validated['agenda_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tạo nội dung biểu quyết thành công.',
            'data' => $this->formatVotingSummary($vote, $meetingId, $user),
            'errors' => null,
        ], 201);
    }

    /**
     * Chi tiết nội dung biểu quyết, trạng thái bỏ phiếu của cử tri và các ủy quyền
     * GET /api/v1/votings/{id}
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        $vote = NoiDungBieuQuyet::with([
            'chuongTrinhHop.phienHop',
            'ketQuaBieuQuyet.thamDu.thanhVienHdt.nguoiDung',
            'ketQuaBieuQuyet.uyQuyenBieuQuyet.thanhVienUyQuyen.nguoiDung',
        ])->find($id);

        if (! $vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $phienHop = $vote->chuongTrinhHop?->phienHop;
        $meetingId = $phienHop?->MaPhienHop ?? 1;

        // 1. Kiểm tra quyền biểu quyết của chính user hiện tại
        $canVote = false;
        $hasVoted = false;
        $userChoice = null;
        $delegations = [];

        $thanhVien = ThanhVienHdt::where('MaNguoiDung', $user->MaNguoiDung)->first();
        if ($thanhVien && $phienHop) {
            $thamDu = ThamDu::where('MaPhienHop', $phienHop->MaPhienHop)
                ->where('MaThanhVien', $thanhVien->MaThanhVien)
                ->first();

            if ($thamDu && in_array($thamDu->TrangThaiThamDu, ['PRESENT', 'Có mặt']) && ($thanhVien->CoQuyenBieuQuyet ?? true)) {
                $canVote = true;

                // Kiểm tra lá phiếu trực tiếp của chính mình (MaUyQuyen = null)
                $daBoPhieu = KetQuaBieuQuyet::where('MaNoiDung', $id)
                    ->where('MaThamDu', $thamDu->MaThamDu)
                    ->whereNull('MaUyQuyen')
                    ->first();

                if ($daBoPhieu) {
                    $hasVoted = true;
                    $userChoice = in_array($daBoPhieu->LuaChon, ['VOTE_FOR', 'Tán thành']) ? 'VOTE_FOR' : (in_array($daBoPhieu->LuaChon, ['VOTE_AGAINST', 'Không tán thành']) ? 'VOTE_AGAINST' : 'VOTE_ABSTAIN');
                }

                // 2. Kiểm tra các quyền ủy quyền mà thành viên này được nhận
                $validAuthorizations = UyQuyenBieuQuyet::with('thanhVienUyQuyen.nguoiDung')
                    ->where('MaPhienHop', $phienHop->MaPhienHop)
                    ->where('MaThanhVienNhanUyQuyen', $thanhVien->MaThanhVien)
                    ->whereIn('TrangThai', ['Hợp lệ', 'ACTIVE'])
                    ->get();

                foreach ($validAuthorizations as $auth) {
                    $proxyVote = KetQuaBieuQuyet::where('MaNoiDung', $id)
                        ->where('MaUyQuyen', $auth->MaUyQuyen)
                        ->first();

                    $delegations[] = [
                        'authorization_id' => (int) $auth->MaUyQuyen,
                        'principal_id' => (int) $auth->MaThanhVienUyQuyen,
                        'principal_name' => $auth->thanhVienUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên ủy quyền',
                        'scope' => $auth->PhamViUyQuyen,
                        'document' => $auth->TaiLieuUyQuyen,
                        'has_voted' => (bool) $proxyVote,
                        'choice' => $proxyVote ? (in_array($proxyVote->LuaChon, ['VOTE_FOR', 'Tán thành']) ? 'VOTE_FOR' : (in_array($proxyVote->LuaChon, ['VOTE_AGAINST', 'Không tán thành']) ? 'VOTE_AGAINST' : 'VOTE_ABSTAIN')) : null,
                    ];
                }
            }
        }

        $formatted = $this->formatVotingSummary($vote, $meetingId, $user);
        $isMeetingClosed = (bool) ($phienHop && $phienHop->isClosedOrCancelled());
        $formatted['is_meeting_closed'] = $isMeetingClosed;
        $formatted['can_vote'] = $isMeetingClosed ? false : $canVote;
        $formatted['has_voted'] = $hasVoted;
        $formatted['user_choice'] = $userChoice;
        $formatted['delegations'] = $delegations;

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết biểu quyết thành công.',
            'data' => $formatted,
            'errors' => null,
        ]);
    }

    /**
     * Mở biểu quyết
     * POST /api/v1/votings/{id}/open
     */
    public function open(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if ($deny = $this->denyIfNotModerator($user, 'mở cổng biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop.thamDu.thanhVienHdt')->find($id);
        if (! $vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $meeting = $vote->chuongTrinhHop?->phienHop;
        if (! $meeting || $meeting->isClosedOrCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Phiên họp đã kết thúc hoặc đã hủy, không thể mở cổng biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        // Chốt chặn túc số >= 2/3 thành viên chính thức có quyền biểu quyết có mặt
        $quorum = $meeting->calculateQuorum();
        if (! $quorum || ! $quorum['is_valid']) {
            $present = $quorum['present_count'] ?? 0;
            $total = $quorum['total_count'] ?? 0;
            $required = $quorum['required_count'] ?? 0;
            $percent = $quorum['percent'] ?? 0;
            $quorumMsg = $total > 0
                ? "Không đủ túc số để mở cổng biểu quyết: Hiện có {$present}/{$total} ({$percent}%) thành viên chính thức có quyền biểu quyết có mặt. Quy chế yêu cầu tối thiểu 2/3 ({$required}/{$total} thành viên)."
                : 'Không thể mở cổng biểu quyết: Phiên họp chưa có danh sách thành viên chính thức có quyền biểu quyết được điểm danh.';

            return response()->json([
                'success' => false,
                'message' => $quorumMsg,
                'data' => ['quorum' => $quorum],
                'errors' => ['quorum' => [$quorumMsg]],
            ], 422);
        }

        $meta = $vote->decodeMeta();
        $meta['opened_by_user_id'] = $user?->MaNguoiDung;
        $meta['opened_by_name'] = $user?->HoTen ?? 'Người mở cổng biểu quyết';
        unset($meta['tie_decision'], $meta['decided_by_user_id'], $meta['decided_by_name'], $meta['decided_at']);

        $vote->update([
            'TrangThai' => 'OPENING',
            'ThoiGianMo' => now(),
            'KetQua' => 'PENDING',
            'GhiChu' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã mở cổng biểu quyết thành công. Các thành viên có thể tiến hành bỏ phiếu.',
            'data' => $this->formatVotingSummary($vote->fresh(['chuongTrinhHop.phienHop', 'ketQuaBieuQuyet']), null, $user),
            'errors' => null,
        ]);
    }

    /**
     * Gửi phiếu biểu quyết (Hỗ trợ bỏ phiếu trực tiếp hoặc bỏ phiếu theo ủy quyền)
     * POST /api/v1/votings/{id}/vote
     */
    public function vote(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'choice' => ['required', 'string', 'in:VOTE_FOR,VOTE_AGAINST,VOTE_ABSTAIN,Tán thành,Không tán thành,Không có ý kiến,Không ý kiến'],
            'authorization_id' => ['nullable', 'integer', 'exists:uy_quyen_bieu_quyet,MaUyQuyen'],
        ], [
            'choice.required' => 'Vui lòng chọn phương án biểu quyết (Tán thành, Không tán thành, Không ý kiến).',
        ]);

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->find($id);
        if (! $vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        // 1. Kiểm tra trạng thái: Biểu quyết phải đang mở
        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        $isOpening = in_array($rawStatus, ['OPENING', 'ĐANG MỞ', 'ĐANG MỞ BIỂU QUYẾT'])
            || in_array($vote->TrangThai, ['OPENING', 'Đang mở', 'Đang mở biểu quyết'])
            || str_contains($rawStatus, 'OPEN')
            || str_contains($rawStatus, 'MỞ');

        if (! $isOpening) {
            return response()->json([
                'success' => false,
                'message' => 'Biểu quyết này hiện không ở trạng thái mở để nhận phiếu.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        // 2. RÀNG BUỘC CỨNG: Chỉ thành viên HĐT đã điểm danh có mặt (PRESENT) mới có quyền biểu quyết
        $thanhVien = ThanhVienHdt::where('MaNguoiDung', $user->MaNguoiDung)->first();
        if (! $thanhVien) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không phải là Thành viên chính thức của Hội đồng trường và không có quyền biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        // [BR-07] Kiểm tra quyền biểu quyết chính thức của thành viên HĐ trường (CoQuyenBieuQuyet)
        if (! ($thanhVien->CoQuyenBieuQuyet ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản thành viên này không có quyền tham gia biểu quyết theo quy chế (BR-07).',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $phienHop = $vote->chuongTrinhHop?->phienHop;
        if (! $phienHop) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thông tin phiên họp liên kết.',
                'data' => null,
                'errors' => null,
            ], 422);
        }
        if ($phienHop->isClosedOrCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Phiên họp đã kết thúc hoặc đã hủy, không thể thực hiện biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        $thamDu = ThamDu::where('MaPhienHop', $phienHop->MaPhienHop)
            ->where('MaThanhVien', $thanhVien->MaThanhVien)
            ->first();

        if (! $thamDu || ! in_array($thamDu->TrangThaiThamDu, ['PRESENT', 'Có mặt'])) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn chưa được xác nhận có mặt tại phiên họp nên không thể thực hiện biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $authId = $validated['authorization_id'] ?? null;

        // 3. XỬ LÝ THEO LOẠI BỎ PHIẾU (TRỰC TIẾP HOẶC ỦY QUYỀN)
        if ($authId) {
            // Trường hợp A: Bỏ phiếu theo ủy quyền của thành viên vắng mặt
            $auth = UyQuyenBieuQuyet::with('thanhVienUyQuyen.nguoiDung')->find($authId);

            if (! $auth || $auth->MaPhienHop != $phienHop->MaPhienHop || $auth->MaThanhVienNhanUyQuyen != $thanhVien->MaThanhVien) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giấy ủy quyền này không hợp lệ hoặc bạn không phải người được chỉ định nhận ủy quyền.',
                    'data' => null,
                    'errors' => null,
                ], 422);
            }

            if (! in_array($auth->TrangThai, ['Hợp lệ', 'ACTIVE'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giấy ủy quyền này chưa được duyệt hoặc đã hết hiệu lực.',
                    'data' => null,
                    'errors' => null,
                ], 422);
            }

            // Chống bỏ phiếu 2 lần cho cùng một giấy ủy quyền
            $existingProxyVote = KetQuaBieuQuyet::where('MaNoiDung', $id)
                ->where('MaUyQuyen', $authId)
                ->first();

            if ($existingProxyVote) {
                return response()->json([
                    'success' => false,
                    'message' => 'Giấy ủy quyền này đã được thực hiện bỏ phiếu cho nội dung này.',
                    'data' => null,
                    'errors' => null,
                ], 422);
            }

            // [BR-09] Ghi nhận phiếu theo ủy quyền: KET_QUA_BIEU_QUYET chỉ lưu 3 thuộc tính (MaKetQua, LuaChon, ThoiDiem) cùng FKs
            // [BR-11] MaUyQuyen được ghi nhận khi bỏ phiếu theo văn bản ủy quyền
            KetQuaBieuQuyet::create([
                'LuaChon' => $validated['choice'],
                'ThoiDiem' => now(),
                'MaNoiDung' => $id,
                'MaThamDu' => $thamDu->MaThamDu,
                'MaUyQuyen' => $authId,
            ]);

            $principalName = $auth->thanhVienUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên ủy quyền';

            return response()->json([
                'success' => true,
                'message' => "Đã ghi nhận phiếu biểu quyết theo ủy quyền của [{$principalName}] thành công.",
                'data' => [
                    'choice' => $validated['choice'],
                    'has_voted' => true,
                    'is_proxy' => true,
                    'authorization_id' => $authId,
                    'principal_name' => $principalName,
                ],
                'errors' => null,
            ]);
        } else {
            // Trường hợp B: Bỏ phiếu cho chính bản thân mình (Single Vote Constraint)
            $existingVote = KetQuaBieuQuyet::where('MaNoiDung', $id)
                ->where('MaThamDu', $thamDu->MaThamDu)
                ->whereNull('MaUyQuyen')
                ->first();

            if ($existingVote) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã gửi phiếu cho nội dung này. Mỗi thành viên chỉ được bỏ phiếu một lần.',
                    'data' => null,
                    'errors' => null,
                ], 422);
            }

            // [BR-09] Ghi nhận phiếu trực tiếp: KET_QUA_BIEU_QUYET chỉ lưu 3 thuộc tính chính (MaKetQua, LuaChon, ThoiDiem) cùng FKs
            // [BR-11] MaUyQuyen bắt buộc để NULL khi thành viên tự biểu quyết trực tiếp
            KetQuaBieuQuyet::create([
                'LuaChon' => $validated['choice'],
                'ThoiDiem' => now(),
                'MaNoiDung' => $id,
                'MaThamDu' => $thamDu->MaThamDu,
                'MaUyQuyen' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ghi nhận phiếu biểu quyết thành công.',
                'data' => [
                    'choice' => $validated['choice'],
                    'has_voted' => true,
                    'is_proxy' => false,
                ],
                'errors' => null,
            ]);
        }
    }

    /**
     * Đóng biểu quyết và tự động tổng hợp kết quả (PASSED / REJECTED)
     * POST /api/v1/votings/{id}/close
     */
    public function close(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if ($deny = $this->denyIfNotModerator($user, 'đóng cổng biểu quyết')) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::with(['chuongTrinhHop.phienHop', 'ketQuaBieuQuyet'])->find($id);
        if (! $vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $phienHop = $vote->chuongTrinhHop?->phienHop;
        $stats = $vote->calculateStats();
        if ($stats['is_tied'] && $stats['tie_decision'] === null) {
            $finalResult = 'TIE_PENDING';
            $resultMsg = 'HÒA PHIẾU - CHỜ NGƯỜI TẠO/MỞ CỔNG QUYẾT ĐỊNH';
        } else {
            $finalResult = $stats['is_passed'] ? 'PASSED' : 'REJECTED';
            $resultMsg = $finalResult === 'PASSED' ? 'THÔNG QUA' : 'KHÔNG THÔNG QUA';
        }

        $vote->update([
            'TrangThai' => 'CLOSED',
            'ThoiGianDong' => now(),
            'KetQua' => $finalResult,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã đóng biểu quyết. Kết quả: ' . $resultMsg,
            'data' => $this->formatVotingSummary($vote->fresh(['chuongTrinhHop.phienHop', 'ketQuaBieuQuyet']), $phienHop?->MaPhienHop ?? 1, $user),
            'errors' => null,
        ]);
    }

    /**
     * Chốt kết quả cuối cùng khi hòa phiếu (PASSED / REJECTED)
     * POST /api/v1/votings/{id}/decide-tie
     */
    public function decideTie(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        $role = strtoupper(trim((string) ($user?->role ?? '')));

        if ($role === 'ADMIN') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản Quản trị hệ thống (ADMIN) không được phép quyết định thông qua hay không thông qua khi hòa phiếu. Quyền này thuộc về người tạo/mở cổng biểu quyết (Chủ tịch hoặc Thư ký HĐT).',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:PASSED,REJECTED'],
        ]);

        $vote = NoiDungBieuQuyet::with(['chuongTrinhHop.phienHop.thamDu.thanhVienHdt', 'ketQuaBieuQuyet'])->find($id);
        if (! $vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        $isClosed = in_array($vote->TrangThai, ['CLOSED', 'Đã đóng']) || in_array($rawStatus, ['CLOSED', 'ĐÃ ĐÓNG']);
        if (! $isClosed) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đóng cổng biểu quyết trước khi đưa ra quyết định hòa phiếu.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        $stats = $vote->calculateStats();
        if (! $stats['is_tied']) {
            return response()->json([
                'success' => false,
                'message' => 'Nội dung biểu quyết này không ở trạng thái hòa phiếu.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        if (! $vote->canUserDecideTie($user)) {
            $openerName = $stats['opened_by_name'] ?? ($stats['created_by_name'] ?? 'người tạo/mở cổng biểu quyết');

            return response()->json([
                'success' => false,
                'message' => "Chỉ người đã tạo/mở cổng biểu quyết ({$openerName}) mới có quyền quyết định thông qua hay không thông qua khi hòa phiếu.",
                'data' => null,
                'errors' => null,
            ], 403);
        }

        $meta = $vote->decodeMeta();
        $meta['tie_decision'] = $validated['decision'];
        $meta['decided_by_user_id'] = $user?->MaNguoiDung;
        $meta['decided_by_name'] = $user?->HoTen ?? ($stats['opened_by_name'] ?? 'Người mở cổng biểu quyết');
        $meta['decided_at'] = now()->format('H:i d/m/Y');

        $vote->update([
            'KetQua' => $validated['decision'],
            'GhiChu' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);

        $phienHop = $vote->chuongTrinhHop?->phienHop;
        $label = $validated['decision'] === 'PASSED' ? 'ĐÃ THÔNG QUA' : 'KHÔNG THÔNG QUA';

        return response()->json([
            'success' => true,
            'message' => "Đã ghi nhận quyết định của người mở cổng biểu quyết: {$label}.",
            'data' => $this->formatVotingSummary($vote->fresh(['chuongTrinhHop.phienHop', 'ketQuaBieuQuyet']), $phienHop?->MaPhienHop ?? 1, $user),
            'errors' => null,
        ]);
    }

    /**
     * Danh sách giấy ủy quyền của phiên họp
     * GET /api/v1/meetings/{meetingId}/authorizations
     */
    public function authorizations(int|string $meetingId): JsonResponse
    {
        $authorizations = UyQuyenBieuQuyet::with([
            'thanhVienUyQuyen.nguoiDung',
            'thanhVienNhanUyQuyen.nguoiDung',
        ])
            ->where('MaPhienHop', $meetingId)
            ->orderBy('MaUyQuyen', 'desc')
            ->get();

        $items = $authorizations->map(function (UyQuyenBieuQuyet $auth) {
            return [
                'id' => (int) $auth->MaUyQuyen,
                'meeting_id' => (int) $auth->MaPhienHop,
                'authorizer' => [
                    'member_id' => (int) $auth->MaThanhVienUyQuyen,
                    'name' => $auth->thanhVienUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên ủy quyền',
                    'email' => $auth->thanhVienUyQuyen?->nguoiDung?->email,
                ],
                'authorized' => [
                    'member_id' => (int) $auth->MaThanhVienNhanUyQuyen,
                    'name' => $auth->thanhVienNhanUyQuyen?->nguoiDung?->HoTen ?? 'Thành viên nhận ủy quyền',
                    'email' => $auth->thanhVienNhanUyQuyen?->nguoiDung?->email,
                ],
                'date' => $auth->NgayUyQuyen ? $auth->NgayUyQuyen->format('Y-m-d') : null,
                'scope' => $auth->PhamViUyQuyen,
                'document' => $auth->TaiLieuUyQuyen,
                'status' => $auth->TrangThai,
                'status_label' => in_array($auth->TrangThai, ['Hợp lệ', 'ACTIVE']) ? 'Hợp lệ' : $auth->TrangThai,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Nộp giấy ủy quyền cho phiên họp
     * POST /api/v1/meetings/{meetingId}/authorizations
     */
    public function storeAuthorization(Request $request, int|string $meetingId): JsonResponse
    {
        $meeting = PhienHop::find($meetingId);
        if (! $meeting) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy phiên họp.',
            ], 404);
        }
        if ($meeting->isClosedOrCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Phiên họp đã kết thúc hoặc đã hủy, không thể đăng ký ủy quyền biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        // [BR-04] Ràng buộc Ủy quyền: MaThanhVienUyQuyen != MaThanhVienNhanUyQuyen (bắt buộc khác nhau)
        // [BR-11] TaiLieuUyQuyen (văn bản ủy quyền) là tài liệu căn cứ bắt buộc
        $validated = $request->validate([
            'authorizer_member_id' => ['required', 'integer', 'exists:thanh_vien_hdt,MaThanhVien'],
            'authorized_member_id' => ['required', 'integer', 'exists:thanh_vien_hdt,MaThanhVien', 'different:authorizer_member_id'], // [BR-04]
            'date' => ['nullable', 'date'],
            'scope' => ['nullable', 'string', 'max:255'],
            'document' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:Hợp lệ,Chờ duyệt,Hết hiệu lực,Còn hiệu lực,Đã hủy'],
        ], [
            'authorizer_member_id.required' => 'Vui lòng chọn thành viên ủy quyền.',
            'authorized_member_id.required' => 'Vui lòng chọn thành viên nhận ủy quyền.',
            'authorized_member_id.different' => 'Thành viên nhận ủy quyền phải khác người ủy quyền (BR-04).',
        ]);

        $auth = UyQuyenBieuQuyet::create([
            'NgayUyQuyen' => $validated['date'] ?? now()->toDateString(),
            'PhamViUyQuyen' => $validated['scope'] ?? 'Toàn bộ nội dung biểu quyết tại phiên họp',
            'TaiLieuUyQuyen' => $validated['document'] ?? null,
            'TrangThai' => $validated['status'] ?? 'Hợp lệ',
            'MaPhienHop' => $meetingId,
            'MaThanhVienUyQuyen' => $validated['authorizer_member_id'],
            'MaThanhVienNhanUyQuyen' => $validated['authorized_member_id'],
        ]);

        $auth->load(['thanhVienUyQuyen.nguoiDung', 'thanhVienNhanUyQuyen.nguoiDung']);

        return response()->json([
            'success' => true,
            'message' => 'Tiếp nhận văn bản ủy quyền biểu quyết thành công.',
            'data' => [
                'id' => (int) $auth->MaUyQuyen,
                'meeting_id' => (int) $auth->MaPhienHop,
                'scope' => $auth->PhamViUyQuyen,
                'status' => $auth->TrangThai,
            ],
        ], 201);
    }

    /**
     * Chuẩn hóa đối tượng thống kê Biểu quyết (kèm bảo mật Bỏ phiếu kín)
     */
    private function formatVotingSummary(NoiDungBieuQuyet $vote, ?int $meetingId = null, $currentUser = null): array
    {
        $stats = $vote->calculateStats();
        $votingType = $stats['voting_type'];
        $passThreshold = $stats['pass_threshold'];

        $votes = $vote->ketQuaBieuQuyet ?? collect([]);
        $totalCast = $stats['total'];
        $votesFor = $stats['agree'];
        $votesAgainst = $stats['disagree'];
        $votesAbstain = $stats['abstain'];

        $percentageFor = $stats['agree_percent'];
        $percentageAgainst = $stats['disagree_percent'];
        $percentageAbstain = $stats['abstain_percent'];

        $rawStatus = strtoupper(trim((string) ($vote->getRawOriginal('TrangThai') ?: $vote->TrangThai)));
        $statusKey = match (true) {
            str_contains($rawStatus, 'OPEN') || str_contains($rawStatus, 'MỞ') => 'OPENING',
            str_contains($rawStatus, 'CLOSE') || str_contains($rawStatus, 'ĐÓNG') => 'CLOSED',
            default => 'PENDING',
        };

        $statusLabels = [
            'PENDING' => 'Chưa mở',
            'OPENING' => 'Đang mở biểu quyết',
            'CLOSED' => 'Đã đóng',
        ];

        $rawResult = strtoupper(trim((string) ($vote->getRawOriginal('KetQua') ?: $vote->KetQua)));
        $resultKey = match (true) {
            str_contains($rawResult, 'TIE_PENDING') || str_contains($rawResult, 'CHỜ QUYẾT ĐỊNH') => 'TIE_PENDING',
            str_contains($rawResult, 'PASS') || (str_contains($rawResult, 'THÔNG QUA') && ! str_contains($rawResult, 'KHÔNG')) => 'PASSED',
            str_contains($rawResult, 'REJECT') || str_contains($rawResult, 'KHÔNG THÔNG QUA') => 'REJECTED',
            ($statusKey === 'CLOSED' && ($stats['needs_tie_decision'] ?? false)) => 'TIE_PENDING',
            default => 'PENDING',
        };

        $resultLabels = [
            'PASSED' => 'Đã thông qua',
            'REJECTED' => 'Không thông qua',
            'TIE_PENDING' => 'Hòa phiếu · Chờ quyết định',
            'PENDING' => 'Chưa có kết quả',
        ];

        // Chuẩn hóa danh sách chi tiết các lá phiếu bảo mật
        $isSecret = $votingType === 'SECRET';
        $ballots = $votes->map(function (KetQuaBieuQuyet $item, $index) use ($isSecret) {
            $voterUser = $item->thamDu?->thanhVienHdt?->nguoiDung;
            $proxyUser = $item->uyQuyenBieuQuyet?->thanhVienUyQuyen?->nguoiDung;

            $voterName = $isSecret ? ('Phiếu biểu quyết ẩn danh #' . ($index + 1)) : ($voterUser?->HoTen ?? 'Cử tri');
            $choiceValue = $isSecret ? 'SECRET' : $item->LuaChon;

            return [
                'id' => (int) $item->MaKetQua,
                'voter_name' => $voterName,
                'is_proxy' => (bool) $item->MaUyQuyen,
                'proxy_authorizer' => $isSecret ? null : $proxyUser?->HoTen,
                'time' => $item->ThoiDiem ? $item->ThoiDiem->format('H:i:s d/m/Y') : null,
                'choice' => $choiceValue,
            ];
        });

        return [
            'id' => (string) $vote->MaNoiDung,
            'meeting_id' => (string) ($meetingId ?: $vote->chuongTrinhHop?->MaPhienHop ?? 1),
            'agenda_id' => (string) $vote->MaChuongTrinh,
            'title' => $vote->NoiDung,
            'voting_type' => $votingType,
            'voting_type_label' => $votingType === 'SECRET' ? 'Bỏ phiếu kín' : 'Biểu quyết công khai',
            'pass_threshold' => $passThreshold,
            'status' => $statusKey,
            'status_label' => $statusLabels[$statusKey] ?? $vote->TrangThai,
            'result' => $resultKey,
            'result_label' => $resultLabels[$resultKey] ?? $vote->KetQua,
            'opened_at' => $vote->ThoiGianMo ? date('Y-m-d H:i', strtotime($vote->ThoiGianMo)) : null,
            'closed_at' => $vote->ThoiGianDong ? date('Y-m-d H:i', strtotime($vote->ThoiGianDong)) : null,
            'is_tied' => $stats['is_tied'] ?? false,
            'tie_decision' => $stats['tie_decision'] ?? null,
            'needs_tie_decision' => $stats['needs_tie_decision'] ?? false,
            'created_by_user_id' => $stats['created_by_user_id'] ?? null,
            'created_by_name' => $stats['created_by_name'] ?? null,
            'opened_by_user_id' => $stats['opened_by_user_id'] ?? null,
            'opened_by_name' => $stats['opened_by_name'] ?? null,
            'decided_by_name' => $stats['decided_by_name'] ?? null,
            'decided_at' => $stats['decided_at'] ?? null,
            'can_decide_tie' => $vote->canUserDecideTie($currentUser),
            'stats' => [
                'total_votes' => $totalCast,
                'votes_for' => $votesFor,
                'percentage_for' => $percentageFor,
                'votes_against' => $votesAgainst,
                'percentage_against' => $percentageAgainst,
                'votes_abstain' => $votesAbstain,
                'percentage_abstain' => $percentageAbstain,
            ],
            'ballots' => $ballots,
        ];
    }

    /**
     * Xóa (Ẩn) nội dung biểu quyết (Soft Delete)
     * DELETE /api/v1/voting/{id}
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        if ($user && ($deny = $this->denyIfNotModerator($user, 'xóa nội dung biểu quyết'))) {
            return $deny;
        }

        $vote = NoiDungBieuQuyet::find($id);
        if (!$vote) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy nội dung biểu quyết.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        $vote->update(['TrangThai' => 'Đã ẩn']);
        $vote->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa nội dung biểu quyết thành công.',
            'data' => null,
            'errors' => null,
        ]);
    }
}