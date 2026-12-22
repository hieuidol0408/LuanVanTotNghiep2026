<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cập nhật lược đồ CSDL theo góp ý hướng dẫn luận văn Buổi 13:
     * 1. Thêm cột `NoiDung` vào `chuong_trinh_hop` và cho phép `MaHoSo` nullable để nhập trực tiếp nội dung chương trình.
     * 2. Cho phép `phien_hop.ThoiGianKetThuc` nullable (chỉ ghi nhận khi đóng/kết thúc phiên họp).
     * 3. Tạo bảng trung gian `tai_lieu_bieu_quyet` (MaTaiLieu, MaNoiDung) hỗ trợ đính kèm nhiều tài liệu vào biểu quyết.
     */
    public function up(): void
    {
        if (Schema::hasTable('phien_hop')) {
            DB::statement('ALTER TABLE `phien_hop` MODIFY `ThoiGianKetThuc` DATETIME NULL');
        }

        if (Schema::hasTable('chuong_trinh_hop')) {
            if (! Schema::hasColumn('chuong_trinh_hop', 'NoiDung')) {
                Schema::table('chuong_trinh_hop', function (Blueprint $table) {
                    $table->text('NoiDung')->nullable()->after('TrangThai');
                });
            }

            // Backfill NoiDung từ tiêu đề Hồ sơ trình đang liên kết nếu đang trống
            DB::statement("
                UPDATE chuong_trinh_hop c
                LEFT JOIN ho_so_trinh h ON c.MaHoSo = h.MaHoSo
                SET c.NoiDung = COALESCE(NULLIF(TRIM(c.NoiDung), ''), h.TieuDe, CONCAT('Nội dung chương trình #', c.ThuTu))
                WHERE c.NoiDung IS NULL OR TRIM(c.NoiDung) = ''
            ");

            DB::statement('ALTER TABLE `chuong_trinh_hop` MODIFY `MaHoSo` INT UNSIGNED NULL');
        }

        if (! Schema::hasTable('tai_lieu_bieu_quyet')) {
            Schema::create('tai_lieu_bieu_quyet', function (Blueprint $table) {
                $table->unsignedInteger('MaTaiLieu');
                $table->unsignedInteger('MaNoiDung');

                $table->primary(['MaTaiLieu', 'MaNoiDung']);
                $table->foreign('MaTaiLieu')->references('MaTaiLieu')->on('tai_lieu')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreign('MaNoiDung')->references('MaNoiDung')->on('noi_dung_bieu_quyet')->cascadeOnUpdate()->cascadeOnDelete();
            });
        }
    }

    /**
     * Hoàn tác các thay đổi lược đồ Buổi 13 (xóa bảng tai_lieu_bieu_quyet và gỡ cột NoiDung khỏi chuong_trinh_hop).
     */
    public function down(): void
    {
        if (Schema::hasTable('tai_lieu_bieu_quyet')) {
            Schema::dropIfExists('tai_lieu_bieu_quyet');
        }

        if (Schema::hasTable('chuong_trinh_hop')) {
            if (Schema::hasColumn('chuong_trinh_hop', 'NoiDung')) {
                Schema::table('chuong_trinh_hop', function (Blueprint $table) {
                    $table->dropColumn('NoiDung');
                });
            }
        }
    }
};
