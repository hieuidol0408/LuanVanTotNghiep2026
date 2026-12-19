<?php

namespace Tests\Feature;

use App\Models\ChuongTrinhHop;
use App\Models\HoSoTrinh;
use App\Models\PhienHop;
use App\Models\TaiLieu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MeetingDocumentLinkWebTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
    }

    /**
     * 1. Gắn tài liệu có sẵn từ Hồ sơ trình trong Chương trình họp vào Phiên họp:
     *    - Ghi vào tai_lieu_phien_hop
     *    - Tab 5 hiển thị rõ Mã hồ sơ nguồn (#HS-... và Mã HS #...)
     *    - Khi gỡ khỏi phiên họp, KHÔNG xóa mất tài liệu gốc trong Hồ sơ trình (tai_lieu_ho_so).
     */
    public function test_attach_existing_document_from_meeting_dossier_and_safe_detach(): void
    {
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $meeting = PhienHop::with('chuongTrinhHop')->orderBy('MaPhienHop')->firstOrFail();
        $agendaWithDossier = $meeting->chuongTrinhHop->first(fn ($ct) => ! empty($ct->MaHoSo));
        $this->assertNotNull($agendaWithDossier, 'Cần có ít nhất 1 mục chương trình họp gắn hồ sơ trình.');

        $dossier = HoSoTrinh::findOrFail($agendaWithDossier->MaHoSo);

        $dossierDoc = TaiLieu::create([
            'TenTaiLieu' => 'Tờ trình mở ngành gốc ' . uniqid(),
            'LoaiTaiLieu' => 'Tờ trình đính kèm',
            'DuongDan' => '/storage/documents/submissions/test_source.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 20480,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);

        DB::table('tai_lieu_ho_so')->insert([
            'MaTaiLieu' => $dossierDoc->MaTaiLieu,
            'MaHoSo' => $dossier->MaHoSo,
        ]);

        // Gắn tài liệu của hồ sơ vào phiên họp
        $res = $this->post(route('meetings.documents.upload', $meeting->MaPhienHop), [
            'doc_source' => 'from_dossier',
            'MaHoSo' => $dossier->MaHoSo,
            'selected_doc_ids' => [$dossierDoc->MaTaiLieu],
        ]);

        $res->assertRedirect(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']));
        $res->assertSessionHas('success');

        $this->assertDatabaseHas('tai_lieu_phien_hop', [
            'MaTaiLieu' => $dossierDoc->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);

        // Trang chi tiết phiên họp Tab 5 hiển thị tên tài liệu + mã hồ sơ nguồn
        $showRes = $this->get(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']));
        $showRes->assertOk()
            ->assertSee('Hồ sơ trình nguồn (Mã HS)')
            ->assertSee($dossierDoc->TenTaiLieu)
            ->assertSee($dossier->ma_ho_so_hien_thi)
            ->assertSee('Mã HS #' . $dossier->MaHoSo);

        // Gỡ tài liệu khỏi phiên họp -> gỡ liên kết tai_lieu_phien_hop nhưng giữ nguyên tai_lieu & tai_lieu_ho_so
        $removeRes = $this->delete(route('meetings.documents.remove', [$meeting->MaPhienHop, $dossierDoc->MaTaiLieu]));
        $removeRes->assertRedirect(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']));
        $removeRes->assertSessionHas('success');

        $this->assertDatabaseMissing('tai_lieu_phien_hop', [
            'MaTaiLieu' => $dossierDoc->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);
        $this->assertDatabaseHas('tai_lieu_ho_so', [
            'MaTaiLieu' => $dossierDoc->MaTaiLieu,
            'MaHoSo' => $dossier->MaHoSo,
        ]);
        $this->assertNotNull(TaiLieu::find($dossierDoc->MaTaiLieu), 'Tài liệu gốc thuộc Hồ sơ trình phải còn nguyên vẹn.');
    }

    /**
     * 2. Tải lên tài liệu mới trong Phiên họp có chọn Mã hồ sơ trình:
     *    - Lưu đồng thời vào tai_lieu_phien_hop và tai_lieu_ho_so
     *    - Hiển thị rõ Mã hồ sơ nguồn trên Tab 5.
     */
    public function test_upload_new_meeting_document_linked_to_dossier_syncs_both_pivots(): void
    {
        Storage::fake('public');
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $meeting = PhienHop::with('chuongTrinhHop')->orderBy('MaPhienHop')->firstOrFail();
        $agendaWithDossier = $meeting->chuongTrinhHop->first(fn ($ct) => ! empty($ct->MaHoSo));
        $dossier = HoSoTrinh::findOrFail($agendaWithDossier->MaHoSo);

        $docTitle = 'Phụ lục đề án theo hồ sơ ' . uniqid();
        $file = UploadedFile::fake()->create('phu_luc_ho_so.pdf', 300, 'application/pdf');

        $res = $this->post(route('meetings.documents.upload', $meeting->MaPhienHop), [
            'doc_source' => 'upload_new',
            'MaHoSo' => $dossier->MaHoSo,
            'TenTaiLieu' => $docTitle,
            'LoaiTaiLieu' => 'Tài liệu hồ sơ trình',
            'file' => $file,
        ]);

        $res->assertRedirect(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']));
        $res->assertSessionHas('success');

        $doc = TaiLieu::where('TenTaiLieu', $docTitle)->first();
        $this->assertNotNull($doc);

        $this->assertDatabaseHas('tai_lieu_phien_hop', [
            'MaTaiLieu' => $doc->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);
        $this->assertDatabaseHas('tai_lieu_ho_so', [
            'MaTaiLieu' => $doc->MaTaiLieu,
            'MaHoSo' => $dossier->MaHoSo,
        ]);
    }

    /**
     * 3. Tải lên tài liệu điều hành chung không gắn MaHoSo vẫn hoạt động tương thích ngược
     *    và hiển thị nhãn "Tài liệu chung phiên họp".
     */
    public function test_upload_general_meeting_document_without_dossier_still_works(): void
    {
        Storage::fake('public');
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $meeting = PhienHop::orderBy('MaPhienHop')->firstOrFail();
        $docTitle = 'Kịch bản điều hành chung ' . uniqid();
        $file = UploadedFile::fake()->create('kich_ban_chung.docx', 250);

        $res = $this->post(route('meetings.documents.upload', $meeting->MaPhienHop), [
            'TenTaiLieu' => $docTitle,
            'LoaiTaiLieu' => 'Kịch bản họp',
            'file' => $file,
        ]);

        $res->assertRedirect(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']));
        $res->assertSessionHas('success');

        $doc = TaiLieu::where('TenTaiLieu', $docTitle)->firstOrFail();
        $this->assertDatabaseHas('tai_lieu_phien_hop', [
            'MaTaiLieu' => $doc->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);
        $this->assertDatabaseMissing('tai_lieu_ho_so', [
            'MaTaiLieu' => $doc->MaTaiLieu,
        ]);

        $this->get(route('meetings.show', ['id' => $meeting->MaPhienHop, 'tab' => 'docs']))
            ->assertOk()
            ->assertSee($docTitle)
            ->assertSee('Tài liệu chung phiên họp');
    }

    /**
     * 4. Chặn gắn tài liệu từ Hồ sơ trình KHÔNG nằm trong Chương trình họp của phiên họp đó.
     */
    public function test_blocks_linking_dossier_not_in_meeting_agenda(): void
    {
        Storage::fake('public');
        $secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->firstOrFail();
        $this->actingAs($secretary);

        $meeting = PhienHop::with('chuongTrinhHop')->orderBy('MaPhienHop')->firstOrFail();
        $existingDossierIds = $meeting->chuongTrinhHop->pluck('MaHoSo')->filter()->all();

        $outsideDossier = HoSoTrinh::whereNotIn('MaHoSo', $existingDossierIds)->first();
        if (! $outsideDossier) {
            $outsideDossier = HoSoTrinh::create([
                'TieuDe' => 'Hồ sơ ngoài phiên họp ' . uniqid(),
                'NoiDungTomTat' => 'Hồ sơ không thuộc chương trình họp.',
                'NgayTrinh' => now()->toDateString(),
                'LinhVuc' => 'Đào tạo',
                'TrangThai' => 'Đủ điều kiện',
                'MaDonVi' => 5,
                'MaNguoiDung' => $secretary->MaNguoiDung,
            ]);
        }

        $outsideDoc = TaiLieu::create([
            'TenTaiLieu' => 'Tài liệu hồ sơ ngoài phiên ' . uniqid(),
            'LoaiTaiLieu' => 'Tờ trình đính kèm',
            'DuongDan' => '/storage/documents/submissions/outside.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 10240,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $secretary->MaNguoiDung,
        ]);
        DB::table('tai_lieu_ho_so')->insert([
            'MaTaiLieu' => $outsideDoc->MaTaiLieu,
            'MaHoSo' => $outsideDossier->MaHoSo,
        ]);

        // Chặn chế độ chọn từ hồ sơ
        $res1 = $this->post(route('meetings.documents.upload', $meeting->MaPhienHop), [
            'doc_source' => 'from_dossier',
            'MaHoSo' => $outsideDossier->MaHoSo,
            'selected_doc_ids' => [$outsideDoc->MaTaiLieu],
        ]);
        $res1->assertSessionHasErrors(['MaHoSo']);
        $this->assertDatabaseMissing('tai_lieu_phien_hop', [
            'MaTaiLieu' => $outsideDoc->MaTaiLieu,
            'MaPhienHop' => $meeting->MaPhienHop,
        ]);

        // Chặn chế độ tải tệp mới gắn hồ sơ ngoài phiên
        $file = UploadedFile::fake()->create('outside_upload.pdf', 100, 'application/pdf');
        $res2 = $this->post(route('meetings.documents.upload', $meeting->MaPhienHop), [
            'doc_source' => 'upload_new',
            'MaHoSo' => $outsideDossier->MaHoSo,
            'TenTaiLieu' => 'Tài liệu ngoài phiên ' . uniqid(),
            'LoaiTaiLieu' => 'Tài liệu hồ sơ trình',
            'file' => $file,
        ]);
        $res2->assertSessionHasErrors(['MaHoSo']);
    }
}
