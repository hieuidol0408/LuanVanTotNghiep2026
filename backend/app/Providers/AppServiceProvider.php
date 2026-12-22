<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\Paginator;

/**
 * Nhà cung cấp dịch vụ trung tâm của ứng dụng Laravel (cấu hình schema và phân trang mặc định).
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Đăng ký các dịch vụ dùng chung vào container của ứng dụng.
     */
    public function register(): void
    {
        //
    }

    /**
     * Khởi tạo cấu hình mặc định khi ứng dụng chạy (độ dài chuỗi index MySQL 191 và giao diện phân trang STU).
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::defaultView('vendor.pagination.default');
    }
}
