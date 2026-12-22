<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bổ sung cột ThoiGianKetThucDuKien vào phien_hop phục vụ chống trùng lịch 3 lớp (BR-08).
 */
return new class extends Migration
{
    /**
     * Thêm cột ThoiGianKetThucDuKien (nullable) ngay sau ThoiGianBatDau trong bảng phien_hop.
     */
    public function up(): void
    {
        if (Schema::hasTable('phien_hop') && ! Schema::hasColumn('phien_hop', 'ThoiGianKetThucDuKien')) {
            Schema::table('phien_hop', function (Blueprint $table) {
                $table->dateTime('ThoiGianKetThucDuKien')->nullable()->after('ThoiGianBatDau');
            });
        }
    }
    /**
     * Gỡ cột ThoiGianKetThucDuKien khỏi bảng phien_hop khi hoàn tác.
     */

    public function down(): void
    {
        if (Schema::hasTable('phien_hop') && Schema::hasColumn('phien_hop', 'ThoiGianKetThucDuKien')) {
            Schema::table('phien_hop', function (Blueprint $table) {
                $table->dropColumn('ThoiGianKetThucDuKien');
            });
        }
    }
};
