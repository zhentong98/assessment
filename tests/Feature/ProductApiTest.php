<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'sku', 'price', 'stock_quantity', 'in_stock']],
                'links',
                'meta' => ['current_page', 'total', 'per_page'],
            ])
            ->assertJsonCount(3, 'data');
    }

    public function test_guest_can_view_a_single_product(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.sku', $product->sku);
    }

    public function test_guest_cannot_create_a_product(): void
    {
        $this->postJson('/api/products', [])
            ->assertUnauthorized(); // 401
    }

    public function test_authenticated_user_can_create_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $category = Category::factory()->create();

        $payload = [
            'category_id' => $category->id,
            'name' => 'Mechanical Keyboard',
            'sku' => 'mk-100',
            'price' => 149.90,
            'stock_quantity' => 25,
        ];

        $this->postJson('/api/products', $payload)
            ->assertCreated() // 201
            ->assertJsonPath('data.name', 'Mechanical Keyboard');

        $this->assertDatabaseHas('products', [
            'name' => 'Mechanical Keyboard',
            'sku' => 'MK-100', // 修改器转大写 / mutator uppercases
        ]);
    }

    public function test_create_product_validation_fails_with_invalid_data(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/products', [
            'name' => '',
            'price' => -5,
            'stock_quantity' => 'abc',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id', 'name', 'sku', 'price', 'stock_quantity']);
    }

    public function test_authenticated_user_can_update_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = Product::factory()->create(['price' => 10]);

        $this->putJson("/api/products/{$product->id}", ['price' => 99.99])
            ->assertOk()
            ->assertJsonPath('data.price', '99.99');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'price' => 99.99]);
    }

    public function test_authenticated_user_can_soft_delete_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk();

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // 软删除后列表不再返回 / excluded from listing after soft delete
        $this->getJson('/api/products')->assertJsonCount(0, 'data');
    }

    public function test_products_can_be_filtered_by_category_price_and_stock(): void
    {
        $catA = Category::factory()->create();
        $catB = Category::factory()->create();

        Product::factory()->for($catA)->create(['price' => 50, 'stock_quantity' => 10]);
        Product::factory()->for($catA)->create(['price' => 500, 'stock_quantity' => 0]);
        Product::factory()->for($catB)->create(['price' => 80, 'stock_quantity' => 5]);

        // 按分类 A + 价格 <=100 + 有货 → 只剩第一条 / category A + price<=100 + in stock
        $this->getJson("/api/products?category_id={$catA->id}&price_max=100&in_stock=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.price', '50.00');
    }

    public function test_inactive_products_can_be_filtered(): void
    {
        Product::factory()->count(2)->create(['is_active' => true]);
        Product::factory()->inactive()->create();

        $this->getJson('/api/products?active=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
