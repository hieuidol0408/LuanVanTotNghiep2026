<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\NghiQuyet;
use App\Models\NhiemVu;
use App\Models\PhanCongNhiemVu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaskWebTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * 1. Danh sách nhiệm vụ hiển thị thành công với biểu đồ tổng hợp Nghị quyết và bộ lọc.
     */
    public function test_tasks_index_renders_successfully(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $response = $this->get(route('tasks.index'));

        $response->assertStatus(200);
        $response->assertSee('Theo dõi &amp; Phân công Nhiệm vụ', false);
        $response->assertSee('Tổng hợp tình hình thực hiện Nghị quyết Hội đồng trường');
        $response->assertSee('Cơ cấu trạng thái nhiệm vụ');
        $response->assertSee('Giao nhiệm vụ mới');
    }

    /**
     * 2. Form tạo nhiệm vụ mới hiển thị đúng 1-1 các thuộc tính lược đồ NHIEM_VU.
     */
    public function test_tasks_create_renders_form(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $response = $this->get(route('tasks.create'));

        $response->assertStatus(200);
        $response->assertSee('Giao Nhiệm Vụ Từ Nghị Quyết');
        $response->assertSee('Nghị quyết căn cứ');
        $response->assertSee('Tên nhiệm vụ cụ thể');
        $response->assertSee('Ngày giao nhiệm vụ');
        $response->assertSee('Hạn hoàn thành');
        $response->assertDontSee('Ngày xác nhận hoàn thành');
        $response->assertDontSee('chu_tri_don_vi_id', false);
    }

    /**
     * 3. Giao nhiệm vụ mới thành công: tạo record nhiem_vu và phân công chủ trì (BR-10).
     */
    public function test_tasks_store_creates_task_and_assignments(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $this->actingAs($secretary);

        $res = NghiQuyet::first();
        $leadDept = DonVi::first();
        $coopDept = DonVi::skip(1)->first();

        $data = [
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Thực hiện kiểm định chất lượng chương trình đào tạo ĐH STU 2026',
            'NoiDung' => 'Triển khai tự đánh giá và hoàn thiện hồ sơ minh chứng theo tiêu chuẩn MOET.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(30)->toDateString(),
            'chu_tri_don_vi_id' => $leadDept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'TS. Nguyễn Văn Trưởng Khoa',
            'phoi_hop_don_vi_ids' => $coopDept ? [$coopDept->MaDonVi] : [],
        ];

        $response = $this->post(route('tasks.store'), $data);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $task = NhiemVu::where('TenNhiemVu', 'Thực hiện kiểm định chất lượng chương trình đào tạo ĐH STU 2026')->first();
        $this->assertNotNull($task);
        $this->assertEquals('ASSIGNED', $task->TrangThai);

        // Kiểm tra phân công chủ trì
        $leadAssignment = PhanCongNhiemVu::where('MaNhiemVu', $task->MaNhiemVu)
            ->where('VaiTroThucHien', 'CHỦ TRÌ')
            ->first();
        $this->assertNotNull($leadAssignment);
        $this->assertEquals($leadDept->MaDonVi, $leadAssignment->MaDonVi);
        $this->assertEquals('TS. Nguyễn Văn Trưởng Khoa', $leadAssignment->TenNguoiPhuTrach);
    }

    /**
     * 4. Chi tiết nhiệm vụ hiển thị tiến độ và lịch sử phân công.
     */
    public function test_tasks_show_renders_task_and_progress(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->first();
        $this->actingAs($chair);

        $task = NhiemVu::first();
        if (!$task) {
            $task = NhiemVu::create([
                'TenNhiemVu' => 'Nhiệm vụ mẫu kiểm tra',
                'NoiDung' => 'Nội dung kiểm tra',
                'NgayGiao' => now()->toDateString(),
                'NgayHoanThanh' => now()->addDays(15)->toDateString(),
                'TrangThai' => 'IN_PROGRESS',
            ]);
        }

        $response = $this->get(route('tasks.show', $task->MaNhiemVu));

        $response->assertStatus(200);
        $response->assertSee($task->TenNhiemVu);
        $response->assertSee('Tiến độ thực hiện hiện tại');
        $response->assertDontSee('Nộp báo cáo tiến độ');
        $response->assertDontSee('Nộp báo cáo mới');
        $response->assertSee('Quy định BR-10');

        // Kiểm tra Đơn vị chủ trì (EXECUTING_UNIT) nhìn thấy nút Nộp báo cáo tiến độ
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $leadAssignment = PhanCongNhiemVu::where('MaDonVi', $execUnit->MaDonVi)
            ->where('VaiTroThucHien', 'LIKE', '%CHỦ%')
            ->first();
        if ($leadAssignment) {
            $this->actingAs($execUnit)
                ->get(route('tasks.show', $leadAssignment->MaNhiemVu))
                ->assertOk()
                ->assertSee('Nộp báo cáo tiến độ');
        }
    }

    /**
     * 5. Phân quyền RBAC: Đơn vị thực hiện không thể giao nhiệm vụ mới.
     */
    public function test_tasks_executing_unit_cannot_create_task(): void
    {
        $unitUser = User::whereHas('vaiTro', function ($q) {
            $q->where('TenVaiTro', 'EXECUTING_UNIT');
        })->first();

        if ($unitUser) {
            $this->actingAs($unitUser);
            $response = $this->get(route('tasks.create'));
            $response->assertRedirect(route('tasks.index'));
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * 6. Lọc nhiệm vụ sắp đến hạn (SOON_DUE) và hiển thị bảng tổng hợp thực hiện Nghị quyết.
     */
    public function test_tasks_due_soon_filter_and_resolution_summary(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $resolution = NghiQuyet::first();
        $dept = DonVi::first();
        $this->actingAs($secretary);

        $dueSoonTitle = 'Nhiệm vụ sắp đến hạn web ' . uniqid();
        $dueSoonTask = NhiemVu::create([
            'TenNhiemVu' => $dueSoonTitle,
            'NoiDung' => 'Kiểm tra lọc sắp đến hạn',
            'NgayGiao' => now()->subDays(5)->toDateString(),
            'NgayHoanThanh' => now()->addDays(2)->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
            'MaNghiQuyet' => $resolution->MaNghiQuyet,
        ]);

        PhanCongNhiemVu::create([
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'MaNhiemVu' => $dueSoonTask->MaNhiemVu,
            'MaDonVi' => $dept->MaDonVi,
        ]);

        $response = $this->get(route('tasks.index', ['status' => 'SOON_DUE']));

        $response->assertStatus(200);
        $response->assertSee($dueSoonTitle);
        $response->assertSee('Tổng hợp tình hình thực hiện Nghị quyết');
    }

    /**
     * 7. Cập nhật phân công đơn vị / người phụ trách, thời hạn và xác nhận hoàn thành nhiệm vụ.
     */
    public function test_tasks_update_reassignment_and_complete(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $depts = DonVi::take(2)->get();
        $resolution = NghiQuyet::first();
        $this->actingAs($secretary);

        $task = NhiemVu::create([
            'TenNhiemVu' => 'Nhiệm vụ cần điều chỉnh phân công ' . uniqid(),
            'NoiDung' => 'Nội dung ban đầu',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->subDay()->toDateString(),
            'TrangThai' => 'IN_PROGRESS',
            'MaNghiQuyet' => $resolution->MaNghiQuyet,
        ]);

        PhanCongNhiemVu::create([
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[0]->MaDonVi,
        ]);

        $updateRes = $this->put(route('tasks.update', $task->MaNhiemVu), [
            'TenNhiemVu' => 'Nhiệm vụ đã điều chỉnh đơn vị',
            'NoiDung' => 'Nội dung sau cập nhật',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'chu_tri_don_vi_id' => $depts[1]->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'TS. Trần Thị B',
            'sync_cooperating_units' => '1',
            'phoi_hop_don_vi_ids' => [$depts[0]->MaDonVi],
        ]);
        $updateRes->assertSessionHasNoErrors();
        $updateRes->assertRedirect();

        $this->assertDatabaseHas('phan_cong_nhiem_vu', [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[1]->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TenNguoiPhuTrach' => 'TS. Trần Thị B',
        ]);
        $this->assertDatabaseHas('phan_cong_nhiem_vu', [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[0]->MaDonVi,
            'VaiTroThucHien' => 'PHỐI HỢP',
        ]);

        $completeRes = $this->post(route('tasks.complete', $task->MaNhiemVu));
        $completeRes->assertRedirect();

        $fresh = $task->fresh();
        $this->assertEquals('COMPLETED', $fresh->TrangThai);
        $this->assertTrue($fresh->isCompleted());
        $this->assertFalse($fresh->isOverdue());
        $this->assertEquals(100, $fresh->currentProgress());

        // Xác nhận hoàn thành phải đồng bộ bản ghi 100% APPROVED sang Báo cáo tiến độ
        $this->assertDatabaseHas('bao_cao', [
            'MaPhanCong' => $fresh->phanCongNhiemVu()->first()->MaPhanCong,
            'TienDo' => 100,
            'TrangThaiXacNhan' => 'APPROVED',
        ]);
    }

    /**
     * 8. Hội đồng trường (CHAIR / SECRETARY) không thể kéo hoặc gửi đè TienDo khi sửa nhiệm vụ (BR-10);
     *    % tiến độ chỉ thay đổi khi Đơn vị chủ trì nộp báo cáo và chốt hoàn thành (tasks.complete -> 100%).
     */
    public function test_tasks_update_progress_percentage_syncs_to_task_reports(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $execUser = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $resolution = NghiQuyet::first();

        $task = NhiemVu::create([
            'TenNhiemVu' => 'Nhiệm vụ đồng bộ tiến độ web ' . uniqid(),
            'NoiDung' => 'Kiểm tra khóa thanh kéo % của HĐT khi sửa nhiệm vụ',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'TrangThai' => 'ASSIGNED',
            'MaNghiQuyet' => $resolution->MaNghiQuyet,
        ]);

        $assignment = PhanCongNhiemVu::create([
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Chưa thực hiện',
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $execUser->MaDonVi,
        ]);

        // Giao diện chi tiết của Chủ tịch không có input/thanh kéo chỉnh TienDo
        $this->actingAs($chair)
            ->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertDontSee('id="edit_task_tiendo_range"', false)
            ->assertDontSee('id="edit_task_tiendo_input"', false);

        // Kể cả cố gửi TienDo=75 qua PUT /tasks/{id}, backend vẫn giữ nguyên 0% và không tạo báo cáo thay đơn vị
        $updateRes = $this->actingAs($chair)->put(route('tasks.update', $task->MaNhiemVu), [
            'TenNhiemVu' => $task->TenNhiemVu,
            'NoiDung' => $task->NoiDung,
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'TrangThai' => 'ASSIGNED',
            'TienDo' => 75,
        ]);
        $updateRes->assertSessionHasNoErrors();
        $updateRes->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        $this->assertEquals(0, $task->fresh()->currentProgress());
        $this->assertDatabaseMissing('bao_cao', [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 75,
        ]);

        // Đơn vị chủ trì nộp báo cáo 75% và Thư ký duyệt -> hiển thị đúng 75%
        $this->actingAs($execUser)->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 75,
            'NoiDung' => 'Đơn vị chủ trì báo cáo đạt 75%.',
        ])->assertRedirect();

        $report = \App\Models\BaoCao::where('MaPhanCong', $assignment->MaPhanCong)->firstOrFail();
        $this->actingAs($secretary)->post(route('task-reports.review', $report->MaBaoCao), [
            'action' => 'approve',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertEquals(75, $task->fresh()->currentProgress());
        $reportsPage = $this->get(route('task-reports.index', ['task_id' => $task->MaNhiemVu]));
        $reportsPage->assertStatus(200);
        $reportsPage->assertSee('75%');
        $reportsPage->assertSee($task->TenNhiemVu);

        // Chốt hoàn thành 100% qua modal complete -> đồng bộ 100% sang Báo cáo tiến độ
        $completeRes = $this->post(route('tasks.complete', $task->MaNhiemVu));
        $completeRes->assertRedirect();

        $this->assertDatabaseHas('bao_cao', [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 100,
            'TrangThaiXacNhan' => 'APPROVED',
        ]);
    }

    /**
     * 9. Khi thêm mới nhiệm vụ, Mã (MaNhiemVu) tự động tăng tuần tự (MAX + 1) và hiển thị theo thứ tự từ nhỏ đến lớn.
     */
    public function test_newly_created_tasks_get_sequential_ascending_ids(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $res = NghiQuyet::first();
        $dept = DonVi::first();
        $this->actingAs($secretary);

        $expectedNext = (int) NhiemVu::withoutGlobalScopes()->max('MaNhiemVu') + 1;

        $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ tuần tự thứ nhất ' . uniqid(),
            'NoiDung' => 'Kiểm tra cấp mã tuần tự',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'chu_tri_don_vi_id' => $dept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'Nguyễn Văn A',
        ])->assertRedirect();

        $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ tuần tự thứ hai ' . uniqid(),
            'NoiDung' => 'Kiểm tra cấp mã tuần tự kế tiếp',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(12)->toDateString(),
            'chu_tri_don_vi_id' => $dept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'Trần Thị B',
        ])->assertRedirect();

        $this->assertDatabaseHas('nhiem_vu', ['MaNhiemVu' => $expectedNext]);
        $this->assertDatabaseHas('nhiem_vu', ['MaNhiemVu' => $expectedNext + 1]);

        $indexRes = $this->get(route('tasks.index', ['per_page' => 50]));
        $indexRes->assertStatus(200);
        $indexRes->assertSeeInOrder(["#{$expectedNext}", '#' . ($expectedNext + 1)]);

        // Nộp báo cáo từ Đơn vị chủ trì 2 lần để kiểm tra Mã BC (#BC-...) tăng tuần tự và sắp xếp từ nhỏ đến lớn
        $execUser = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $pc1 = PhanCongNhiemVu::create([
            'MaNhiemVu' => $expectedNext,
            'MaDonVi' => $execUser->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'TS. Báo cáo 1',
        ]);
        $pc2 = PhanCongNhiemVu::create([
            'MaNhiemVu' => $expectedNext + 1,
            'MaDonVi' => $execUser->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'TS. Báo cáo 2',
        ]);
        $expectedNextBc = (int) \App\Models\BaoCao::withoutGlobalScopes()->max('MaBaoCao') + 1;

        $this->actingAs($execUser)->post(route('task-reports.store'), [
            'MaPhanCong' => $pc1->MaPhanCong,
            'TienDo' => 40,
            'NoiDung' => 'Báo cáo tuần tự 1 (40%).',
        ])->assertRedirect();

        $this->actingAs($execUser)->post(route('task-reports.store'), [
            'MaPhanCong' => $pc2->MaPhanCong,
            'TienDo' => 60,
            'NoiDung' => 'Báo cáo tuần tự 2 (60%).',
        ])->assertRedirect();

        $this->actingAs($secretary);
        $this->assertDatabaseHas('bao_cao', ['MaBaoCao' => $expectedNextBc]);
        $this->assertDatabaseHas('bao_cao', ['MaBaoCao' => $expectedNextBc + 1]);

        $reportsRes = $this->get(route('task-reports.index', ['per_page' => 50]));
        $reportsRes->assertStatus(200);
        $reportsRes->assertSeeInOrder(["#BC-{$expectedNextBc}", '#BC-' . ($expectedNextBc + 1)]);
    }

    /**
     * 10. Nghị quyết mới tạo (Dự thảo / Đã ký) và Nghị quyết có sẵn đều liên kết đầy đủ trong "Nghị quyết căn cứ ban hành" khi giao hoặc sửa nhiệm vụ.
     */
    public function test_newly_created_resolution_appears_in_task_resolution_dropdowns_and_links_cleanly(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first();
        $meeting = \App\Models\PhienHop::ended()->firstOrFail();
        $dept = DonVi::first();
        $existingResolution = NghiQuyet::first();
        $this->actingAs($secretary);

        $soNq = '99/NQ-HĐT-' . uniqid();
        $trichYeu = 'Nghị quyết mới tạo cần liên kết sang phân công nhiệm vụ ' . uniqid();

        $this->post(route('resolutions.store'), [
            'SoNghiQuyet' => $soNq,
            'TrichYeu' => $trichYeu,
            'NoiDung' => 'Điều 1. Triển khai nhiệm vụ liên kết trực tiếp.',
            'MaPhienHop' => $meeting->MaPhienHop,
            'NgayBanHanh' => now()->toDateString(),
        ])->assertRedirect();

        $newResolution = NghiQuyet::where('SoNghiQuyet', $soNq)->firstOrFail();
        $this->assertEquals('Dự thảo', $newResolution->TrangThai);

        // Modal giao nhiệm vụ trên /tasks và trang /tasks/create đều hiển thị cả nghị quyết mới tạo và nghị quyết có sẵn
        $indexRes = $this->get(route('tasks.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($soNq);
        if ($existingResolution) {
            $indexRes->assertSee($existingResolution->SoNghiQuyet);
        }

        $createRes = $this->get(route('tasks.create', ['resolution_id' => $newResolution->MaNghiQuyet]));
        $createRes->assertStatus(200);
        $createRes->assertSee($soNq);

        // Bỏ trống Mô tả chi tiết nội dung nhiệm vụ (NoiDung) phải báo lỗi bắt buộc
        $missingContentRes = $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $newResolution->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ thiếu mô tả ' . uniqid(),
            'NoiDung' => '',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'chu_tri_don_vi_id' => $dept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'TS. Liên Kết',
        ]);
        $missingContentRes->assertSessionHasErrors(['NoiDung']);

        // Tạo nhiệm vụ liên kết trực tiếp với Nghị quyết vừa tạo (đầy đủ mô tả bắt buộc)
        $taskTitle = 'Nhiệm vụ liên kết nghị quyết mới ' . uniqid();
        $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $newResolution->MaNghiQuyet,
            'TenNhiemVu' => $taskTitle,
            'NoiDung' => 'Mô tả chi tiết nội dung nhiệm vụ bắt buộc.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(10)->toDateString(),
            'chu_tri_don_vi_id' => $dept->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'TS. Liên Kết',
        ])->assertRedirect();

        $task = NhiemVu::where('TenNhiemVu', $taskTitle)->firstOrFail();
        $this->assertEquals($newResolution->MaNghiQuyet, $task->MaNghiQuyet);

        // Chỉnh sửa liên kết sang Nghị quyết khác và quay lại được Nghị quyết mới tạo
        if ($existingResolution) {
            $this->put(route('tasks.update', $task->MaNhiemVu), [
                'MaNghiQuyet' => $existingResolution->MaNghiQuyet,
                'TenNhiemVu' => $taskTitle,
                'NoiDung' => 'Mô tả chi tiết nội dung sau cập nhật.',
                'NgayGiao' => now()->toDateString(),
                'NgayHoanThanh' => now()->addDays(10)->toDateString(),
                'TrangThai' => 'ASSIGNED',
            ])->assertRedirect();

            $this->assertEquals($existingResolution->MaNghiQuyet, $task->fresh()->MaNghiQuyet);
        }
    }

    /**
     * 11. Nhiệm vụ quá hạn vẫn cập nhật tiến độ được và khi chốt hoàn thành trễ hạn hiển thị nhãn "Hoàn thành trễ hạn".
     */
    public function test_overdue_task_can_still_update_progress_and_displays_completed_late_label(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();
        $this->actingAs($secretary);

        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ quá hạn hoàn thành trễ ' . uniqid(),
            'NoiDung' => 'Kiểm tra cập nhật tiến độ quá hạn và nhãn Hoàn thành trễ hạn',
            'NgayGiao' => now()->subDays(10)->toDateString(),
            'NgayGiaoNhiemVu' => now()->subDays(10)->toDateString(),
            'NgayHoanThanh' => now()->subDays(3)->toDateString(),
            'NgayHoanThanhNhiemVu' => now()->subDays(3)->toDateString(),
            'TrangThai' => 'OVERDUE',
        ]);

        $assignment = PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $execUnit->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'TS. Kiểm Thử Quá Hạn',
        ]);

        // Quá hạn vẫn nộp báo cáo cập nhật tiến độ 60% được (bởi Đơn vị thực hiện)
        $this->actingAs($execUnit)->post(route('task-reports.store'), [
            'MaPhanCong' => $assignment->MaPhanCong,
            'TienDo' => 60,
            'NoiDung' => 'Đang khắc phục phần việc bị trễ hạn, đạt 60%.',
        ])->assertRedirect();

        $task->refresh();
        $this->assertTrue($task->isOverdue());
        $this->assertEquals(60, $task->currentProgress());

        // Chốt hoàn thành sau hạn chót 3 ngày -> hiển thị nhãn Hoàn thành trễ hạn
        $this->actingAs($secretary)->post(route('tasks.complete', $task->MaNhiemVu))->assertRedirect();

        $task->refresh();
        $this->assertTrue($task->isCompleted());
        $this->assertFalse($task->isOverdue());
        $this->assertTrue($task->isCompletedLate());
        $this->assertEquals(3, $task->completedLateDays());

        $this->get(route('tasks.index', ['per_page' => 50]))
            ->assertOk()
            ->assertSee($task->TenNhiemVu)
            ->assertSee('Hoàn thành trễ hạn')
            ->assertSee('Trễ 3 ngày');

        $this->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertSee('Hoàn thành trễ hạn (3 ngày)');

        $this->getJson('/api/v1/tasks/' . $task->MaNhiemVu)
            ->assertOk()
            ->assertJsonPath('data.status', 'COMPLETED')
            ->assertJsonPath('data.status_label', 'Hoàn thành trễ hạn')
            ->assertJsonPath('data.is_completed_late', true)
            ->assertJsonPath('data.completed_late_days', 3);
    }

    /**
     * 12. Văn phòng Hiệu trưởng có thể tạo nhiệm vụ từ nghị quyết đã ban hành và quản lý Phân công đơn vị (phan_cong_nhiem_vu).
     */
    public function test_rector_office_can_create_task_and_manage_unit_assignments(): void
    {
        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $resolution = NghiQuyet::fromEndedMeetings()->firstOrFail();
        $depts = DonVi::take(2)->get();
        $this->assertCount(2, $depts);

        $this->actingAs($rector);

        $taskTitle = 'Nhiệm vụ VP Hiệu trưởng giao từ NQ ' . uniqid();
        $this->post(route('tasks.store'), [
            'MaNghiQuyet' => $resolution->MaNghiQuyet,
            'TenNhiemVu' => $taskTitle,
            'NoiDung' => 'Mô tả chi tiết nhiệm vụ Văn phòng Hiệu trưởng khởi tạo.',
            'NgayGiao' => now()->toDateString(),
            'NgayHoanThanh' => now()->addDays(15)->toDateString(),
            'chu_tri_don_vi_id' => $depts[0]->MaDonVi,
            'chu_tri_nguoi_phu_trach' => 'Trưởng đơn vị chủ trì',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $task = NhiemVu::where('TenNhiemVu', $taskTitle)->firstOrFail();

        // Giao thêm đơn vị phối hợp bằng form Phân công nhiệm vụ riêng
        $this->post(route('tasks.assignments.store'), [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[1]->MaDonVi,
            'VaiTroThucHien' => 'PHỐI HỢP',
            'TenNguoiPhuTrach' => 'Cán bộ phối hợp',
            'TrangThaiThucHien' => 'Chưa thực hiện',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('phan_cong_nhiem_vu', [
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[1]->MaDonVi,
            'VaiTroThucHien' => 'PHỐI HỢP',
        ]);

        $coopAssignment = PhanCongNhiemVu::where('MaNhiemVu', $task->MaNhiemVu)
            ->where('MaDonVi', $depts[1]->MaDonVi)
            ->firstOrFail();

        $this->delete(route('tasks.assignments.destroy', $coopAssignment->MaPhanCong))
            ->assertRedirect();

        $this->assertSoftDeleted('phan_cong_nhiem_vu', [
            'MaPhanCong' => $coopAssignment->MaPhanCong,
        ]);

        // Trang Phân công đơn vị riêng (GET /tasks/assignments & /tasks/{id}/assignments) không bị 404
        $this->get(route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]))
            ->assertOk()
            ->assertSee('Phân Công Đơn Vị Cho Nhiệm Vụ #NV-' . str_pad((string) $task->MaNhiemVu, 3, '0', STR_PAD_LEFT))
            ->assertSee('Biểu mẫu Phân Công Đơn Vị Thực Hiện Nhiệm Vụ');

        $this->get(route('tasks.assignments.for-task', $task->MaNhiemVu))
            ->assertRedirect(route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]));

        // Lưu từ trang /tasks/assignments sẽ quay lại chính trang /tasks/assignments?task_id=...
        $this->post(route('tasks.assignments.store'), [
            'redirect_to' => 'assignments',
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $depts[1]->MaDonVi,
            'VaiTroThucHien' => 'Đơn vị phối hợp',
            'TenNguoiPhuTrach' => 'Cán bộ trang phân công',
            'TrangThaiThucHien' => 'Chưa thực hiện',
        ])->assertRedirect(route('tasks.assignments.index', ['task_id' => $task->MaNhiemVu]));
    }

    /**
     * 13. Combobox Đơn vị thực hiện chỉ hiển thị các đơn vị có tài khoản vai trò được phép báo cáo tiến độ
     *     (EXECUTING_UNIT, RECTOR_OFFICE), tự động ẩn các đơn vị không có tài khoản báo cáo.
     */
    public function test_assignment_unit_combobox_only_lists_units_with_reporting_roles(): void
    {
        $assignable = \App\Support\RolePermissions::assignableDepartments();
        $names = $assignable->pluck('TenDonVi')->all();

        $this->assertContains('Khoa Công nghệ Thông tin', $names);
        $this->assertContains('Văn phòng Hiệu trưởng STU', $names);
        $this->assertNotContains('Khoa Điện - Điện tử', $names);
        $this->assertNotContains('Trung tâm CNTT & Truyền thông', $names);
        $this->assertNotContains('Văn phòng Hội đồng trường', $names);

        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $this->get(route('tasks.assignments.index'))
            ->assertOk()
            ->assertSee('Khoa Công nghệ Thông tin (Đơn vị thực hiện)')
            ->assertSee('Văn phòng Hiệu trưởng STU (VP Hiệu trưởng)');
    }

    /**
     * 14. Nút "Xác nhận hoàn thành" mở modal completeTaskModal cho phép nhập Ngày xác nhận hoàn thành
     *     (tương tự Kết thúc phiên họp) và chặn ngày sớm hơn Ngày giao nhiệm vụ.
     */
    public function test_complete_task_modal_accepts_custom_confirmation_date_and_validates_after_assigned_date(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $res = NghiQuyet::fromEndedMeetings()->firstOrFail();
        $dept = DonVi::firstOrFail();

        $task = NhiemVu::create([
            'MaNghiQuyet' => $res->MaNghiQuyet,
            'TenNhiemVu' => 'Nhiệm vụ test modal ngày xác nhận ' . uniqid(),
            'NoiDung' => 'Kiểm tra nhập ngày xác nhận hoàn thành qua modal.',
            'NgayGiao' => '2026-12-10',
            'NgayHoanThanh' => '2026-12-25',
            'TrangThai' => 'IN_PROGRESS',
        ]);
        PhanCongNhiemVu::create([
            'MaNhiemVu' => $task->MaNhiemVu,
            'MaDonVi' => $dept->MaDonVi,
            'VaiTroThucHien' => 'CHỦ TRÌ',
            'TrangThaiThucHien' => 'Đang thực hiện',
            'TenNguoiPhuTrach' => 'Trưởng đơn vị',
        ]);

        $this->actingAs($chair);

        // Trang chi tiết nhiệm vụ hiển thị nút mở modal completeTaskModal và input ngày
        $this->get(route('tasks.show', $task->MaNhiemVu))
            ->assertOk()
            ->assertSee('data-modal-open="completeTaskModal"', false)
            ->assertSee('id="completeTaskModal"', false)
            ->assertSee('name="NgayXacNhanHoanThanh"', false);

        // Ngày xác nhận sớm hơn Ngày giao (2026-12-05 < 2026-12-10) -> bị chặn
        $this->post(route('tasks.complete', $task->MaNhiemVu), [
            'NgayXacNhanHoanThanh' => '2026-12-05',
            '_form_modal' => 'completeTaskModal',
        ])->assertSessionHasErrors('NgayXacNhanHoanThanh');

        $this->assertSame('IN_PROGRESS', $task->fresh()->TrangThai);
        $this->assertNull($task->fresh()->NgayXacNhanHoanThanh);

        // Ngày xác nhận hợp lệ -> lưu đúng ngày, chốt COMPLETED và đồng bộ báo cáo 100%
        $this->post(route('tasks.complete', $task->MaNhiemVu), [
            'NgayXacNhanHoanThanh' => '2026-12-20',
            '_form_modal' => 'completeTaskModal',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('tasks.show', $task->MaNhiemVu));

        $fresh = $task->fresh(['phanCongNhiemVu.baoCao']);
        $this->assertSame('COMPLETED', $fresh->TrangThai);
        $this->assertSame('2026-12-20', \Carbon\Carbon::parse($fresh->NgayXacNhanHoanThanh)->toDateString());
        $this->assertSame(100, $fresh->currentProgress());
    }
}
