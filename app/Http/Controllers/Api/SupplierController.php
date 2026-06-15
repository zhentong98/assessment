<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class SupplierController extends Controller
{
    /**
     * List suppliers (cached).
     */
    public function index(): AnonymousResourceCollection
    {
        $suppliers = Cache::tags(['suppliers'])->remember(
            'suppliers:index',
            600,
            fn () => Supplier::orderBy('name')->get()
        );

        return SupplierResource::collection($suppliers);
    }
}
