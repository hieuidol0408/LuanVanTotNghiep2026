<?php

namespace Tests\Feature;

use App\Models\NghiQuyet;
use App\Models\User;
use Tests\TestCase;

class RoleVisibilityTest extends TestCase
{
    public function test_unit_rep_only_sees_allowed_menus_and_is_blocked_from_others(): void
    {
        $unitRep = User::where('email', 'daotao@stu.edu.vn')->firstOrFail();
        $this->actingAs($unitRep);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk()
            ->assertSee('Quản lý Hồ sơ trình')
            ->assertSee('Quản lý Nghị quyết')
            ->assertSee('Theo dõi thực hiện nghị quyết')
            ->assertSee('Báo cáo tiến độ')
            ->assertSee('Kho tài liệu số')
            ->assertDontSee('Quản lý phiên họp')
            ->assertDontSee('Tra cứu lịch sử phiên họp')
            ->assertDontSee('Quản lý chương trình họp')
            ->assertDontSee('Quản lý Biểu quyết')
            ->assertDontSee('Thành viên HĐT')
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('departments.index'), false)
            ->assertDontSee(route('roles.index'), false);

        $this->get('/meetings')->assertRedirect(route('dashboard'));
        $this->get('/votes')->assertRedirect(route('dashboard'));
        $this->get('/users')->assertRedirect(route('dashboard'));

        // Khớp tác nhân "Đơn vị" trên sơ đồ Use Case: truy cập được Theo dõi thực hiện nghị quyết nhưng không được tạo nhiệm vụ mới
        $this->get('/tasks')->assertOk()->assertDontSee('Giao nhiệm vụ mới');
        $this->get('/task-reports')->assertOk();
    }

    public function test_executing_unit_only_sees_execution_menus_and_actions(): void
    {
        $execUnit = User::where('email', 'cntt@stu.edu.vn')->firstOrFail();
        $this->actingAs($execUnit);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk()
            ->assertSee('Quản lý Hồ sơ trình')
            ->assertSee('Quản lý Nghị quyết')
            ->assertSee('Theo dõi thực hiện nghị quyết')
            ->assertSee('Báo cáo tiến độ')
            ->assertSee('Kho tài liệu số')
            ->assertDontSee(url('/meetings'), false)
            ->assertDontSee(route('votes.index'), false)
            ->assertDontSee(route('members.index'), false)
            ->assertDontSee(route('users.index'), false);

        $this->get('/submissions')->assertOk();

        $this->get('/tasks')
            ->assertOk()
            ->assertDontSee('Giao nhiệm vụ mới');

        $this->get('/task-reports')
            ->assertOk()
            ->assertSee('Nộp báo cáo tiến độ');

        $this->get('/votes')->assertRedirect(route('dashboard'));
    }

    public function test_member_only_sees_council_meeting_and_voting_menus(): void
    {
        $member = User::where('email', 'thanhvien_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($member);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk()
            ->assertSee('Quản lý phiên họp')
            ->assertSee('Quản lý Biểu quyết')
            ->assertSee('Quản lý Nghị quyết')
            ->assertDontSee(url('/tasks'), false)
            ->assertDontSee(route('task-reports.index'), false)
            ->assertDontSee(route('users.index'), false);

        $this->get('/tasks')->assertRedirect(route('dashboard'));
        $this->get('/task-reports')->assertRedirect(route('dashboard'));
        $this->get('/users')->assertRedirect(route('dashboard'));
    }

    public function test_secretary_sees_operations_but_not_user_management_or_chair_sign(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Quản lý phiên họp')
            ->assertSee('Quản lý Nghị quyết')
            ->assertSee('Theo dõi thực hiện nghị quyết')
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('departments.index'), false)
            ->assertDontSee(route('roles.index'), false);

        $this->get('/users')->assertRedirect(route('dashboard'));

        $draft = NghiQuyet::whereIn('TrangThai', ['DRAFT', 'Dự thảo'])->first();
        if ($draft) {
            $this->get(route('resolutions.show', $draft->MaNghiQuyet))
                ->assertOk()
                ->assertDontSee('Chủ tịch ký ban hành');
        }
    }

    public function test_rector_office_rbac_and_navigation_rules(): void
    {
        $rector = User::where('email', 'vphieutruong@stu.edu.vn')->firstOrFail();
        $this->actingAs($rector);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Quản lý Hồ sơ trình')
            ->assertSee('Quản lý Nghị quyết')
            ->assertSee('Theo dõi thực hiện nghị quyết')
            ->assertSee('Báo cáo tiến độ')
            ->assertDontSee('Quản lý phiên họp')
            ->assertDontSee('Tra cứu lịch sử phiên họp')
            ->assertDontSee('Thành viên HĐT')
            ->assertDontSee('Quản lý Biểu quyết')
            ->assertDontSee(route('users.index'), false)
            ->assertDontSee(route('departments.index'), false)
            ->assertDontSee(route('roles.index'), false);

        $this->get('/submissions')->assertOk()->assertSee('Tờ trình về việc mở ngành đào tạo Công nghệ Vi mạch bán dẫn');
        $otherUnitDossier = \App\Models\HoSoTrinh::where('MaDonVi', '!=', $rector->MaDonVi)->first();
        if ($otherUnitDossier) {
            $this->get(route('submissions.show', $otherUnitDossier->MaHoSo))
                ->assertOk()
                ->assertDontSee('Chỉnh sửa hồ sơ');
            $this->delete(route('submissions.destroy', $otherUnitDossier->MaHoSo))
                ->assertRedirect(route('submissions.index'))
                ->assertSessionHas('error');
        }
        $this->get('/meetings')->assertRedirect(route('dashboard'));
        $this->get('/meetings/history')->assertRedirect(route('dashboard'));
        $this->get('/members')->assertRedirect(route('dashboard'));

        $this->get('/tasks')
            ->assertOk()
            ->assertSee('Giao nhiệm vụ mới')
            ->assertSee('Phân công nhiệm vụ');

        $this->get('/tasks/create')
            ->assertOk();

        $hasAssignedTask = \App\Support\RolePermissions::getSubmittableAssignments($rector)->isNotEmpty();
        if ($hasAssignedTask) {
            $this->get('/task-reports')
                ->assertOk()
                ->assertSee('Nộp báo cáo tiến độ');

            $this->get('/task-reports/create')
                ->assertOk();
        } else {
            $this->get('/task-reports')
                ->assertOk()
                ->assertDontSee('Nộp báo cáo tiến độ');

            $this->get('/task-reports/create')
                ->assertRedirect(route('task-reports.index'));
        }
    }
}
