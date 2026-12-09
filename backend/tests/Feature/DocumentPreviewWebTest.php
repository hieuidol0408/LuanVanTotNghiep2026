<?php

namespace Tests\Feature;

use App\Models\TaiLieu;
use App\Models\User;
use App\Services\DocumentPreviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewWebTest extends TestCase
{
    use DatabaseTransactions;

    protected User $secretary;
    protected TaiLieu $doc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->secretary = User::where('email', 'thuky_hdt@stu.edu.vn')->first()
            ?? User::factory()->create(['role' => 'SECRETARY']);

        $this->doc = TaiLieu::first() ?? TaiLieu::create([
            'TenTaiLieu' => 'Tài liệu thử nghiệm xem trực tuyến',
            'LoaiTaiLieu' => 'Tờ trình đính kèm',
            'DuongDan' => '/storage/documents/submissions/sample.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 2048,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $this->secretary->MaNguoiDung,
        ]);
    }

    /**
     * 1. Kiểm tra trang xem trước tài liệu toàn màn hình hoạt động thành công
     */
    public function test_document_preview_page_renders(): void
    {
        $response = $this->actingAs($this->secretary)->get(route('documents.preview', $this->doc->MaTaiLieu));

        $response->assertStatus(200);
        $response->assertSee('Trình xem văn bản trực tiếp');
        $response->assertSee($this->doc->TenTaiLieu);
        $response->assertDontSee('class="stu-sidebar"', false);
        $response->assertSee('class="stu-reader-shell"', false);
    }

    /**
     * 2. Kiểm tra API trả về nội dung phân tích tệp (JSON) phục vụ modal xem trực tuyến
     */
    public function test_document_content_api_returns_json(): void
    {
        $response = $this->actingAs($this->secretary)->getJson(route('documents.content', $this->doc->MaTaiLieu));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('id', $this->doc->MaTaiLieu)
            ->assertJsonPath('title', $this->doc->TenTaiLieu);
    }

    /**
     * 3. Kiểm tra xem file trực tiếp (Stream inline) cho tệp PDF
     */
    public function test_document_view_inline_stream(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('kiem_tra.pdf', 500, 'application/pdf');
        $path = $file->storeAs('documents/test', 'kiem_tra.pdf', 'public');

        $pdfDoc = TaiLieu::create([
            'TenTaiLieu' => 'Tệp PDF xem trực tiếp',
            'LoaiTaiLieu' => 'Tờ trình đính kèm',
            'DuongDan' => '/storage/' . $path,
            'DinhDang' => 'pdf',
            'DungLuong' => 500 * 1024,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $this->secretary->MaNguoiDung,
        ]);

        $response = $this->actingAs($this->secretary)->get(route('documents.view', $pdfDoc->MaTaiLieu));

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    /**
     * 4. Kiểm tra DocumentPreviewService xử lý tệp DOCX thực tế
     */
    public function test_preview_service_parses_real_docx(): void
    {
        $realDocx = storage_path('app/public/documents/submissions/1795332478_18_11_HoiDongTruong.docx');
        if (!file_exists($realDocx)) {
            $this->markTestSkipped('Chưa có tệp 18_11_HoiDongTruong.docx mẫu để kiểm thử.');
        }

        $service = new DocumentPreviewService();
        $html = $service->convertDocxToHtml($realDocx);

        $this->assertStringContainsString('docx-preview-content', $html);
        $this->assertStringContainsString('TRƯỜNG ĐẠI HỌC CÔNG NGHỆ SÀI GÒN', $html);
    }

    /**
     * 5. File vật lý chưa tồn tại: ?raw=1 trả 404 JSON, /content không rò file_url và /preview báo rõ ràng
     */
    public function test_missing_physical_file_is_handled_cleanly_across_endpoints(): void
    {
        $missingDoc = TaiLieu::create([
            'TenTaiLieu' => 'Tài liệu minh họa chưa có file',
            'LoaiTaiLieu' => 'Tờ trình đính kèm',
            'DuongDan' => '/storage/documents/submissions/nonexistent_demo_file.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 1024,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $this->secretary->MaNguoiDung,
        ]);

        $this->actingAs($this->secretary)
            ->get(route('documents.view', ['id' => $missingDoc->MaTaiLieu, 'raw' => 1]))
            ->assertStatus(404)
            ->assertJsonPath('file_missing', true);

        $this->actingAs($this->secretary)
            ->getJson(route('documents.content', $missingDoc->MaTaiLieu))
            ->assertOk()
            ->assertJsonPath('file_exists', false)
            ->assertJsonMissingPath('file_url');

        $this->actingAs($this->secretary)
            ->get(route('documents.preview', $missingDoc->MaTaiLieu))
            ->assertOk()
            ->assertSee('Chưa có tệp vật lý')
            ->assertSee(route('documents.download', $missingDoc->MaTaiLieu));
    }

    /**
     * 6. Tài liệu INTERNAL bị chặn truy cập với UNIT_REP ở cả /content và ?raw=1
     */
    public function test_internal_document_blocks_non_council_user(): void
    {
        $unitRep = User::where('email', 'daotao@stu.edu.vn')->firstOrFail();

        $internalDoc = TaiLieu::create([
            'TenTaiLieu' => 'Biên bản họp kín HĐT',
            'LoaiTaiLieu' => 'INTERNAL',
            'DuongDan' => '/storage/documents/internal/secret_test.pdf',
            'DinhDang' => 'pdf',
            'DungLuong' => 1024,
            'NgayTaiLen' => now(),
            'MaNguoiDung' => $this->secretary->MaNguoiDung,
        ]);

        $this->actingAs($unitRep)
            ->getJson(route('documents.content', $internalDoc->MaTaiLieu))
            ->assertStatus(403);

        $this->actingAs($unitRep)
            ->get(route('documents.view', ['id' => $internalDoc->MaTaiLieu, 'raw' => 1]))
            ->assertStatus(403);
    }

    /**
     * 7. DocumentPreviewService giữ đúng vị trí cột khi XLSX có ô trống (sparse columns) và inlineStr
     */
    public function test_preview_service_preserves_xlsx_sparse_columns_and_inline_str(): void
    {
        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'stu_sparse_test_' . uniqid() . '.xlsx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets><sheet name="Báo cáo" sheetId="1"/></sheets></workbook>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Cột A</t></is></c><c r="C1" t="inlineStr"><is><t>Cột C</t></is></c></row></sheetData></worksheet>');
        $zip->close();

        try {
            $service = new DocumentPreviewService();
            $res = $service->convertXlsxToHtml($tmpXlsx);

            $this->assertTrue($res['success']);
            $this->assertCount(1, $res['sheets']);
            $html = $res['sheets'][0]['html'];
            // Phải có đúng 3 ô th (A, B trống, C) để Cột C không bị dồn sang cột B
            $this->assertEquals(3, substr_count($html, '<th'));
            $this->assertStringContainsString('Cột A', $html);
            $this->assertStringContainsString('Cột C', $html);
        } finally {
            @unlink($tmpXlsx);
        }
    }

    /**
     * 8. Tài nguyên PDF.js offline và trình xem stu-doc-viewer.js sẵn sàng cục bộ
     */
    public function test_offline_pdfjs_and_viewer_assets_exist(): void
    {
        $this->assertFileExists(public_path('vendor/pdfjs/pdf.min.js'));
        $this->assertFileExists(public_path('vendor/pdfjs/pdf.worker.min.js'));
        $this->assertFileExists(public_path('js/stu-doc-viewer.js'));

        $this->actingAs($this->secretary)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('vendor/pdfjs/pdf.min.js', false)
            ->assertSee('js/stu-doc-viewer.js', false);
    }
}
