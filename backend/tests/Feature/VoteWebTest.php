<?php

namespace Tests\Feature;

use App\Models\NoiDungBieuQuyet;
use App\Models\PhienHop;
use App\Models\ThamDu;
use App\Models\ThanhVienHdt;
use App\Models\User;
use App\Models\UyQuyenBieuQuyet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoteWebTest extends TestCase
{
    use DatabaseTransactions;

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

        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')
            ->whereHas('chuongTrinhHop.phienHop', fn ($q) => $q->notEnded())
            ->first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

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
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')
            ->whereHas('chuongTrinhHop.phienHop', fn ($q) => $q->notEnded())
            ->first();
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
        $vote = NoiDungBieuQuyet::with('chuongTrinhHop.phienHop')
            ->whereHas('chuongTrinhHop.phienHop', fn ($q) => $q->notEnded())
            ->first();
        if (! $vote) {
            $this->markTestSkipped('Chưa có nội dung biểu quyết.');
        }

        $vote->update(['TrangThai' => 'OPENING']);
        $meeting = $vote->chuongTrinhHop?->phienHop;

        $attendance = ThamDu::where('MaPhienHop', $meeting->MaPhienHop)
            ->whereIn('TrangThaiThamDu', ['PRESENT', 'Có mặt'])
            ->first();

        if (! $attendance) {
            $chairMember = ThanhVienHdt::firstOrFail();
            $attendance = ThamDu::create([
                'MaPhienHop' => $meeting->MaPhienHop,
                'MaThanhVien' => $chairMember->MaThanhVien,
                'TrangThaiThamDu' => 'Có mặt',
            ]);
        }

        $voter = User::findOrFail($attendance->thanhVienHdt?->MaNguoiDung);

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

    /**
     * 9. Hỗ trợ đính kèm nhiều tệp tài liệu vào Nội dung biểu quyết khi tạo mới và trên trang chi tiết (tai_lieu_bieu_quyet).
     */
    public function test_votes_support_multiple_document_attachments_and_detach(): void
    {
        Storage::fake('public');
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $agenda = \App\Models\ChuongTrinhHop::firstOrFail();
        $topicTitle = 'Biểu quyết đính kèm nhiều tài liệu ' . uniqid();

        $file1 = UploadedFile::fake()->create('to_trinh_bq_1.pdf', 120, 'application/pdf');
        $file2 = UploadedFile::fake()->create('phu_luc_du_toan.xlsx', 80, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => $topicTitle,
            'voting_type' => 'SECRET',
            'pass_threshold' => 50,
            'files' => [$file1, $file2],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $vote = NoiDungBieuQuyet::with('taiLieu')->where('NoiDung', $topicTitle)->firstOrFail();
        $this->assertCount(2, $vote->taiLieu);

        $this->get(route('votes.show', $vote->MaNoiDung))
            ->assertOk()
            ->assertSee('Tài liệu đính kèm')
            ->assertSee('to_trinh_bq_1.pdf')
            ->assertSee('phu_luc_du_toan.xlsx');

        $file3 = UploadedFile::fake()->create('bien_ban_tham_tra.docx', 60, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->post(route('votes.documents.store', $vote->MaNoiDung), [
            'files' => [$file3],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $vote->refresh()->load('taiLieu');
        $this->assertCount(3, $vote->taiLieu);

        $firstDoc = $vote->taiLieu->first();
        $this->delete(route('votes.documents.destroy', [$vote->MaNoiDung, $firstDoc->MaTaiLieu]))
            ->assertRedirect();

        $vote->refresh()->load('taiLieu');
        $this->assertCount(2, $vote->taiLieu);
    }

    /**
     * 10. Đảm bảo ô Nội dung biểu quyết không tự động điền "Biểu quyết thông qua: ..." mà để người dùng nhập thủ công.
     */
    public function test_voting_creation_modals_require_manual_input_without_auto_fill(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $votesHtml = $this->get(route('votes.index'))
            ->assertOk()
            ->assertSee('createVoteNoiDungInput')
            ->assertDontSee('btnAutoFillQuestion')
            ->assertDontSee("inputNoiDung.value", false)
            ->getContent();
        $this->assertMatchesRegularExpression('/id="createVoteNoiDungInput"[^>]*><\/textarea>/s', $votesHtml);

        $agenda = \App\Models\ChuongTrinhHop::firstOrFail();
        $meetingHtml = $this->get(route('meetings.show', $agenda->MaPhienHop))
            ->assertOk()
            ->assertSee('meetingVoteNoiDungInput')
            ->assertDontSee('btnMeetingVoteAutoFill')
            ->assertDontSee("meetingVoteNoiDungInput.value", false)
            ->getContent();
        $this->assertMatchesRegularExpression('/id="meetingVoteNoiDungInput"[^>]*><\/textarea>/s', $meetingHtml);
    }

    /**
     * 11. Chốt chặn túc số >= 2/3 thành viên chính thức có quyền biểu quyết có mặt khi mở cổng biểu quyết
     *     và hiển thị đúng thông tin bảo mật bỏ phiếu kín + tỷ lệ túc số động trên giao diện chi tiết.
     */
    public function test_open_voting_enforces_two_thirds_quorum_and_detail_shows_accurate_copy(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $members = ThanhVienHdt::where(function ($q) {
            $q->whereNull('CoQuyenBieuQuyet')->orWhere('CoQuyenBieuQuyet', 1);
        })->take(3)->get();
        $this->assertCount(3, $members, 'Cần ít nhất 3 thành viên HĐT có quyền biểu quyết để kiểm thử túc số 2/3.');

        $meeting = PhienHop::create([
            'TenPhienHop' => 'Phiên kiểm thử túc số ' . uniqid(),
            'NgayHop' => now()->toDateString(),
            'ThoiGianBatDau' => now()->format('Y-m-d H:i:s'),
            'ThoiGianKetThuc' => null,
            'DiaDiem' => 'Phòng họp A1',
            'HinhThuc' => 'Trực tiếp',
            'TrangThai' => 'Đang diễn ra',
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        // Chỉ 1/3 có mặt (33.3% < 2/3)
        $attendances = [];
        foreach ($members as $idx => $member) {
            $attendances[] = ThamDu::create([
                'MaPhienHop' => $meeting->MaPhienHop,
                'MaThanhVien' => $member->MaThanhVien,
                'TrangThaiThamDu' => $idx === 0 ? 'Có mặt' : 'Vắng mặt',
            ]);
        }

        $agenda = \App\Models\ChuongTrinhHop::create([
            'MaPhienHop' => $meeting->MaPhienHop,
            'NoiDung' => 'Nội dung kiểm thử túc số 2/3',
            'ThuTu' => 1,
            'TrangThai' => 'Chờ xem xét',
        ]);

        $vote = NoiDungBieuQuyet::create([
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => 'Biểu quyết kiểm thử túc số ' . uniqid(),
            'TrangThai' => 'Chưa mở',
            'GhiChu' => json_encode(['voting_type' => 'SECRET', 'pass_threshold' => 50], JSON_UNESCAPED_UNICODE),
        ]);

        // 1/3 < 2/3 -> Bị chặn mở cổng và giao diện báo chưa đủ túc số + không còn chữ sai thực tế
        $this->post(route('votes.open', $vote->MaNoiDung))
            ->assertRedirect()
            ->assertSessionHas('error');
        $vote->refresh();
        $this->assertEquals('Chưa mở', $vote->TrangThai);

        $this->get(route('votes.show', $vote->MaNoiDung))
            ->assertOk()
            ->assertSee('Chưa đủ túc số')
            ->assertSee('1 / 3')
            ->assertDontSee('Đạt 100% túc số phiên họp')
            ->assertDontSee('mã hóa ẩn danh một chiều')
            ->assertSee('ẩn danh ở tầng hiển thị và API');

        // Tăng lên 2/3 có mặt (66.7% >= 2/3) -> Mở cổng thành công
        $attendances[1]->update(['TrangThaiThamDu' => 'Có mặt']);

        $this->post(route('votes.open', $vote->MaNoiDung))
            ->assertRedirect()
            ->assertSessionHas('success');
        $vote->refresh();
        $this->assertEquals('Đang mở biểu quyết', $vote->TrangThai);

        $this->get(route('votes.show', $vote->MaNoiDung))
            ->assertOk()
            ->assertSee('Đạt túc số')
            ->assertSee('2 / 3');
    }

    /**
     * 11. Phiên họp đã kết thúc (hoặc hủy) -> chặn tạo mới, mở cổng, bỏ phiếu, đăng ký ủy quyền,
     *     ẩn toàn bộ nút thao tác biểu quyết và tự động đóng cổng biểu quyết đang mở khi chốt kết thúc phiên họp.
     */
    public function test_ended_meeting_blocks_all_voting_actions_and_auto_closes_open_votes(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $members = ThanhVienHdt::where(fn ($q) => $q->whereNull('CoQuyenBieuQuyet')->orWhere('CoQuyenBieuQuyet', 1))
            ->take(2)
            ->get();
        $this->assertCount(2, $members);

        $meeting = PhienHop::create([
            'TenPhienHop' => 'Phiên họp test khóa biểu quyết ' . uniqid(),
            'NgayHop' => now()->toDateString(),
            'ThoiGianBatDau' => now()->subHour()->format('Y-m-d H:i:s'),
            'ThoiGianKetThuc' => null,
            'DiaDiem' => 'Phòng họp A2',
            'HinhThuc' => 'Trực tiếp',
            'TrangThai' => 'Đang diễn ra',
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        foreach ($members as $member) {
            ThamDu::create([
                'MaPhienHop' => $meeting->MaPhienHop,
                'MaThanhVien' => $member->MaThanhVien,
                'TrangThaiThamDu' => 'Có mặt',
            ]);
        }

        $agenda = \App\Models\ChuongTrinhHop::create([
            'MaPhienHop' => $meeting->MaPhienHop,
            'NoiDung' => 'Nội dung test khóa biểu quyết khi kết thúc phiên',
            'ThuTu' => 1,
            'TrangThai' => 'Chờ xem xét',
        ]);

        $pendingVote = NoiDungBieuQuyet::create([
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => 'Biểu quyết chưa mở trước khi đóng phiên ' . uniqid(),
            'TrangThai' => 'Chưa mở',
            'GhiChu' => json_encode(['voting_type' => 'SECRET', 'pass_threshold' => 50], JSON_UNESCAPED_UNICODE),
        ]);

        $openingVote = NoiDungBieuQuyet::create([
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => 'Biểu quyết đang mở khi đóng phiên ' . uniqid(),
            'TrangThai' => 'Đang mở biểu quyết',
            'ThoiGianMo' => now()->subMinutes(15),
            'GhiChu' => json_encode(['voting_type' => 'SECRET', 'pass_threshold' => 50], JSON_UNESCAPED_UNICODE),
        ]);

        $this->actingAs($secretary);

        // Chốt kết thúc phiên họp -> tự động đóng luôn cổng biểu quyết đang mở
        $this->post(route('meetings.end', $meeting->MaPhienHop), [
            'GioKetThuc' => now()->format('H:i'),
        ])->assertRedirect(route('meetings.show', $meeting->MaPhienHop))
            ->assertSessionHas('success');

        $this->assertTrue($meeting->fresh()->isClosedOrCancelled());
        $this->assertSame('Đã đóng', $openingVote->fresh()->TrangThai);
        $this->assertNotNull($openingVote->fresh()->ThoiGianDong);

        // Tab 6 phiên họp & trang chi tiết biểu quyết đều ẩn nút tạo/mở/ủy quyền
        $this->get(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'voting']))
            ->assertOk()
            ->assertDontSee('data-modal-open="addVotingModal"', false)
            ->assertSee('Phiên họp đã kết thúc hoặc đã hủy');

        $this->get(route('votes.show', $pendingVote->MaNoiDung))
            ->assertOk()
            ->assertDontSee('Mở cổng biểu quyết')
            ->assertDontSee('Ủy quyền (BR-04)')
            ->assertSee('Phiên họp đã kết thúc');

        // Backend chặn tạo mới biểu quyết cho phiên họp đã kết thúc
        $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
            'NoiDung' => 'Cố tình tạo biểu quyết sau khi đóng phiên ' . uniqid(),
        ])->assertSessionHasErrors('MaChuongTrinh');

        // Backend chặn mở cổng biểu quyết của phiên họp đã kết thúc
        $this->post(route('votes.open', $pendingVote->MaNoiDung))
            ->assertSessionHas('error');
        $this->assertSame('Chưa mở', $pendingVote->fresh()->TrangThai);

        // Backend chặn bỏ phiếu kể cả khi bản ghi bị ép OPEN trong DB
        $pendingVote->update(['TrangThai' => 'Đang mở biểu quyết']);
        $voter = User::findOrFail($members[0]->MaNguoiDung);
        $this->actingAs($voter)
            ->post(route('votes.vote', $pendingVote->MaNoiDung), [
                'choice' => 'Tán thành',
            ])->assertSessionHas('error');
        $this->assertSame(0, DB::table('ket_qua_bieu_quyet')->where('MaNoiDung', $pendingVote->MaNoiDung)->count());

        // Backend chặn đăng ký ủy quyền trên phiên họp đã kết thúc
        $this->actingAs($secretary)
            ->post(route('votes.delegations.store'), [
                'MaPhienHop' => $meeting->MaPhienHop,
                'MaThanhVienUyQuyen' => $members[0]->MaThanhVien,
                'MaThanhVienNhanUyQuyen' => $members[1]->MaThanhVien,
                'PhamViUyQuyen' => 'Ủy quyền sau đóng phiên',
                'NgayUyQuyen' => now()->toDateString(),
            ])->assertSessionHas('error');

        // Kiểm tra API trả 422 khi thao tác trên phiên họp đã kết thúc
        \Laravel\Sanctum\Sanctum::actingAs($secretary);
        $this->postJson("/api/v1/meetings/{$meeting->MaPhienHop}/votings", [
            'agenda_id' => $agenda->MaChuongTrinh,
            'title' => 'API tạo biểu quyết sau đóng phiên ' . uniqid(),
        ])->assertStatus(422);

        $this->postJson("/api/v1/votings/{$pendingVote->MaNoiDung}/open")
            ->assertStatus(422);

        \Laravel\Sanctum\Sanctum::actingAs($voter);
        $this->postJson("/api/v1/votings/{$pendingVote->MaNoiDung}/vote", [
            'choice' => 'Tán thành',
        ])->assertStatus(422);

        $this->postJson("/api/v1/meetings/{$meeting->MaPhienHop}/authorizations", [
            'authorizer_member_id' => $members[0]->MaThanhVien,
            'authorized_member_id' => $members[1]->MaThanhVien,
        ])->assertStatus(422);
    }
}
