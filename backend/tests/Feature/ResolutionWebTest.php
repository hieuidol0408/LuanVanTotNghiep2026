<?php

namespace Tests\Feature;

use App\Models\NghiQuyet;
use App\Models\PhienHop;
use App\Models\User;
use Tests\TestCase;

class ResolutionWebTest extends TestCase
{
    /**
     * 1. Danh sách Nghị quyết hiển thị thành công với bộ lọc và danh sách dữ liệu.
     */
    public function test_resolutions_index_renders_successfully(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $response = $this->get(route('resolutions.index'));

        $response->assertStatus(200);
        $response->assertSee('Nghị quyết Hội đồng trường STU');
        $response->assertSee('Trạng thái');
        $response->assertSee('Phiên họp');
        $response->assertSee('Ghi nhận số ngày ban hành nghị quyết');
    }

    /**
     * 2. Biểu mẫu soạn thảo Nghị quyết mới hiển thị đầy đủ các trường nghiệp vụ.
     */
    public function test_resolutions_create_renders_form(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $response = $this->get(route('resolutions.create'));

        $response->assertStatus(200);
        $response->assertSee('Ghi Nhận Số Ngày Ban Hành Nghị Quyết');
        $response->assertSee('Số hiệu Nghị quyết');
        $response->assertSee('Trích yếu');
        $response->assertSee('Nội dung nghị quyết');
        $response->assertSee('Kỳ họp Hội đồng trường ban hành');
    }

    /**
     * 3. Lưu Nghị quyết mới (Dự thảo) thành công và liên kết phiên họp.
     */
    public function test_resolutions_store_creates_draft_resolution(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $meeting = PhienHop::ended()->firstOrFail();
        $soNq = 'TEST-NQ-' . uniqid();

        $response = $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => $soNq,
            'TrichYeu' => 'Nghị quyết kiểm thử tự động lưu dự thảo ' . uniqid(),
            'NoiDung' => "QUYẾT NGHỊ:\nĐiều 1. Thông qua chủ trương kiểm thử tự động.",
            'MaPhienHop' => $meeting->MaPhienHop,
            'NgayBanHanh' => now()->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $resolution = NghiQuyet::where('SoNghiQuyet', $soNq)->first();
        $this->assertNotNull($resolution);
        $this->assertEquals('Dự thảo', $resolution->TrangThai);
    }

    /**
     * 4. Xem chi tiết toàn văn Nghị quyết & danh sách nhiệm vụ phân rã.
     */
    public function test_resolutions_show_renders_full_text_and_tasks(): void
    {
        $resolution = NghiQuyet::first();
        if (! $resolution) {
            $this->markTestSkipped('Chưa có Nghị quyết trong CSDL.');
        }

        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $response = $this->get(route('resolutions.show', $resolution->MaNghiQuyet));

        $response->assertStatus(200);
        $response->assertSee($resolution->SoNghiQuyet);
        $response->assertSee('Các Nhiệm vụ phân rã thi hành');
        $response->assertSee('Tiến độ Thực hiện Nghị quyết');
    }

    /**
     * 5. Chủ tịch Hội đồng trường ký ban hành Nghị quyết.
     */
    public function test_resolutions_chair_can_sign_resolution(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $resolution = NghiQuyet::first();
        if (! $resolution) {
            $this->markTestSkipped('Chưa có Nghị quyết.');
        }

        $response = $this->post(route('resolutions.sign', $resolution->MaNghiQuyet));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $resolution->refresh();
        $this->assertEquals('Đã ký ban hành', $resolution->TrangThai);
    }

    /**
     * 6. Thư ký / Chủ tịch công bố hiệu lực thi hành Nghị quyết toàn trường.
     */
    public function test_resolutions_secretary_can_publish_resolution(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $resolution = NghiQuyet::first();
        if (! $resolution) {
            $this->markTestSkipped('Chưa có Nghị quyết.');
        }

        $response = $this->post(route('resolutions.publish', $resolution->MaNghiQuyet));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $resolution->refresh();
        $this->assertEquals('Đã công bố hiệu lực', $resolution->TrangThai);
    }

    /**
     * 7. Đại diện đơn vị (UNIT_REP) không được phép ký ban hành Nghị quyết.
     */
    public function test_resolutions_unauthorized_unit_rep_cannot_sign(): void
    {
        $unitRep = User::where('email', 'daotao@stu.edu.vn')->first();
        if (! $unitRep) {
            $this->markTestSkipped('Chưa có tài khoản UNIT_REP.');
        }

        $this->actingAs($unitRep);

        $resolution = NghiQuyet::first();
        if (! $resolution) {
            $this->markTestSkipped('Chưa có Nghị quyết.');
        }

        $response = $this->post(route('resolutions.sign', $resolution->MaNghiQuyet));

        $response->assertSessionHas('error');
    }

