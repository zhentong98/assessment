<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 产品表(核心)/ Products (core table).
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // 外键:所属分类。分类被删时限制(restrict),避免误删带产品的分类
            // FK to category; restrict on delete so a category with products can't be deleted by accident
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->string('name');
            $table->string('sku')->unique();                 // 库存单位编号,唯一 / unique stock keeping unit
            $table->text('description')->nullable();

            // 金额用 DECIMAL,绝不用 FLOAT(避免精度误差)/ money as DECIMAL, never FLOAT
            $table->decimal('price', 10, 2);

            $table->unsignedInteger('stock_quantity')->default(0);   // 支持库存过滤 / for stock-level filter
            $table->boolean('is_active')->default(true);             // 给 scope 用 / used by scope

            $table->timestamps();
            $table->softDeletes();                            // deleted_at 软删除 / soft delete column

            // 常用过滤字段加索引,提升查询性能 / index frequently-filtered columns
            $table->index('price');
            $table->index('stock_quantity');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
