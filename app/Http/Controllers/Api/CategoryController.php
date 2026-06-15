<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    /**
     * List categories with their product counts (cached).
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Cache::tags(['categories'])->remember(
            'categories:index',
            600,
            fn () => Category::withCount('products')->orderBy('name')->get()
        );

        return CategoryResource::collection($categories);
    }
}