    /**
     * 8. Nghiệp vụ Buổi 13: Chặn tạo từ phiên chưa kết thúc, ẩn nghị quyết phiên chưa kết thúc, chỉ cho phép PDF và chặn gắn hồ sơ khác phiên.
     */
    public function test_resolutions_enforce_ended_meeting_pdf_only_and_same_meeting_dossier(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $openMeeting = PhienHop::notEnded()->firstOrFail();
        $endedMeeting = PhienHop::ended()->firstOrFail();

        // 1. Chặn tạo khi phiên chưa kết thúc
        $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => '99/NQ-BLOCK-OPEN-' . uniqid(),
            'TrichYeu' => 'Nghị quyết không hợp lệ từ phiên chưa kết thúc ' . uniqid(),
            'NoiDung' => 'Điều 1. Nội dung.',
            'MaPhienHop' => $openMeeting->MaPhienHop,
            'NgayBanHanh' => now()->toDateString(),
        ])->assertSessionHasErrors('MaPhienHop');

        // 2. Nghị quyết gắn phiên chưa kết thúc không hiển thị trên /resolutions
        $hiddenSoNq = '99/NQ-HIDDEN-OPEN-' . uniqid();
        NghiQuyet::create([
            'SoNghiQuyet' => $hiddenSoNq,
            'TrichYeu' => 'Nghị quyết thuộc phiên chưa kết thúc ' . uniqid(),
            'NoiDung' => 'Điều 1. Nội dung ẩn.',
            'MaPhienHop' => $openMeeting->MaPhienHop,
            'NgayBanHanh' => now()->toDateString(),
            'TrangThai' => 'Dự thảo',
        ]);

        $this->get(route('resolutions.index', ['per_page' => 50]))
            ->assertOk()
            ->assertDontSee($hiddenSoNq);

        // 3. Chặn file Word (.docx), chỉ nhận PDF
        $docx = \Illuminate\Http\UploadedFile::fake()->create('van_ban_nghi_quyet.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => '99/NQ-DOCX-' . uniqid(),
            'TrichYeu' => 'Nghị quyết đính kèm file Word ' . uniqid(),
            'NoiDung' => 'Điều 1. Nội dung.',
            'MaPhienHop' => $endedMeeting->MaPhienHop,
            'NgayBanHanh' => now()->toDateString(),
            'files' => [$docx],
        ])->assertSessionHasErrors('files.0');

        // 4. Chặn gắn hồ sơ thuộc phiên họp khác
        $otherAgenda = \App\Models\ChuongTrinhHop::where('MaPhienHop', '!=', $endedMeeting->MaPhienHop)
            ->whereNotNull('MaHoSo')
            ->first();
        if ($otherAgenda) {
            $belongsToEnded = \App\Models\ChuongTrinhHop::where('MaPhienHop', $endedMeeting->MaPhienHop)
                ->where('MaHoSo', $otherAgenda->MaHoSo)
                ->exists();
            if (! $belongsToEnded) {
                $this->post(route('resolutions.store'), [
                    'SoNghiQuyet' => '99/NQ-OTHER-DOS-' . uniqid(),
                    'TrichYeu' => 'Nghị quyết gắn hồ sơ khác phiên ' . uniqid(),
                    'NoiDung' => 'Điều 1. Nội dung.',
                    'MaPhienHop' => $endedMeeting->MaPhienHop,
                    'NgayBanHanh' => now()->toDateString(),
                    'dossier_ids' => [$otherAgenda->MaHoSo],
                ])->assertSessionHasErrors('dossier_ids');
            }
        }
    }

    /**
     * 9. Dropdown lập Nghị quyết chỉ liệt kê các phiên họp đã kết thúc;
     *    Tab 7 của phiên họp chưa kết thúc hiển thị cảnh báo đỏ yêu cầu kết thúc phiên trước.
     */
    public function test_unended_meeting_excluded_from_resolution_dropdown_and_warned_on_meeting_tab(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $openMeeting = PhienHop::notEnded()->firstOrFail();

        // Tab 7 trên chi tiết phiên họp chưa kết thúc hiện cảnh báo đỏ
        $this->get(route('meetings.show', ['id' => $openMeeting->MaPhienHop, 'tab' => 'resolutions']))
            ->assertOk()
            ->assertSee('Phiên họp chưa kết thúc — Không thể ban hành Nghị quyết')
            ->assertSee('Kết thúc phiên họp ngay');

        // Form tạo Nghị quyết chỉ hiện phiên họp đã kết thúc (không có nhóm phiên chưa kết thúc)
        $this->get(route('resolutions.create'))
            ->assertOk()
            ->assertDontSee('Phiên họp chưa kết thúc (không thể lập Nghị quyết)')
            ->assertDontSee('[Chưa kết thúc]');
    }
}
