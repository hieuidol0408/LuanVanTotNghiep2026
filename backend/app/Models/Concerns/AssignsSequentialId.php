<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tự động cấp khóa chính tăng tuần tự (MAX(id) + 1) để cột Mã luôn nối tiếp từ nhỏ đến lớn,
 * tránh nhảy cóc ID khi xóa bản ghi đuôi hoặc rollback transaction kiểm thử.
 */
trait AssignsSequentialId
{
    /**
     * Tắt chế độ tự tăng mặc định của Eloquent để sử dụng mã tuần tự tự quản lý.
     */
    public function initializeAssignsSequentialId(): void
    {
        $this->incrementing = false;
    }

    /**
     * Đăng ký sự kiện `creating` tự gán khóa chính = `MAX(id) + 1` nếu bản ghi chưa có mã.
     */
    protected static function bootAssignsSequentialId(): void
    {
        static::creating(function (Model $model): void {
            $keyName = $model->getKeyName();
            if (empty($model->getAttribute($keyName))) {
                $maxId = (int) DB::table($model->getTable())->max($keyName);
                $model->setAttribute($keyName, $maxId + 1);
            }
        });
    }
}
