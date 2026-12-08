<?php

namespace Tests\Feature;

use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\User;
use App\Models\UyQuyenBieuQuyet;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoteWebTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
    }
    /**
     * 1. Danh sách biểu quyết hiển thị đầy đủ thẻ KPI, bộ lọc và bảng dữ liệu.
     */
    public function test_votes_index_renders_successfully(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $response = $this->get(route('votes.index'));

        $response->assertStatus(200);
        $response->assertSee('Biểu quyết &amp; Bỏ phiếu', false);
        $response->assertSee('Tổng nội dung BQ');
        $response->assertSee('Đang mở cổng bỏ phiếu');
        $response->assertSee('Đã kết thúc kiểm phiếu');
        $response->assertSee('Tìm kiếm');
    }

    /**
     * 2. Chi tiết biểu quyết hiển thị đúng cam kết bảo mật bỏ phiếu kín (BR-09).
     */
    public function test_votes_show_renders_detail_and_secret_ballot_guarantee(): void
    {
        $vote = NoiDungBieuQuyet::first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $response = $this->get(route('votes.show', $vote->MaNoiDung));

        $response->assertStatus(200);
        $response->assertSee('BR-09');
        $response->assertSee('Kết quả Kiểm phiếu');
        $response->assertSee('Xác định Thành viên Biểu quyết');
    }

    /**
     * 3. Mở và Đóng cổng biểu quyết theo quyền của Chủ tịch / Thư ký.
     */
    public function test_votes_open_and_close_by_chair(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $vote = NoiDungBieuQuyet::first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

        // Mở biểu quyết
        $openResponse = $this->post(route('votes.open', $vote->MaNoiDung));
        $openResponse->assertRedirect();
        $openResponse->assertSessionHas('success');

        $vote->refresh();
        $this->assertContains($vote->TrangThai, ['OPENING', 'Đang mở biểu quyết', 'Đang mở']);

        // Đóng biểu quyết
        $closeResponse = $this->post(route('votes.close', $vote->MaNoiDung));
        $closeResponse->assertRedirect();
        $closeResponse->assertSessionHas('success');

        $vote->refresh();
        $this->assertContains($vote->TrangThai, ['CLOSED', 'Đã đóng']);
    }

    /**
     * 4. Bỏ phiếu trực tiếp: Thành viên HĐT có mặt (PRESENT) gửi phiếu thành công (BR-11 MaUyQuyen = NULL).
     */
    public function test_votes_cast_direct_vote_successfully(): void
    {
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

        // Đảm bảo biểu quyết đang mở
        $vote->update(['TrangThai' => 'OPENING']);

        $meeting = $vote->chuongTrinhHop?->phienHop;

        // Tìm thành viên HĐT có mặt tại phiên họp
        $attendance = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)
            ->whereIn('TrangThaiThamDu', ['PRESENT', 'Có mặt'])
            ->first();

        if (! $attendance) {
            $member = ThanhVienHdt::first();
            $attendance = ThamDu::firstOrCreate([
                'MaPhienHop' => $meeting->MaPhienHop,
                'MaThanhVien' => $member->MaThanhVien,
            ], [
                'TrangThaiThamDu' => 'PRESENT',
            ]);
            $attendance->update(['TrangThaiThamDu' => 'PRESENT']);
        }

        $voter = User::find($attendance->thanhVienHdt?->MaNguoiDung);
        if (! $voter) {
            $this->markTestSkipped('Không tìm thấy tài khoản cử tri.');
        }

        // Xóa phiếu cũ nếu có để test sạch
        DB::table('ket_qua_bieu_quyet')
            ->where('MaNoiDung', $vote->MaNoiDung)
            ->where('MaThamDu', $attendance->MaThamDu)
            ->whereNull('MaUyQuyen')
            ->delete();

        $this->actingAs($voter);

        $response = $this->post(route('votes.vote', $vote->MaNoiDung), [
            'choice' => 'Tán thành',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Kiểm tra trong CSDL: MaUyQuyen bắt buộc NULL (BR-11)
        $ballot = DB::table('ket_qua_bieu_quyet')
            ->where('MaNoiDung', $vote->MaNoiDung)
            ->where('MaThamDu', $attendance->MaThamDu)
            ->whereNull('MaUyQuyen')
            ->first();

        $this->assertNotNull($ballot);
        $this->assertEquals('Tán thành', $ballot->LuaChon);
    }

    /**
     * 5. Chống bỏ phiếu trùng lặp: Một cử tri chỉ được bỏ phiếu trực tiếp 1 lần duy nhất.
     */
    public function test_votes_prevents_duplicate_direct_vote(): void
    {
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')->first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

        $vote->update(['TrangThai' => 'OPENING']);
        $meeting = $vote->chuongTrinhHop?->phienHop;

        $attendance = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)
            ->whereIn('TrangThaiThamDu', ['PRESENT', 'Có mặt'])
            ->first();

        if ($attendance) {
            $voter = User::find($attendance->thanhVienHdt?->MaNguoiDung);

            // Tạo sẵn 1 lá phiếu
            DB::table('ket_qua_bieu_quyet')->updateOrInsert([
                'MaNoiDung' => $vote->MaNoiDung,
                'MaThamDu' => $attendance->MaThamDu,
                'MaUyQuyen' => null,
            ], [
                'LuaChon' => 'Tán thành',
                'ThoiDiem' => now(),
            ]);

            $this->actingAs($voter);

            // Thử bỏ phiếu lần thứ 2
            $response = $this->post(route('votes.vote', $vote->MaNoiDung), [
                'choice' => 'Không tán thành',
            ]);

            $response->assertSessionHas('warning');
        }
    }

    /**
     * 6. Đăng ký ủy quyền biểu quyết kiểm tra ràng buộc không được tự ủy quyền cho chính mình (BR-04).
     */
    public function test_votes_delegation_creation_validation(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $member = ThanhVienHdt::first();

        $response = $this->post(route('votes.delegations.store'), [
            'MaPhienHop' => 1,
            'MaThanhVienUyQuyen' => $member->MaThanhVien,
            'MaThanhVienNhanUyQuyen' => $member->MaThanhVien, // Trùng nhau
            'PhamViUyQuyen' => 'Kiểm thử lỗi trùng người',
            'NgayUyQuyen' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['MaThanhVienNhanUyQuyen']);
    }

    /**
     * 7. Tạo mới nội dung biểu quyết trực tiếp trên giao diện Web.
     */
    public function test_votes_store_creates_new_voting_item(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $agenda = \App\Models\ChuongTrinhHop::first();
        if (! $agenda) {
            $this->markTestSkipped('Chưa có mục chương trình họp.');
        }

        $topicTitle = 'Thông qua kế hoạch chiến lược chuyển đổi số STU ' . uniqid();

        $response = $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => $topicTitle,
            'voting_type' => 'SECRET',
            'pass_threshold' => 50,
            'notes' => 'Bỏ phiếu kín theo quy chế Hội đồng trường.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('noi_dung_bieu_quyet', [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => $topicTitle,
            'TrangThai' => 'Chưa mở',
        ]);
    }

    /**
     * 8. Admin tuyệt đối không có quyền tạo, mở, đóng hay quyết định kết quả khi hòa phiếu;
     * quyền quyết định hòa phiếu thuộc về đúng người tạo/mở cổng biểu quyết (Chủ tịch hoặc Thư ký HĐT).
     */
    public function test_admin_cannot_moderate_or_decide_tie_vote_and_only_opener_can_decide(): void
    {
        $admin = User::where('email', 'admin@stu.edu.vn')->firstOrFail();
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $agenda = \App\Models\ChuongTrinhHop::firstOrFail();

        // 1. Admin bị chặn tạo nội dung biểu quyết
        $this->actingAs($admin);
        $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => 'Admin thu tao bieu quyet ' . uniqid(),
        ])->assertSessionHas('error');

        $this->get(route('votes.index'))
            ->assertOk()
            ->assertDontSee('Tạo nội dung biểu quyết');

        // 2. Thư ký tạo & mở cổng biểu quyết tạm để test hòa phiếu
        $this->actingAs($secretary);
        $topicTitle = 'Kiểm thử phân quyền hòa phiếu ' . uniqid();
        $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => $topicTitle,
        ])->assertSessionHas('success');

        $vote = NoiDungBieuQuyet::where('NoiDung', $topicTitle)->firstOrFail();

        try {
            // Admin bị chặn mở cổng
            $this->actingAs($admin);
            $this->post(route('votes.open', $vote->MaNoiDung))->assertSessionHas('error');
            $vote->refresh();
            $this->assertEquals('Chưa mở', $vote->TrangThai);

            // Thư ký mở cổng biểu quyết
            $this->actingAs($secretary);
            $this->post(route('votes.open', $vote->MaNoiDung))->assertSessionHas('success');

            // Admin bị chặn đóng cổng
            $this->actingAs($admin);
            $this->post(route('votes.close', $vote->MaNoiDung))->assertSessionHas('error');

            // Giả lập hòa phiếu 1 Tán thành - 1 Không tán thành
            $attendances = ThamDu::where('MaPhienHop', $agenda->MaPhienHop)->take(2)->get();
            $this->assertCount(2, $attendances);

            DB::table('ket_qua_bieu_quyet')->insert([
                [
                    'LuaChon' => 'Tán thành',
                    'ThoiDiem' => now(),
                    'MaNoiDung' => $vote->MaNoiDung,
                    'MaThamDu' => $attendances[0]->MaThamDu,
                    'MaUyQuyen' => null,
                ],
                [
                    'LuaChon' => 'Không tán thành',
                    'ThoiDiem' => now(),
                    'MaNoiDung' => $vote->MaNoiDung,
                    'MaThamDu' => $attendances[1]->MaThamDu,
                    'MaUyQuyen' => null,
                ],
            ]);

            // Thư ký đóng biểu quyết -> Chờ quyết định hòa phiếu
            $this->actingAs($secretary);
            $this->post(route('votes.close', $vote->MaNoiDung))->assertSessionHas('warning');

            // Admin vào xem trang chi tiết KHÔNG thấy nút quyết định & bị chặn khi POST decide-tie
            $this->actingAs($admin);
            $this->get(route('votes.show', $vote->MaNoiDung))
                ->assertOk()
                ->assertDontSee('Quyết định: ĐÃ THÔNG QUA')
                ->assertDontSee('Quyết định: KHÔNG THÔNG QUA')
                ->assertSee('không có quyền quyết định thông qua hay không thông qua');

            $this->post(route('votes.decide-tie', $vote->MaNoiDung), ['decision' => 'PASSED'])
                ->assertSessionHas('error');

            // Chủ tịch (không phải người tạo/mở cổng phiên biểu quyết này) cũng không được chốt thay Thư ký
            $this->actingAs($chair);
            $this->get(route('votes.show', $vote->MaNoiDung))
                ->assertOk()
                ->assertDontSee('Quyết định: ĐÃ THÔNG QUA');
            $this->post(route('votes.decide-tie', $vote->MaNoiDung), ['decision' => 'PASSED'])
                ->assertSessionHas('error');

            // Đúng người tạo/mở cổng (Thư ký) chốt quyết định thành công
            $this->actingAs($secretary);
            $this->get(route('votes.show', $vote->MaNoiDung))
                ->assertOk()
                ->assertSee('Quyết định: ĐÃ THÔNG QUA')
                ->assertSee('Quyết định: KHÔNG THÔNG QUA');

            $this->post(route('votes.decide-tie', $vote->MaNoiDung), ['decision' => 'PASSED'])
                ->assertSessionHas('success');

            $vote->refresh();
            $this->assertEquals('Đã thông qua', $vote->KetQua);
        } finally {
            DB::table('ket_qua_bieu_quyet')->where('MaNoiDung', $vote->MaNoiDung)->delete();
            DB::table('noi_dung_bieu_quyet')->where('MaNoiDung', $vote->MaNoiDung)->delete();
        }
    }
}
