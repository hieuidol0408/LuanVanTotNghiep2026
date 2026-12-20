<?php

namespace Tests\Feature;

use App\Models\BaoCao;
use App\Models\ChuongTrinhHop;
use App\Models\DonVi;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\NoiDungBieuQuyet;
use App\Models\PhanCongNhiemVu;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BuoiCuoiAdvisorFixesWebTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
    }

    /**
     * Mục 1: Cảnh báo Phiên họp đã quá ngày (NgayHop < hôm nay) nhưng chưa kết thúc trên trang Phiên họp & Dashboard.
     */
    public function test_overdue_unended_meetings_show_warning_banner_on_meetings_and_dashboard(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $pastMeeting = PhienHop::create([
            'TenPhienHop' => 'Phiên họp quá ngày chưa đóng ' . uniqid(),
            'NgayHop' => now()->subDays(3)->toDateString(),
            'ThoiGianBatDau' => now()->subDays(3)->setTime(8, 30),
            'ThoiGianKetThuc' => null,
            'DiaDiem' => 'Phòng họp A101',
            'HinhThuc' => 'Trực tiếp',
            'TrangThai' => 'Sắp diễn ra',
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        $this->get(route('meetings.index'))
            ->assertOk()
            ->assertSee('Cảnh báo phiên họp đã quá ngày nhưng chưa kết thúc')
            ->assertSee($pastMeeting->TenPhienHop);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cảnh báo phiên họp đã quá ngày nhưng chưa kết thúc')
            ->assertSee($pastMeeting->TenPhienHop);
    }

    /**
     * Mục 2: Ô Số hiệu Nghị quyết không tự điền sẵn (để người dùng tự gõ) và 1 phiên họp tạo được nhiều nghị quyết không bị JS tự gán trùng Trích yếu.
     */
    public function test_resolution_number_is_manual_blank_and_same_meeting_allows_multiple_resolutions(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        // Kiểm tra trên cả trang danh sách (modal) và trang tạo mới: ô SoNghiQuyet để trống value=""
        $indexHtml = $this->get(route('resolutions.index'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/name="SoNghiQuyet"[^>]*value="[^"]+"/u', $indexHtml);
        $this->assertStringNotContainsString("modalTrichYeu.value = 'Nghị quyết thông qua tại phiên họp:", $indexHtml);

        $createHtml = $this->get(route('resolutions.create'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/name="SoNghiQuyet"[^>]*value="[^"]+"/u', $createHtml);

        // Cùng 1 phiên họp đã kết thúc ban hành 2 nghị quyết liên tiếp thành công
        $endedMeeting = PhienHop::ended()->firstOrFail();
        $code1 = '91/NQ-HĐT-' . substr(uniqid(), -4);
        $code2 = '92/NQ-HĐT-' . substr(uniqid(), -4);

        $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => $code1,
            'NgayBanHanh' => now()->toDateString(),
            'MaPhienHop' => $endedMeeting->MaPhienHop,
            'TrichYeu' => 'Nghị quyết thứ nhất của phiên họp ' . uniqid(),
            'NoiDung' => 'Điều 1. Nội dung nghị quyết thứ nhất.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => $code2,
            'NgayBanHanh' => now()->toDateString(),
            'MaPhienHop' => $endedMeeting->MaPhienHop,
            'TrichYeu' => 'Nghị quyết thứ hai của cùng phiên họp ' . uniqid(),
            'NoiDung' => 'Điều 1. Nội dung nghị quyết thứ hai.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertEquals(
            2,
            NghiQuyet::where('MaPhienHop', $endedMeeting->MaPhienHop)->whereIn('SoNghiQuyet', [$code1, $code2])->count()
        );
    }

    /**
     * Mục 3: Form Tạo Nhiệm vụ bỏ phần tick Đơn vị phối hợp và Backend chặn cứng trùng Đơn vị Chủ trì == Đơn vị Phối hợp.
     */
    public function test_task_create_form_removes_cooperating_units_and_backend_blocks_same_lead_and_coop_unit(): void
    {
        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $this->actingAs($rector);

        $this->get(route('tasks.create'))
            ->assertOk()
            ->assertDontSee('phoi_hop_don_vi_ids[]', false);

        $tasksIndexHtml = $this->get(route('tasks.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="phoi_hop_don_vi_ids[]"', $tasksIndexHtml);

        // Backend chặn nếu gửi trùng đơn vị chủ trì vào mảng đơn vị phối hợp hoặc thêm phân công phối hợp trùng chủ trì
        $res = NghiQuyet::availableForTaskAssignment()->firstOrFail();
        $dept = DonVi::firstOrFail();

        $dupStore = $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ kiểm tra trùng đơn vị ' . uniqid(),
            'NoiDung' => 'Mô tả nhiệm vụ kiểm tra trùng đơn vị.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'chu_tri_don_vi_id' => $dept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'Trưởng đơn vị A',
            'phoi_hop_don_vi_ids' => [$dept->MaDonVi],
        ]);
        $dupStore->assertSessionHasErrors(['phoi_hop_don_vi_ids']);
    }

    /**
     * Mục 4: Biểu quyết cho phép chọn tài liệu từ đúng Phiên họp đó (meeting_doc_ids[]) và chặn gắn tài liệu của phiên họp khác.
     */
    public function test_vote_selects_documents_scoped_to_its_meeting_and_blocks_outside_documents(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $meeting1 = PhienHop::with('chuongTrinhHop')->whereHas('chuongTrinhHop')->orderBy('MaPhienHop')->firstOrFail();
        $agenda1 = $meeting1->chuongTrinhHop->first();

        $docInMeeting = TaiLieu::create([
            'TenTaiLieu' => 'Tài liệu thuộc phiên 1 ' . uniqid(),
            'LoaiTaiLieu' => 'Tài liệu hồ sơ trình',
            'DuongDan' => '/storage/documents/meetings/m1.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 10240,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);
        DB::table('tai_lieu_phien_hop')->insert([
            'MaTaiLieu' => $docInMeeting->MaTaiLieu,
            'MaPhienHop' => $meeting1->MaPhienHop,
        ]);

        $docOutside = TaiLieu::create([
            'TenTaiLieu' => 'Tài liệu phiên khác ' . uniqid(),
            'LoaiTaiLieu' => 'Tài liệu chung',
            'DuongDan' => '/storage/documents/meetings/other.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 10240,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        // Gắn tài liệu ngoài phiên họp -> bị chặn lỗi meeting_doc_ids
        $badRes = $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda1->MaChuongTrinh,
            'NoiDung' => 'Biểu quyết thử gắn sai tài liệu ' . uniqid(),
            'meeting_doc_ids' => [$docOutside->MaTaiLieu],
        ]);
        $badRes->assertSessionHasErrors(['meeting_doc_ids']);

        // Gắn tài liệu thuộc đúng phiên họp -> thành công và lưu vào tai_lieu_bieu_quyet
        $voteContent = 'Biểu quyết gắn đúng tài liệu phiên họp ' . uniqid();
        $okRes = $this->post(route('votes.store'), [
            'MaChuongTrinh' => $agenda1->MaChuongTrinh,
            'NoiDung' => $voteContent,
            'meeting_doc_ids' => [$docInMeeting->MaTaiLieu],
        ]);
        $okRes->assertSessionHasNoErrors()->assertRedirect();

        $createdVote = NoiDungBieuQuyet::where('NoiDung', $voteContent)->firstOrFail();
        $this->assertDatabaseHas('tai_lieu_bieu_quyet', [
            'MaNoiDung' => $createdVote->MaNoiDung,
            'MaTaiLieu' => $docInMeeting->MaTaiLieu,
        ]);
    }

    /**
     * Mục 5: Chương trình họp (Tab 4 Phiên họp & Trang /agendas) hiển thị trực tiếp Kết quả Biểu quyết và link tới trang chi tiết biểu quyết.
     */
    public function test_agenda_displays_direct_voting_results_and_link(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($chair);

        $meeting = PhienHop::with('chuongTrinhHop')->whereHas('chuongTrinhHop')->firstOrFail();
        $agenda = $meeting->chuongTrinhHop->first();

        $vote = NoiDungBieuQuyet::create([
            'NoiDung' => 'Biểu quyết kiểm tra hiển thị trên chương trình ' . uniqid(),
            'ThoiGianMo' => now()->subMinutes(20),
            'ThoiGianDong' => now()->subMinutes(5),
            'TrangThai' => 'Đã đóng',
            'KetQua' => 'Không thông qua',
            'MaChuongTrinh' => $agenda->MaChuongTrinh,
        ]);

        $voteUrl = route('votes.show', $vote->MaNoiDung);

        $this->get(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'agenda']))
            ->assertOk()
            ->assertSee('#BQ-' . $vote->MaNoiDung)
            ->assertSee('Không thông qua')
            ->assertSee($voteUrl, false);

        $this->get(route('agendas.index'))
            ->assertOk()
            ->assertSee('#BQ-' . $vote->MaNoiDung)
            ->assertSee('Không thông qua')
            ->assertSee($voteUrl, false);
    }

    /**
     * Mục 6: Trang Theo dõi thực hiện Nghị quyết (/tasks) hiển thị rõ 3 Form (NHIEM_VU, PHAN_CONG_NHIEM_VU, BAO_CAO)
     *        và bảng truy xuất chuỗi khóa ngoại NGHI_QUYET -> NHIEM_VU -> PHAN_CONG_NHIEM_VU -> BAO_CAO mới nhất (% tiến độ).
     */
    public function test_tasks_page_displays_three_forms_and_fk_chain_resolution_progress_lookup(): void
    {
        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $this->actingAs($rector);

        $res = NghiQuyet::availableForTaskAssignment()->firstOrFail();
        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ truy vết chuỗi khóa ngoại ' . uniqid(),
            'NoiDung' => 'Nội dung kiểm tra chuỗi khóa ngoại.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(20)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $rector->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Chánh Văn phòng',
        ]);
        $report = BaoCao::create([
            'MaPhanCong' => $assignment->MaPhanCong,
            'MaNguoiDung' => $rector->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 68,
            'NoiDung' => 'Báo cáo tiến độ mới nhất đạt 68%.',
            'NoiDungTienDo' => 'Báo cáo tiến độ mới nhất đạt 68%.',
            'TrangThaiXacNhan' => 'APPROVED',
            'NgayXacNhan' => now()->toDateString(),
        ]);

        $this->get(route('tasks.index', ['resolution_id' => $res->MaNghiQuyet]))
            ->assertOk()
            ->assertSee('Truy xuất tiến độ Nghị quyết theo chuỗi khóa ngoại')
            ->assertSee('#NV-' . str_pad((string) $task->MaNhiemVu, 3, '0', STR_PAD_LEFT))
            ->assertSee('#PC-' . $assignment->MaPhanCong)
            ->assertSee('#BC-' . $report->MaBaoCao)
            ->assertSee('68%');
    }

    /**
     * Kiểm tra bổ sung:
     * - currentProgress() trả về 0% nếu toàn bộ báo cáo đều bị REJECTED.
     * - Trang /tasks/assignments có nút/route Sửa từng dòng (PUT /tasks/assignments/{id}) và chặn trùng đơn vị.
     * - Modal sửa nhiệm vụ (/tasks/{id}) không còn checkbox phoi_hop_don_vi_ids[].
     */
    public function test_rejected_only_reports_return_zero_progress_assignment_update_and_edit_modal_clean(): void
    {
        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $this->actingAs($rector);

        $res = NghiQuyet::availableForTaskAssignment()->firstOrFail();
        $depts = DonVi::orderBy('MaDonVi')->take(2)->get();
        $leadDept = $depts[0];
        $coopDept = $depts[1];

        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ kiểm tra báo cáo bị từ chối ' . uniqid(),
            'NoiDung' => 'Nội dung kiểm tra.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $leadPc = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $leadDept->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Trưởng đơn vị chủ trì',
        ]);
        $coopPc = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $coopDept->MaDonVi,
            'VaiTroThucHien' => 'PHỐI HỢP',
            'TrangThaiThucHien' => 'Chưa thực hiện',
            'TenNguoiPhuTrach' => 'Phụ trách phối hợp',
        ]);
        BaoCao::create([
            'MaPhanCong' => $leadPc->MaPhanCong,
            'MaNguoiDung' => $rector->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 75,
            'NoiDung' => 'Báo cáo bị từ chối.',
            'NoiDungTienDo' => 'Báo cáo bị từ chối.',
            'TrangThaiXacNhan' => 'REJECTED',
        ]);

        // Chỉ có báo cáo REJECTED -> tiến độ phải là 0%
        $this->assertSame(0, $task->fresh(['phanCongNhiemVu.baoCao'])->currentProgress());

        // Modal sửa nhiệm vụ không còn checkbox phoi_hop_don_vi_ids[]
        $this->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertDontSee('name="phoi_hop_don_vi_ids[]"', false);

        // Chặn cập nhật trùng đơn vị trên dòng phân công
        $this->put(route('tasks.assignments.update', $coopPc->MaPhanCong), [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $leadDept->MaDonVi,
            'VaiTroThucHien' => 'Đơn vị phối hợp',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Thử trùng đơn vị',
        ])->assertSessionHasErrors(['MaDonVi']);

        // Cập nhật hợp lệ dòng phân công phối hợp
        $this->put(route('tasks.assignments.update', $coopPc->MaPhanCong), [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $coopDept->MaDonVi,
            'VaiTroThucHien' => 'Đơn vị phối hợp',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Cán bộ mới cập nhật',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $coopPc->refresh();
        $this->assertSame('Đang thực hiện', $coopPc->TrangThaiThucHien);
        $this->assertSame('Cán bộ mới cập nhật', $coopPc->TenNguoiPhuTrach);

        // Trang danh sách phân công hiển thị modal Sửa
        $this->get(route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]))
            ->assertOk()
            ->assertSee('editAssignmentModal-' . $coopPc->MaPhanCong, false);
    }

    /**
     * Kiểm tra hồi quy 3 lỗi nhỏ sau đợt rà soát cuối:
     * 1. phienhop/chitiet.blade.php không mở nhầm createMeetingResolutionModal khi lỗi NoiDung chung.
     * 2. Bảng truy xuất chuỗi khóa ngoại /tasks không hiện % của báo cáo đã bị từ chối khi không có báo cáo hợp lệ.
     * 3. Chặn đổi ngược trạng thái review() và chặn ẩn/đưa hồ sơ 'Đầy đủ' qua REST API.
     */
    public function test_regression_fixes_modal_flag_rejected_fk_row_review_guard_and_api_parity(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        // 1. Chi tiết phiên họp dùng cờ _form_modal thay vì bắt lỗi NoiDung chung
        $endedMeeting = PhienHop::ended()->firstOrFail();
        $meetingHtml = $this->get(route('meetings.show', $endedMeeting->MaPhienHop))->assertOk()->getContent();
        $this->assertStringContainsString('name="_form_modal" value="createMeetingResolutionModal"', $meetingHtml);
        $this->assertStringNotContainsString("hasAny(['SoNghiQuyet', 'TrichYeu', 'NoiDung'", $meetingHtml);

        // 2. Bảng FK /tasks không hiện #BC-... (75%) khi chỉ có báo cáo bị từ chối / yêu cầu bổ sung
        $res = NghiQuyet::availableForTaskAssignment()->firstOrFail();
        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ kiểm tra hiển thị FK khi bị từ chối ' . uniqid(),
            'NoiDung' => 'Kiểm tra cột 4 và cột 5 khớp nhau 0%.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $pc = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $secretary->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Phụ trách test',
        ]);
        $rejectedReport = BaoCao::create([
            'MaPhanCong' => $pc->MaPhanCong,
            'MaNguoiDung' => $secretary->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 75,
            'NoiDung' => 'Báo cáo chưa đạt.',
            'NoiDungTienDo' => 'Báo cáo chưa đạt.',
            'TrangThaiXacNhan' => 'Yêu cầu bổ sung',
        ]);

        $this->get(route('tasks.index', ['resolution_id' => $res->MaNghiQuyet]))
            ->assertOk()
            ->assertSee('Chưa có báo cáo hợp lệ (0% — đã từ chối/yêu cầu bổ sung)')
            ->assertDontSee('#BC-' . $rejectedReport->MaBaoCao);

        // 3. Chặn đổi ngược trạng thái review() với hồ sơ đã nằm trong chương trình họp
        $openMeeting = PhienHop::notEnded()->orderBy('MaPhienHop')->firstOrFail();
        $scheduledDossier = \App\Models\HoSoTrinh::create([
            'TieuDe' => 'Hồ sơ đã xếp lịch kiểm tra review ' . uniqid(),
            'NoiDungTomTat' => 'Nội dung kiểm tra khóa review.',
            'NgayTrinh' => now()->toDateString(),
            'LinhVuc' => 'Đào tạo',
            'TrangThai' => 'Đã xếp lịch',
            'MaDonVi' => $secretary->MaDonVi,
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);
        ChuongTrinhHop::create([
            'ThuTu' => ((int) ChuongTrinhHop::where('MaPhienHop', $openMeeting->MaPhienHop)->max('ThuTu')) + 1,
            'TrangThai' => 'Chưa xem xét',
            'NoiDung' => $scheduledDossier->TieuDe,
            'MaPhienHop' => $openMeeting->MaPhienHop,
            'MaHoSo' => $scheduledDossier->MaHoSo,
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        $this->post(route('submissions.review', $scheduledDossier->MaHoSo), [
            'decision' => 'COMPLETE',
        ])->assertSessionHas('error');
        $this->assertSame('Đã xếp lịch', $scheduledDossier->fresh()->TrangThai);

        // 4. REST API chặn ẩn hồ sơ đã đưa vào chương trình họp & chặn đưa hồ sơ 'Đầy đủ' vào họp
        $token = $secretary->createToken('test-parity')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/dossiers/' . $scheduledDossier->MaHoSo)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $completeOnlyDossier = \App\Models\HoSoTrinh::create([
            'TieuDe' => 'Hồ sơ mới đầy đủ chưa đủ điều kiện ' . uniqid(),
            'NoiDungTomTat' => 'Chưa chốt đủ điều kiện.',
            'NgayTrinh' => now()->toDateString(),
            'LinhVuc' => 'Đào tạo',
            'TrangThai' => 'Đầy đủ',
            'MaDonVi' => $secretary->MaDonVi,
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/meetings/' . $openMeeting->MaPhienHop . '/agendas', [
                'title' => 'Thử gắn hồ sơ đầy đủ qua API',
                'dossier_id' => $completeOnlyDossier->MaHoSo,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
