<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('phien_hop') && ! Schema::hasColumn('phien_hop', 'ThoiGianKetThucDuKien')) {
            Schema::table('phien_hop', function (Blueprint $table) {
                $table->dateTime('ThoiGianKetThucDuKien')->nullable()->after('ThoiGianBatDau');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('phien_hop') && Schema::hasColumn('phien_hop', 'ThoiGianKetThucDuKien')) {
            Schema::table('phien_hop', function (Blueprint $table) {
                $table->dropColumn('ThoiGianKetThucDuKien');
            });
        }
    }
};
