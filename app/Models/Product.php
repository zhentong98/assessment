<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'description',
        'price',
        'stock_quantity',
        'is_active',
    ];

    /**
     * 类型转换 / Attribute casting.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',          // 始终返回两位小数字符串 / always 2-decimal precision
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ----------------------------------------------------------------
    // 关系 / Relationships
    // ----------------------------------------------------------------

    /**
     * 产品属于一个分类 / Product belongs to a category.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * 产品有多个供应商(多对多)/ Product has many suppliers.
     *
     * @return BelongsToMany<Supplier, $this>
     */
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class);
    }

    // ----------------------------------------------------------------
    // 访问器 / 修改器 / Accessor & Mutator
    // ----------------------------------------------------------------

    /**
     * SKU 修改器:存储前统一转大写并去空格 / normalize SKU to UPPERCASE on save.
     * 访问器:读取时也保证大写 / accessor keeps it uppercase on read.
     */
    protected function sku(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : strtoupper($value),
            set: fn (string $value) => strtoupper(trim($value)),
        );
    }

    /**
     * 只读访问器:是否有库存 / read-only accessor: is the product in stock?
     */
    protected function inStock(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->stock_quantity > 0,
        );
    }

    // ----------------------------------------------------------------
    // 查询作用域 / Query Scopes
    // ----------------------------------------------------------------

    /**
     * 只查启用的产品 / only active products.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * 组合过滤:分类 / 价格区间 / 库存水平 / combined filter.
     *
     * @param  Builder<Product>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        // 按分类 / by category
        $query->when(
            $filters['category_id'] ?? null,
            fn (Builder $q, $categoryId) => $q->where('category_id', $categoryId)
        );

        // 价格下限 / min price
        $query->when(
            $filters['price_min'] ?? null,
            fn (Builder $q, $min) => $q->where('price', '>=', $min)
        );

        // 价格上限 / max price
        $query->when(
            $filters['price_max'] ?? null,
            fn (Builder $q, $max) => $q->where('price', '<=', $max)
        );

        // 库存水平:in_stock=1 只看有货,=0 只看缺货 / stock level filter
        $query->when(
            array_key_exists('in_stock', $filters) && $filters['in_stock'] !== null,
            fn (Builder $q) => filter_var($filters['in_stock'], FILTER_VALIDATE_BOOLEAN)
                ? $q->where('stock_quantity', '>', 0)
                : $q->where('stock_quantity', '=', 0)
        );

        // 低库存阈值:low_stock=10 → 库存 <= 10 / low-stock threshold
        $query->when(
            $filters['low_stock'] ?? null,
            fn (Builder $q, $threshold) => $q->where('stock_quantity', '<=', $threshold)
        );
    }
}
