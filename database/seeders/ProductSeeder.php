<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all();
        $supplierIds = Supplier::pluck('id');

        // 每个分类下建 8 个产品,每个随机关联 1~3 个供应商
        // 8 products per category, each linked to 1-3 random suppliers
        $categories->each(function (Category $category) use ($supplierIds) {
            Product::factory()
                ->count(8)
                ->for($category)
                ->create()
                ->each(function (Product $product) use ($supplierIds) {
                    $product->suppliers()->attach(
                        $supplierIds->random(rand(1, 3))->all()
                    );
                });
        });
    }
}
