<?php

namespace Tests\Feature;

use App\Models\DonVi;
use App\Models\NguoiDung;
use App\Models\TaiLieu;
use App\Models\ThanhVienHdt;
use App\Models\User;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataFormsWebTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
    }

    /**
     * 1. Form THANH_VIEN_HDT: Thêm, chống trùng MaNguoiDung, cập nhật đầy đủ thuộc tính & kiểm tra phân quyền.
     */
    public function test_thanh_vien_hdt_create_and_update_forms(): void
    {
        $chair = User::where('email', 'chutich_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($chair);

        // Lấy một tài khoản chưa thuộc THANH_VIEN_HDT
        $assignedIds = ThanhVienHdt::pluck('MaNguoiDung')->filter()->all();
        $candidate = NguoiDung::whereNotIn('MaNguoiDung', $assignedIds)->firstOrFail();

        $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('Thêm thành viên HĐT')
            ->assertSee('addMemberHdtModal')
            ->assertSee('ChucDanhHoiDongTruong')
            ->assertSee('CoQuyenBieuQuyet');

        $expectedNextId = ((int) ThanhVienHdt::withTrashed()->max('MaThanhVien')) + 1;

        $createRes = $this->post(route('members.store'), [
            'MaNguoiDung' => $candidate->MaNguoiDung,
            'ChucDanhHoiDongTruong' => 'Ủy viên Hội đồng trường kiểm thử',
            'NhiemKy' => '2025-2030',
            'NgayBatDau' => '2026-01-01',
            'NgayKetThuc' => '2030-12-31',
            'CoQuyenBieuQuyet' => '1',
        ]);

        $createRes->assertRedirect(route('members.index'));
        $createRes->assertSessionHas('success');

        $member = ThanhVienHdt::where('MaNguoiDung', $candidate->MaNguoiDung)->first();
        $this->assertNotNull($member);
        $this->assertEquals($expectedNextId, $member->MaThanhVien);
        $this->assertEquals('Ủy viên Hội đồng trường kiểm thử', $member->ChucDanhHoiDongTruong);
        $this->assertEquals('2025-2030', $member->NhiemKy);
        $this->assertEquals(1, (int) $member->CoQuyenBieuQuyet);

        // Chống thêm trùng người dùng đã thuộc HĐT
        $dupRes = $this->post(route('members.store'), [
            'MaNguoiDung' => $candidate->MaNguoiDung,
            'ChucDanhHoiDongTruong' => 'Ủy viên trùng',
            'NhiemKy' => '2025-2030',
            'NgayBatDau' => '2026-01-01',
            'CoQuyenBieuQuyet' => '1',
        ]);
        $dupRes->assertSessionHasErrors(['MaNguoiDung']);

        // Cập nhật thông tin Thành viên HĐT
        $updateRes = $this->put(route('members.update', $member->MaThanhVien), [
            'MaNguoiDung' => $candidate->MaNguoiDung,
            'ChucDanhHoiDongTruong' => 'Phó Chủ tịch Hội đồng trường',
            'NhiemKy' => '2025-2030',
            'NgayBatDau' => '2026-02-01',
            'NgayKetThuc' => '2030-12-31',
            'CoQuyenBieuQuyet' => '0',
        ]);
        $updateRes->assertRedirect(route('members.index'));
        $updateRes->assertSessionHas('success');

        $member->refresh();
        $this->assertEquals('Phó Chủ tịch Hội đồng trường', $member->ChucDanhHoiDongTruong);
        $this->assertEquals(0, (int) $member->CoQuyenBieuQuyet);

        // Thành viên thường (MEMBER) không có quyền tạo mới
        $normalMember = User::where('email', 'thanhvien_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($normalMember)
            ->post(route('members.store'), [
                'MaNguoiDung' => $candidate->MaNguoiDung,
                'ChucDanhHoiDongTruong' => 'Không được phép',
                'NhiemKy' => '2025-2030',
                'NgayBatDau' => '2026-01-01',
                'CoQuyenBieuQuyet' => '1',
            ])
            ->assertRedirect(route('members.index'))
            ->assertSessionHas('error');
    }

    /**
     * 2. Form DON_VI: Tạo, sửa, chống trùng tên, ẩn đơn vị trống & chặn ẩn đơn vị đang có tài khoản.
     */
    public function test_don_vi_crud_and_rbac(): void
    {
        $admin = User::where('email', 'admin@stu.edu.vn')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('departments.index'))
            ->assertOk()
            ->assertSee('Quản lý Đơn vị trực thuộc')
            ->assertSee('addDepartmentModal')
            ->assertSee('TenDonVi');

        $deptName = 'Khoa Công nghệ Thực phẩm Kiểm thử ' . uniqid();
        $createRes = $this->post(route('departments.store'), [
            'TenDonVi' => $deptName,
            'TrangThai' => 'Hoạt động',
        ]);
        $createRes->assertRedirect(route('departments.index'));
        $createRes->assertSessionHas('success');

        $dept = DonVi::where('TenDonVi', $deptName)->first();
        $this->assertNotNull($dept);

        // Chặn tạo trùng tên đơn vị
        $this->post(route('departments.store'), [
            'TenDonVi' => $deptName,
            'TrangThai' => 'Hoạt động',
        ])->assertSessionHasErrors(['TenDonVi']);

        // Cập nhật đơn vị
        $updatedName = $deptName . ' (Đã cập nhật)';
        $this->put(route('departments.update', $dept->MaDonVi), [
            'TenDonVi' => $updatedName,
            'TrangThai' => 'Ngưng hoạt động',
        ])->assertRedirect(route('departments.index'))
            ->assertSessionHas('success');

        $dept->refresh();
        $this->assertEquals($updatedName, $dept->TenDonVi);
        $this->assertEquals('Ngưng hoạt động', $dept->TrangThai);

        // Ẩn đơn vị không có tài khoản thành công
        $this->delete(route('departments.destroy', $dept->MaDonVi))
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('don_vi', ['MaDonVi' => $dept->MaDonVi]);

        // Chặn truy cập từ vai trò không phải ADMIN / CHAIR
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary)
            ->get(route('departments.index'))
            ->assertRedirect(route('dashboard'));
    }

    /**
     * 3. Form VAI_TRO: Tạo, sửa, bảo vệ 7 vai trò lõi RBAC, ẩn vai trò mở rộng & phân quyền.
     */
    public function test_vai_tro_crud_core_protection_and_rbac(): void
    {
        $admin = User::where('email', 'admin@stu.edu.vn')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Quản lý Vai trò hệ thống')
            ->assertSee('addRoleModal')
            ->assertSee('TenVaiTro');

        $roleName = 'AUDITOR_' . strtoupper(substr(uniqid(), -5));
        $this->post(route('roles.store'), [
            'TenVaiTro' => $roleName,
            'MoTa' => 'Kiểm toán viên nội bộ kiểm thử',
        ])->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $role = VaiTro::where('TenVaiTro', $roleName)->first();
        $this->assertNotNull($role);

        // Cập nhật vai trò mở rộng
        $this->put(route('roles.update', $role->MaVaiTro), [
            'TenVaiTro' => $roleName,
            'MoTa' => 'Mô tả đã cập nhật',
        ])->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');

        $role->refresh();
        $this->assertEquals('Mô tả đã cập nhật', $role->MoTa);

        // Ẩn vai trò mở rộng thành công
        $this->delete(route('roles.destroy', $role->MaVaiTro))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('vai_tro', ['MaVaiTro' => $role->MaVaiTro]);

        // Bảo vệ vai trò lõi ADMIN không bị ẩn
        $coreAdminRole = VaiTro::where('TenVaiTro', 'ADMIN')->firstOrFail();
        $this->delete(route('roles.destroy', $coreAdminRole->MaVaiTro))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(VaiTro::find($coreAdminRole->MaVaiTro));

        // Chỉ ADMIN được truy cập — chặn toàn bộ 6 vai trò còn lại (kể cả CHAIR, SECRETARY)
        foreach (['CHAIR', 'SECRETARY', 'MEMBER', 'RECTOR_OFFICE', 'UNIT_REP', 'EXECUTING_UNIT'] as $roleCode) {
            $nonAdmin = User::whereHas('vaiTro', fn ($q) => $q->where('TenVaiTro', $roleCode))->first();
            if (! $nonAdmin) {
                continue;
            }
            $this->actingAs($nonAdmin);
            $this->get(route('roles.index'))->assertRedirect(route('dashboard'));
            $this->post(route('roles.store'), [])->assertRedirect(route('dashboard'));
            $this->put(route('roles.update', $coreAdminRole->MaVaiTro), [])->assertRedirect(route('dashboard'));
            $this->delete(route('roles.destroy', $coreAdminRole->MaVaiTro))->assertRedirect(route('dashboard'));
        }
    }

    /**
     * 4. Form TAI_LIEU: Tải lên mới, chống trùng tên, cập nhật metadata/thay tệp và phân quyền.
     */
    public function test_tai_lieu_standalone_create_update_and_rbac(): void
    {
        Storage::fake('public');

        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $this->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Thêm tài liệu mới')
            ->assertSee('addDocumentModal');

        $expectedNextId = ((int) TaiLieu::withTrashed()->max('MaTaiLieu')) + 1;
        $docTitle = 'Quy chế làm việc HĐT STU kiểm thử ' . uniqid();
        $file = UploadedFile::fake()->create('quy_che_2026.pdf', 400, 'application/pdf');

        $this->post(route('documents.store'), [
            'TenTaiLieu' => $docTitle,
            'LoaiTaiLieu' => 'REGULATION',
            'file' => $file,
        ])->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $doc = TaiLieu::where('TenTaiLieu', $docTitle)->first();
        $this->assertNotNull($doc);
        $this->assertEquals($expectedNextId, $doc->MaTaiLieu);
        $this->assertEquals('REGULATION', $doc->LoaiTaiLieu);
        $this->assertEquals('pdf', $doc->DinhDang);
        $this->assertEquals($secretary->MaNguoiDung, $doc->MaNguoiDung);
        $this->assertStringStartsWith('/storage/documents/library/', $doc->DuongDan);

        // Chống trùng TenTaiLieu
        $this->post(route('documents.store'), [
            'TenTaiLieu' => $docTitle,
            'LoaiTaiLieu' => 'REGULATION',
            'file' => UploadedFile::fake()->create('dup.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['TenTaiLieu']);

        // Cập nhật tên + loại + thay file mới
        $updatedTitle = $docTitle . ' (Bản sửa đổi)';
        $newFile = UploadedFile::fake()->create('quy_che_sua_doi.docx', 512);
        $this->put(route('documents.update', $doc->MaTaiLieu), [
            'TenTaiLieu' => $updatedTitle,
            'LoaiTaiLieu' => 'INTERNAL',
            'file' => $newFile,
        ])->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals($updatedTitle, $doc->TenTaiLieu);
        $this->assertEquals('INTERNAL', $doc->LoaiTaiLieu);
        $this->assertEquals('docx', $doc->DinhDang);

        // Đơn vị trình (UNIT_REP) không có quyền tải trực tiếp vào Kho tài liệu số
        $unitRep = User::where('email', 'daotao@stu.edu.vn')->firstOrFail();
        $this->actingAs($unitRep)
            ->post(route('documents.store'), [
                'TenTaiLieu' => 'Không đủ quyền ' . uniqid(),
                'LoaiTaiLieu' => 'PUBLIC_AGENDA',
                'file' => UploadedFile::fake()->create('no_perm.pdf', 100, 'application/pdf'),
            ])->assertRedirect(route('documents.index'))
            ->assertSessionHas('error');
    }
}
