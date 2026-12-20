<?php

namespace Tests\Feature;

use App\Models\BaoCao;
use App\Models\DonVi;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskReportWebTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * 1. Danh sách báo cáo tiến độ hiển thị thành công; chỉ EXECUTING_UNIT thấy nút Nộp báo cáo tiến độ.
     */
    public function test_task_reports_index_renders_successfully(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $response = $this->get(route('task-reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Báo cáo Tiến độ &amp; Đôn đốc Thực hiện', false);
        $response->assertSee('Trạng thái thẩm định');
        $response->assertSee('Đơn vị thực hiện');
        $response->assertDontSee('Nộp báo cáo tiến độ');

        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $this->actingAs($execUnit)
            ->get(route('task-reports.index'))
            ->assertOk()
            ->assertSee('Nộp báo cáo tiến độ');
    }

    /**
     * 2. Form nộp báo cáo tiến độ chỉ mở cho EXECUTING_UNIT được giao, chặn CHAIR/SECRETARY/ADMIN/RECTOR_OFFICE.
     */
    public function test_task_reports_create_renders_form_for_executing_unit_only(): void
    {
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();
        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ kiểm tra tiến độ đơn vị chủ trì ' . uniqid(),
            'NoiDung' => 'Nội dung thực hiện kiểm tra biểu mẫu nộp báo cáo.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(20)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $execUnit->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Nguyễn Phụ Trách',
        ]);

        // Thư ký / Chủ tịch / Admin / Văn phòng HT bị chặn mở form nộp báo cáo
        foreach (['thuky_hdt@stu.edu.vn', 'chutich_hdt@stu.edu.vn', 'admin@stu.edu.vn', 'vphieutruong@stu.edu.vn'] as $email) {
            $nonExec = User::where('email', $email)->firstOrFail();
            $this->actingAs($nonExec)
                ->get(route('task-reports.create', ['task_id' => $task->MaNhiemVu]))
                ->assertRedirect(route('task-reports.index'));
            $this->post(route('task-reports.store'), [
                'MaPhanCong' => $assignment->MaPhanCong,
                'TienDo' => 50,
                'NoiDung' => 'Thử nộp không đúng vai trò.',
            ])->assertSessionHas('error');
        }

        $this->actingAs($execUnit);
        $response = $this->get(route('task-reports.create', ['task_id' => $task->MaNhiemVu]));

        $response->assertStatus(200);
        $response->assertSee('Nộp Báo cáo Tiến độ Nhiệm vụ');
        $response->assertSee('Nhiệm vụ được phân công');
        $response->assertSee('Tỷ lệ tiến độ hoàn thành (%)');
        $response->assertSee('Nội dung công việc đã thực hiện');
        $response->assertSee('Khó khăn, vướng mắc');
    }

    /**
     * 3. Đơn vị thực hiện (CHỦ TRÌ) nộp báo cáo tiến độ thành công.
     */
    public function test_task_reports_store_creates_report(): void
    {
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $this->actingAs($execUnit);

        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();
        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ test store report ' . uniqid(),
            'NoiDung' => 'Nội dung thực hiện nhiệm vụ kiểm tra',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'TrangThai' => 'ASSIGNED',
        ]);
        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $execUnit->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Chưa thực hiện',
            'TenNguoiPhuTrach' => 'Trưởng khoa CNTT',
        ]);

        $data = [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 65,
            'NoiDung' => 'Đã hoàn thành giai đoạn 1 khảo sát thực tế và tổng hợp dữ liệu khảo sát từ các khoa.',
            'NoiDungKhoKhan' => 'Cần hỗ trợ thêm tài chính và giải ngân theo tiến độ hợp đồng.',
        ];

        $response = $this->post(route('task-reports.store'), $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $report = BaoCao::where('MaPhanCong', $assignment->MaPhanCong)
            ->where('TienDo', 65)
            ->first();
        $this->assertNotNull($report);
        $this->assertEquals('Chờ kiểm tra', $report->TrangThaiXacNhan);
    }

    /**
     * 4. Thư ký duyệt báo cáo đạt 100% -> Tự động nghiệm thu hoàn thành nhiệm vụ (BR-10).
     */
    public function test_task_reports_review_approve_completes_task_when_100_percent(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $res = NghiQuyet::first();
        $task = NhiemVu::create([
            'MaNghiQuyet' => $res ? $res->MaNghiQuyet : null,
            'TenNhiemVu' => 'Nhiệm vụ hoàn thành 100%',
            'NoiDung' => 'Nội dung thực hiện nhiệm vụ hoàn thành 100%',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(5)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $dept = DonVi::first();
        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $dept->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Trưởng ban',
        ]);

        $report = BaoCao::create([
            'MaPhanCong' => $assignment->MaPhanCong,
            'MaNguoiDung' => $secretary->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 100,
            'NoiDung' => 'Nhiệm vụ đã hoàn tất toàn bộ các hạng mục công việc nghiệm thu.',
            'TrangThaiXacNhan' => 'Chờ kiểm tra',
        ]);

        $response = $this->post(route('task-reports.review', $report->MaBaoCao), [
            'action' => 'approve',
            'GhiChu' => 'Đạt chất lượng theo đúng chỉ đạo của Hội đồng trường.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $report->refresh();
        $this->assertEquals('APPROVED', $report->TrangThaiXacNhan);
        $this->assertNotNull($report->NgayXacNhan);

        $assignment->refresh();
        $this->assertEquals('Hoàn tất', $assignment->TrangThaiThucHien);

        $task->refresh();
        $this->assertEquals('COMPLETED', $task->TrangThai);
        $this->assertNotNull($task->NgayXacNhanHoanThanh);
    }

    /**
     * 5. Thẩm định từ chối/yêu cầu bổ sung báo cáo.
     */
    public function test_task_reports_review_reject_requests_revision(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $assignment = PhanCongNhiemVu::first();
        $report = BaoCao::create([
            'MaPhanCong' => $assignment->MaPhanCong,
            'MaNguoiDung' => $chair->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 40,
            'NoiDung' => 'Báo cáo sơ bộ',
            'TrangThaiXacNhan' => 'Chờ kiểm tra',
        ]);

        $response = $this->post(route('task-reports.review', $report->MaBaoCao), [
            'action' => 'reject',
            'GhiChu' => 'Số liệu khảo sát chưa đầy đủ, đề nghị bổ sung bảng chi tiết các khoa.',
        ]);

        $response->assertSessionHasNoErrors();
        $report->refresh();
        $this->assertEquals('REJECTED', $report->TrangThaiXacNhan);
        $this->assertEquals('Số liệu khảo sát chưa đầy đủ, đề nghị bổ sung bảng chi tiết các khoa.', $report->GhiChu);
    }

    /**
     * 6. Kiểm tra ràng buộc BR-10: Tiến độ phải từ 0 đến 100%.
     */
    public function test_task_reports_validation_progress_range(): void
    {
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $this->actingAs($execUnit);

        $assignment = PhanCongNhiemVu::where('MaDonVi', $execUnit->MaDonVi)->first();
        if (! $assignment) {
            $res = NghiQuyet::fromEndedMeetings()->firstOrFail();
            $task = NhiemVu::create([
                'MaNghiQuyet' => $res->MaNghiQuyet,
                'TenNhiemVu' => 'Nhiệm vụ validation tiến độ ' . uniqid(),
                'NoiDung' => 'Nội dung kiểm tra.',
                'NgayGiao' => now()->toDateString(),
                'NgayHoanThanh' => now()->addDays(15)->toDateString(),
                'TrangThai' => 'IN_PROGRESS',
            ]);
            $assignment = PhanCongNhiemVu::create([
                'MaNhiemVu' => $task->MaNhiemVu,
                'MaDonVi' => $execUnit->MaDonVi,
                'VaiTroThucHien' => 'CHỦ TRÌ',
                'TrangThaiThucHien' => 'Đang thực hiện',
                'TenNguoiPhuTrach' => 'Trưởng đơn vị',
            ]);
        }

        // Test tiến độ > 100%
        $response = $this->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 150,
            'NoiDung' => 'Test invalid progress',
        ]);
        $response->assertSessionHasErrors('TienDo');

        // Test tiến độ < 0%
        $response2 = $this->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => -10,
            'NoiDung' => 'Test negative progress',
        ]);
        $response2->assertSessionHasErrors('TienDo');
    }

    /**
     * 7. Phương án 2: Đơn vị được giao CHỦ TRÌ (kể cả RECTOR_OFFICE) nộp được báo cáo + minh chứng
     *    và thấy nút "Nộp báo cáo bổ sung & Minh chứng" ngay trên trang chi tiết báo cáo REJECTED.
     */
    public function test_lead_rector_office_can_submit_supplement_evidence_on_rejected_report(): void
    {
        Storage::fake('public');

        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();

        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ VP Hiệu trưởng chủ trì ' . uniqid(),
            'NoiDung' => 'Nội dung kiểm tra nộp bổ sung minh chứng.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);

        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $rector->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Văn phòng Hiệu trưởng STU',
        ]);

        $rejectedReport = BaoCao::create([
            'MaPhanCong' => $assignment->MaPhanCong,
            'MaNguoiDung' => $rector->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 50,
            'NoiDung' => 'Cập nhật tiến độ thực hiện nhiệm vụ đạt 50% (đồng bộ từ Nhiệm vụ phân công).',
            'TrangThaiXacNhan' => 'REJECTED',
            'NgayXacNhan' => now()->toDateString(),
            'GhiChu' => 'Vui lòng đính kèm biên bản minh chứng.',
        ]);

        $this->actingAs($rector);

        // Trang chi tiết nhiệm vụ & chi tiết báo cáo REJECTED đều hiện nút nộp minh chứng
        $this->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertSee('Nộp báo cáo tiến độ');

        $this->get(route('task-reports.show', $rejectedReport->MaBaoCao))
            ->assertOk()
            ->assertSee('Nộp báo cáo bổ sung')
            ->assertSee('supplementReportModal');

        // Upload báo cáo bổ sung kèm tệp minh chứng PDF
        $file = UploadedFile::fake()->create('minh_chung_bo_sung.pdf', 120, 'application/pdf');
        $postRes = $this->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 75,
            'NoiDung' => 'Đã bổ sung biên bản nghiệm thu và minh chứng chi tiết.',
            'file_minh_chung' => $file,
        ]);

        $postRes->assertSessionHasNoErrors();
        $postRes->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        $newReport = BaoCao::where('MaPhanCong', $assignment->MaPhanCong)
            ->where('TienDo', 75)
            ->with('taiLieu')
            ->first();

        $this->assertNotNull($newReport);
        $this->assertEquals('Chờ kiểm tra', $newReport->TrangThaiXacNhan);
        $this->assertCount(1, $newReport->taiLieu);
        $this->assertEquals('minh_chung_bo_sung.pdf', $newReport->taiLieu->first()->TenTaiLieu);
    }

    /**
     * 8. Tệp minh chứng đính kèm báo cáo không chấp nhận định dạng ảnh (.png, .jpg, .jpeg).
     */
    public function test_task_report_rejects_image_evidence_attachment(): void
    {
        Storage::fake('public');

        $execUser = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $this->actingAs($execUser);

        $assignment = PhanCongNhiemVu::where('MaDonVi', $execUser->MaDonVi)
            ->whereIn('VaiTroThucHien', ['CHỦ TRÌ', 'Đơn vị chủ trì'])
            ->firstOrFail();

        $pngFile = UploadedFile::fake()->create('anh_chup_man_hinh.png', 100, 'image/png');
        $this->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 40,
            'NoiDung' => 'Thử đính kèm ảnh làm minh chứng.',
            'file_minh_chung' => $pngFile,
        ])->assertSessionHasErrors(['file_minh_chung']);

        $jpgFile = UploadedFile::fake()->create('hinh_minh_chung.jpg', 100, 'image/jpeg');
        $this->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 40,
            'NoiDung' => 'Thử đính kèm ảnh JPG làm minh chứng.',
            'file_minh_chung' => $jpgFile,
        ])->assertSessionHasErrors(['file_minh_chung']);
    }

    /**
     * 9. Đơn vị PHỐI HỢP được nộp báo cáo/minh chứng hỗ trợ nhưng KHÔNG làm thay đổi % tiến độ chính hay tự chốt hoàn thành nhiệm vụ.
     */
    public function test_cooperating_unit_can_submit_support_report_without_changing_lead_progress_or_completing_task(): void
    {
        Storage::fake('public');

        $leadUser = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $coopUser = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();

        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ kiểm tra báo cáo hỗ trợ Phối hợp ' . uniqid(),
            'NoiDung' => 'Kiểm tra tách biệt % Chủ trì và báo cáo hỗ trợ Phối hợp.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
        ]);
        $leadPc = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $leadUser->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Trưởng khoa CNTT',
        ]);
        $coopPc = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $coopUser->MaDonVi,
            'VaiTroThucHien' => 'PHỐI HỢP',
            'TrangThaiThucHien' => 'Chưa thực hiện',
            'TenNguoiPhuTrach' => 'Chánh Văn phòng',
        ]);

        // Đơn vị Chủ trì đã báo cáo 40%
        BaoCao::create([
            'MaPhanCong' => $leadPc->MaPhanCong,
            'MaNguoiDung' => $leadUser->MaNguoiDung,
            'NgayBaoCao' => now()->toDateString(),
            'TienDo' => 40,
            'NoiDung' => 'Tiến độ chính 40% của Chủ trì.',
            'NoiDungTienDo' => 'Tiến độ chính 40% của Chủ trì.',
            'TrangThaiXacNhan' => 'APPROVED',
            'NgayXacNhan' => now()->toDateString(),
        ]);

        // Giao diện phân công hiển thị nhãn gọn & data-has-lead
        $this->actingAs($chair)
            ->get(route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]))
            ->assertOk()
            ->assertSee('Chủ trì — Chịu trách nhiệm báo cáo %')
            ->assertSee('Phối hợp — Báo cáo/minh chứng hỗ trợ')
            ->assertSee('data-has-lead="1"', false);

        // Đơn vị Phối hợp mở form: giao diện đánh dấu data-is-lead="0" và khóa/ẩn thanh tiến độ %
        $this->actingAs($coopUser)
            ->get(route('task-reports.create', ['task_id' => $task->MaNhiemVu]))
            ->assertOk()
            ->assertSee('Phối hợp - hỗ trợ')
            ->assertSee('data-is-lead="0"', false)
            ->assertSee('không được chỉnh sửa thanh tiến độ');

        // Trên trang chi tiết nhiệm vụ, modal báo cáo của Phối hợp ẩn & disable ô TienDo / thanh trượt
        $this->actingAs($coopUser)
            ->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertSee('data-is-lead="0"', false)
            ->assertSee('id="detail_modal_tiendo_range"', false)
            ->assertSee('disabled', false)
            ->assertSee('không được chỉnh sửa thanh tiến độ');

        // Kể cả cố tình gửi TienDo=100 qua POST, backend luôn ép TienDo=0 cho đơn vị Phối hợp
        $pdf = UploadedFile::fake()->create('minh_chung_phoi_hop.pdf', 120, 'application/pdf');
        $this->post(route('task-reports.store'), [
            'MaPhanCong' => $coopPc->MaPhanCong,
            'TienDo' => 100,
            'NoiDung' => 'Đã hoàn tất phần văn bản phối hợp hỗ trợ.',
            'file_minh_chung' => $pdf,
        ])->assertSessionHasNoErrors()->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        $supportReport = BaoCao::where('MaPhanCong', $coopPc->MaPhanCong)->latest('MaBaoCao')->firstOrFail();
        $this->assertSame(0, (int) $supportReport->TienDo);

        // Nộp không gửi trường TienDo cũng hợp lệ cho đơn vị Phối hợp
        $pdf2 = UploadedFile::fake()->create('minh_chung_phoi_hop_2.pdf', 80, 'application/pdf');
        $this->post(route('task-reports.store'), [
            'MaPhanCong' => $coopPc->MaPhanCong,
            'NoiDung' => 'Gửi thêm tệp minh chứng hỗ trợ không cần kéo %.',
            'file_minh_chung' => $pdf2,
        ])->assertSessionHasNoErrors()->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        // Trang chi tiết báo cáo hỗ trợ KHÔNG hiển thị thanh tiến độ hay input supplement_tiendo_range
        $this->actingAs($coopUser)
            ->get(route('task-reports.show', $supportReport->MaBaoCao))
            ->assertOk()
            ->assertSee('Báo cáo minh chứng hỗ trợ (Đơn vị Phối hợp)')
            ->assertDontSee('id="supplement_tiendo_range"', false)
            ->assertDontSee('id="supplement_tiendo_input"', false);

        // Tiến độ chính của nhiệm vụ vẫn là 40% (KHÔNG bị ảnh hưởng bởi báo cáo Phối hợp)
        $this->assertSame(40, $task->fresh(['phanCongNhiemVu.baoCao'])->currentProgress());

        // Chủ tịch duyệt báo cáo hỗ trợ: chỉ chốt phân công Phối hợp, KHÔNG chốt hoàn thành nhiệm vụ chính
        $this->actingAs($chair)
            ->post(route('task-reports.review', $supportReport->MaBaoCao), [
                'action' => 'approve',
                'GhiChu' => 'Đã nhận đủ minh chứng hỗ trợ.',
            ])->assertSessionHasNoErrors()->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        $this->assertSame('APPROVED', $supportReport->fresh()->TrangThaiXacNhan);
        $this->assertSame('Hoàn tất', $coopPc->fresh()->TrangThaiThucHien);
        $this->assertSame('IN_PROGRESS', $task->fresh()->TrangThai);
        $this->assertNull($task->fresh()->NgayXacNhanHoanThanh);
        $this->assertSame(40, $task->fresh(['phanCongNhiemVu.baoCao'])->currentProgress());

        // Bảng truy xuất chuỗi khóa ngoại /tasks vẫn hiện 40% của Chủ trì kèm dòng ghi chú báo cáo hỗ trợ
        $this->actingAs($chair)
            ->get(route('tasks.index', ['resolution_id' => $res->MaNghiQuyet]))
            ->assertOk()
            ->assertSee('+ 2 báo cáo hỗ trợ (Phối hợp)');

        // Danh sách báo cáo & chi tiết nhiệm vụ hiển thị nhãn Minh chứng hỗ trợ (không hiện thanh 0% hay 100%)
        $this->actingAs($chair)
            ->get(route('task-reports.index', ['task_id' => $task->MaNhiemVu]))
            ->assertOk()
            ->assertSee('Minh chứng hỗ trợ')
            ->assertSee('Không tính %');

        $this->actingAs($chair)
            ->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertSee('Phối hợp (hỗ trợ)')
            ->assertSee('Minh chứng hỗ trợ');
    }
}
