<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    /** 缓存标签 / cache tag for all product-related entries */
    private const CACHE_TAG = 'products';

    /** 缓存时长(秒)/ cache TTL in seconds */
    private const CACHE_TTL = 600;

    /**
     * List products with filtering (category, price range, stock), search, sorting and pagination.
     */
    public function index(IndexProductRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Product::query()
            ->with(['category', 'suppliers'])
            ->filter($filters);                       // 模型 scope / model scope

        // 启用状态过滤 / active filter
        if (array_key_exists('active', $filters)) {
            $query->where('is_active', $filters['active']);
        }

        // 关键字搜索 name / sku / keyword search
        if (! empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%");
            });
        }

        // 排序 / sorting
        $query->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc');

        // 缓存键含过滤参数 + 页码,不同查询各自缓存 / cache key keyed by filters + page
        ksort($filters);
        $cacheKey = 'products:index:'.md5(json_encode($filters).':page:'.$request->integer('page', 1));

        $products = Cache::tags([self::CACHE_TAG])->remember(
            $cacheKey,
            self::CACHE_TTL,
            fn () => $query->paginate($filters['per_page'] ?? 15)->withQueryString()
        );

        return ProductResource::collection($products);
    }

    /**
     * Create a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        $product = Product::create(Arr::except($data, ['supplier_ids']));

        if (! empty($data['supplier_ids'])) {
            $product->suppliers()->sync($data['supplier_ids']);
        }

        $this->flushCache();

        return ProductResource::make($product->load(['category', 'suppliers']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single product (cached).
     */
    public function show(Product $product): ProductResource
    {
        $product = Cache::tags([self::CACHE_TAG])->remember(
            "products:show:{$product->id}",
            self::CACHE_TTL,
            fn () => $product->load(['category', 'suppliers'])
        );

        return ProductResource::make($product);
    }

    /**
     * Update a product.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $data = $request->validated();

        $product->update(Arr::except($data, ['supplier_ids']));

        if (array_key_exists('supplier_ids', $data)) {
            $product->suppliers()->sync($data['supplier_ids']);
        }

        $this->flushCache();

        return ProductResource::make($product->load(['category', 'suppliers']));
    }

    /**
     * Soft-delete a product.
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        $this->flushCache();

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    /**
     * 写操作后清空产品缓存组,并清分类缓存(因含 products_count)。
     * Invalidate product cache + category cache (it carries products_count) after writes.
     */
    private function flushCache(): void
    {
        Cache::tags([self::CACHE_TAG, 'categories'])->flush();
    }
}
