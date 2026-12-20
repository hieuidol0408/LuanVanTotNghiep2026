<?php

namespace Tests\Feature;

use App\Models\ChuongTrinhHop;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VotingApiTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Khách vãng lai không được truy cập nội dung biểu quyết
     */
    public function test_unauthenticated_cannot_access_voting(): void
    {
        $response = $this->getJson('/api/v1/meetings/1/votings');
        $response->assertStatus(401);
    }

    /**
     * Thư ký hoặc Chủ tịch có thể tạo nội dung biểu quyết cho phiên họp
     */
    public function test_secretary_can_create_voting_content(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $agenda = ChuongTrinhHop::first();
        $this->assertNotNull($agenda);

        $payload = [
            'agenda_id' => $agenda->MaChuongTrinh,
            'title' => 'Biểu quyết thông qua Đề án thành lập Trung tâm Đào tạo Kỹ thuật Bán dẫn STU',
            'voting_type' => 'SECRET',
            'pass_threshold' => 65,
            'notes' => 'Yêu cầu tối thiểu 65% thành viên tán thành',
        ];

        $response = $this->actingAs($secretary, 'sanctum')->postJson("/api/v1/meetings/{$agenda->MaPhienHop}/votings", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', $payload['title'])
            ->assertJsonPath('data.status', 'PENDING');

        $this->assertDatabaseHas('noi_dung_bieu_quyet', [
            'NoiDung' => $payload['title'],
            'TrangThai' => 'PENDING',
        ]);
    }

    /**
     * Thư ký có thể mở cổng biểu quyết (OPENING)
     */
    public function test_secretary_can_open_voting(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')
            ->whereHas('chuongTrinhHop.phienHop', fn ($q) => $q->notEnded())
            ->first();
        $this->assertNotNull($vote);

        // Đảm bảo phiên họp đạt túc số >= 2/3 thành viên chính thức có mặt trước khi mở cổng biểu quyết
        $meeting = $vote->chuongTrinhHop?->phienHop;
        if ($meeting && ! $meeting->calculateQuorum()['is_valid']) {
            if ($meeting->thamDu()->count() > 0) {
                $meeting->thamDu()->update(['TrangThaiThamDu' => 'Có mặt']);
            } else {
                $member = ThanhVienHdt::where(fn ($q) => $q->whereNull('CoQuyenBieuQuyet')->orWhere('CoQuyenBieuQuyet', 1))->firstOrFail();
                ThamDu::create([
                    'MaPhienHop' => $meeting->MaPhienHop,
                    'MaThanhVien' => $member->MaThanhVien,
                    'TrangThaiThamDu' => 'Có mặt',
                ]);
            }
            $meeting->unsetRelation('thamDu');
        }

        $response = $this->actingAs($secretary, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/open");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'OPENING');

        $this->assertDatabaseHas('noi_dung_bieu_quyet', [
            'MaNoiDung' => $vote->MaNoiDung,
            'TrangThai' => 'OPENING',
        ]);
    }

    /**
     * Thành viên HĐT có mặt (PRESENT) có thể gửi phiếu biểu quyết và bị từ chối nếu bỏ lần 2
     */
    public function test_present_member_can_vote_and_duplicate_is_rejected(): void
    {
        $member = User::where('email', 'thanhvien_hdt@stu.edu.vn')->first();
        $agenda = ChuongTrinhHop::first();
        $this->assertNotNull($agenda);

        $vote = NoiDungBieuQuyet::create([
            'NoiDung' => 'Nội dung test biểu quyết độc lập ' . uniqid(),
            'ThoiGianMo' => now(),
            'ThoiGianDong' => now()->addHour(),
            'TrangThai' => 'OPENING',
            'KetQua' => 'PENDING',
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
        ]);

        // Đảm bảo thành viên này đã được điểm danh có mặt trong phiên họp
        $phienHop = $agenda->phienHop;
        $thanhVien = ThanhVienHdt::where('MaNguoiDung', $member->MaNguoiDung)->first();
        ThamDu::updateOrCreate(
            ['MaPhienHop' => $phienHop->MaPhienHop, 'MaThanhVien' => $thanhVien->MaThanhVien],
            ['TrangThaiThamDu' => 'PRESENT', 'ThoiDiemXacNhan' => now()]
        );

        // 1. Lần bỏ phiếu thứ nhất: Thành công
        $firstVote = $this->actingAs($member, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/vote", [
            'choice' => 'VOTE_FOR',
        ]);

        $firstVote->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_voted', true);

        // 2. Lần bỏ phiếu thứ hai: Bị từ chối ngay lập tức (Single vote constraint)
        $secondVote = $this->actingAs($member, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/vote", [
            'choice' => 'VOTE_AGAINST',
        ]);

        $secondVote->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * Khách mời hoặc vai trò ngoài HĐT (UNIT_REP) bị chặn bỏ phiếu (403 Forbidden)
     */
    public function test_guest_or_external_unit_cannot_vote(): void
    {
        $unitRep = User::where('email', 'daotao@stu.edu.vn')->first();
        $vote = NoiDungBieuQuyet::first();
        $vote->update(['TrangThai' => 'OPENING', 'ThoiGianMo' => now()]);

        $response = $this->actingAs($unitRep, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/vote", [
            'choice' => 'VOTE_FOR',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Thư ký đóng biểu quyết và tự động tổng hợp kết quả (PASSED)
     */
    public function test_close_voting_and_calculate_passed_result(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $vote = NoiDungBieuQuyet::first();
        $vote->update(['TrangThai' => 'OPENING', 'ThoiGianMo' => now()]);

        // Giả lập bỏ phiếu tán thành
        $thanhVien = ThanhVienHdt::where('MaNguoiDung', $secretary->MaNguoiDung)->first();
        $thamDu = ThamDu::where('MaThanhVien', $thanhVien->MaThanhVien)->first();

        \App\Models\KetQuaBieuQuyet::updateOrCreate(
            ['MaNoiDung' => $vote->MaNoiDung, 'MaThamDu' => $thamDu->MaThamDu],
            ['LuaChon' => 'VOTE_FOR', 'ThoiDiem' => now()]
        );

        $response = $this->actingAs($secretary, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/close");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'CLOSED');

        $this->assertDatabaseHas('noi_dung_bieu_quyet', [
            'MaNoiDung' => $vote->MaNoiDung,
            'TrangThai' => 'CLOSED',
        ]);
    }

    /**
     * Kiểm tra nghiệp vụ biểu quyết theo ủy quyền và bảo mật bỏ phiếu kín
     */
    public function test_proxy_voting_and_secret_ballot_anonymity(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $agenda = ChuongTrinhHop::first();
        $phienHop = $agenda->phienHop;

        // Lấy 2 thành viên HĐT khác nhau
        $members = ThanhVienHdt::take(2)->get();
        $this->assertCount(2, $members);

        $absentMember = $members[0]; // Người vắng mặt ủy quyền
        $presentMember = $members[1]; // Người có mặt nhận ủy quyền

        // Điểm danh có mặt cho người nhận ủy quyền
        $thamDu = ThamDu::updateOrCreate(
            ['MaPhienHop' => $phienHop->MaPhienHop, 'MaThanhVien' => $presentMember->MaThanhVien],
            ['TrangThaiThamDu' => 'PRESENT', 'ThoiDiemXacNhan' => now()]
        );

        // Tạo giấy ủy quyền hợp lệ
        $auth = \App\Models\UyQuyenBieuQuyet::create([
            'NgayUyQuyen' => now()->toDateString(),
            'PhamViUyQuyen' => 'Ủy quyền biểu quyết toàn bộ phiên họp',
            'TaiLieuUyQuyen' => 'giay_uy_quyen_test.pdf',
            'TrangThai' => 'Hợp lệ',
            'MaPhienHop' => $phienHop->MaPhienHop,
            'MaThanhVienUyQuyen' => $absentMember->MaThanhVien,
            'MaThanhVienNhanUyQuyen' => $presentMember->MaThanhVien,
        ]);

        // Tạo nội dung biểu quyết hình thức Bỏ phiếu kín (SECRET)
        $vote = NoiDungBieuQuyet::create([
            'NoiDung' => 'Nội dung test ủy quyền bỏ phiếu ' . uniqid(),
            'ThoiGianMo' => now(),
            'ThoiGianDong' => now()->addHour(),
            'TrangThai' => 'OPENING',
            'KetQua' => 'PENDING',
            'GhiChu' => json_encode(['voting_type' => 'SECRET', 'pass_threshold' => 50]),
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
        ]);

        $presentUser = $presentMember->nguoiDung;

        // 1. Người nhận ủy quyền thực hiện bỏ phiếu thay (proxy vote)
        $proxyResponse = $this->actingAs($presentUser, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/vote", [
            'choice' => 'VOTE_FOR',
            'authorization_id' => $auth->MaUyQuyen,
        ]);

        $proxyResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_proxy', true);

        $this->assertDatabaseHas('ket_qua_bieu_quyet', [
            'MaNoiDung' => $vote->MaNoiDung,
            'MaUyQuyen' => $auth->MaUyQuyen,
            'LuaChon' => 'VOTE_FOR',
        ]);

        // 2. Không được bỏ phiếu lần 2 cho cùng một giấy ủy quyền
        $duplicateProxy = $this->actingAs($presentUser, 'sanctum')->postJson("/api/v1/votings/{$vote->MaNoiDung}/vote", [
            'choice' => 'VOTE_AGAINST',
            'authorization_id' => $auth->MaUyQuyen,
        ]);
        $duplicateProxy->assertStatus(422);

        // 3. Kiểm tra bảo mật danh tính khi xem chi tiết biểu quyết bỏ phiếu kín
        $showResponse = $this->actingAs($presentUser, 'sanctum')->getJson("/api/v1/votings/{$vote->MaNoiDung}");
        $showResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $ballots = $showResponse->json('data.ballots');
        $this->assertNotEmpty($ballots);
        // Với bỏ phiếu kín: Lựa chọn phải là SECRET và tên cử tri phải ẩn danh
        $this->assertEquals('SECRET', $ballots[0]['choice']);
        $this->assertStringContainsString('Phiếu biểu quyết ẩn danh', $ballots[0]['voter_name']);
    }

    /**
     * Admin bị chặn điều hành & chốt hòa phiếu (403); chỉ đúng người tạo/mở cổng (CHAIR/SECRETARY) mới có quyền chốt hòa phiếu qua API.
     */
    public function test_admin_blocked_from_voting_moderation_and_only_opener_can_decide_tie_via_api(): void
    {
        $admin = User::where('email', 'admin@stu.edu.vn')->firstOrFail();
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $agenda = ChuongTrinhHop::firstOrFail();

        // 1. Admin bị chặn tạo nội dung biểu quyết (403)
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/meetings/{$agenda->MaPhienHop}/votings", [
                'agenda_id' => $agenda->MaChuongTrinh,
                'title' => 'Admin thu tao API ' . uniqid(),
            ])
            ->assertStatus(403);

        // 2. Thư ký tạo và mở cổng biểu quyết
        $createRes = $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/v1/meetings/{$agenda->MaPhienHop}/votings", [
                'agenda_id' => $agenda->MaChuongTrinh,
                'title' => 'Test hòa phiếu API ' . uniqid(),
            ])
            ->assertStatus(201);

        $votingId = $createRes->json('data.id');

        // Admin bị chặn mở cổng (403)
        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/votings/{$votingId}/open")->assertStatus(403);

        // Thư ký mở cổng
        $this->actingAs($secretary, 'sanctum')->postJson("/api/v1/votings/{$votingId}/open")->assertStatus(200);

        // Admin bị chặn đóng cổng (403)
        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/votings/{$votingId}/close")->assertStatus(403);

        // Giả lập 1 phiếu Tán thành - 1 phiếu Không tán thành (Hòa phiếu)
        $attendances = ThamDu::where('MaPhienHop', $agenda->MaPhienHop)->take(2)->get();
        $this->assertCount(2, $attendances);

        \App\Models\KetQuaBieuQuyet::create([
            'LuaChon' => 'VOTE_FOR',
            'ThoiDiem' => now(),
            'MaNoiDung' => $votingId,
            'MaThamDu' => $attendances[0]->MaThamDu,
            'MaUyQuyen' => null,
        ]);
        \App\Models\KetQuaBieuQuyet::create([
            'LuaChon' => 'VOTE_AGAINST',
            'ThoiDiem' => now(),
            'MaNoiDung' => $votingId,
            'MaThamDu' => $attendances[1]->MaThamDu,
            'MaUyQuyen' => null,
        ]);

        // Thư ký đóng biểu quyết -> TIE_PENDING, can_decide_tie = true
        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/v1/votings/{$votingId}/close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'CLOSED')
            ->assertJsonPath('data.result', 'TIE_PENDING')
            ->assertJsonPath('data.needs_tie_decision', true)
            ->assertJsonPath('data.can_decide_tie', true);

        // Admin xem chi tiết -> can_decide_tie = false và gọi decide-tie -> 403
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/votings/{$votingId}")
            ->assertStatus(200)
            ->assertJsonPath('data.can_decide_tie', false);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/votings/{$votingId}/decide-tie", ['decision' => 'PASSED'])
            ->assertStatus(403);

        // Chủ tịch không phải người mở cổng -> can_decide_tie = false và gọi decide-tie -> 403
        $this->actingAs($chair, 'sanctum')
            ->getJson("/api/v1/votings/{$votingId}")
            ->assertStatus(200)
            ->assertJsonPath('data.can_decide_tie', false);

        $this->actingAs($chair, 'sanctum')
            ->postJson("/api/v1/votings/{$votingId}/decide-tie", ['decision' => 'REJECTED'])
            ->assertStatus(403);

        // Đúng người tạo/mở cổng (Thư ký) quyết định thành công -> 200
        $this->actingAs($secretary, 'sanctum')
            ->postJson("/api/v1/votings/{$votingId}/decide-tie", ['decision' => 'PASSED'])
            ->assertStatus(200)
            ->assertJsonPath('data.result', 'PASSED')
            ->assertJsonPath('data.tie_decision', 'PASSED')
            ->assertJsonPath('data.needs_tie_decision', false);
    }
}
