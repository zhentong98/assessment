<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        // 10 个随机供应商 / 10 random suppliers
        Supplier::factory()->count(10)->create();
    }
}
