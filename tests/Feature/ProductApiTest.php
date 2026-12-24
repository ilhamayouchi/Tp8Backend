<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_replace([
            'name' => 'Clavier mécanique',
            'description' => 'Clavier de test',
            'price' => 450,
            'quantity' => 10,
            'category_id' => null,
        ], $attributes));
    }

    private function validPayload(array $attributes = []): array
    {
        return array_replace([
            'name' => 'Ordinateur portable Lenovo',
            'description' => 'RAM 16 Go',
            'price' => 8500,
            'quantity' => 10,
        ], $attributes);
    }

    public function test_can_create_product_and_get_resource(): void
    {
        $category = Category::create(['name' => 'Informatique']);

        $response = $this->postJson('/api/products', $this->validPayload([
            'category_id' => $category->id,
            'price' => 8500.50,
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Ordinateur portable Lenovo')
            ->assertJsonPath('data.price', '8500.50')
            ->assertJsonPath('data.quantity', 10)
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.category.name', 'Informatique')
            ->assertJsonStructure(['data' => ['id', 'name', 'description',
                'price', 'quantity', 'category_id', 'category', 'created_at']]);

        $this->assertDatabaseHas('products', [
            'id' => $response->json('data.id'),
            'category_id' => $category->id,
        ]);
    }

    public function test_create_without_optional_fields(): void
    {
        $this->postJson('/api/products', [
            'name' => 'Câble HDMI',
            'price' => 0,
            'quantity' => 0,
        ])->assertCreated()
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.category', null)
            ->assertJsonPath('data.price', '0.00');
    }

    public function test_invalid_create_returns_validation_errors(): void
    {
        $this->postJson('/api/products', [
            'name' => '',
            'description' => 'Produit de test',
            'price' => -100,
            'quantity' => -5,
            'category_id' => 999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'quantity', 'category_id']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_price_precision_and_database_limits(): void
    {
        $this->postJson('/api/products', $this->validPayload(['price' => 1000000]))
            ->assertUnprocessable()->assertJsonValidationErrors('price');

        $this->postJson('/api/products', $this->validPayload(['price' => 10.123]))
            ->assertUnprocessable()->assertJsonValidationErrors('price');

        $this->postJson('/api/products', $this->validPayload(['quantity' => 2147483648]))
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
    }

    public function test_can_list_products(): void
    {
        $this->product(['name' => 'Produit A']);
        $this->product(['name' => 'Produit B']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Produit A')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_empty_list_is_valid(): void
    {
        $this->getJson('/api/products')->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_can_show_product(): void
    {
        $product = $this->product();

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', $product->name);
    }

    public function test_unknown_product_returns_404_json(): void
    {
        $this->get('/api/products/99999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_patch_updates_only_supplied_fields(): void
    {
        $product = $this->product();

        $this->patchJson('/api/products/'.$product->id, [
            'price' => 499.90,
            'quantity' => 15,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Clavier mécanique')
            ->assertJsonPath('data.price', '499.90')
            ->assertJsonPath('data.quantity', 15);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 15]);
    }

    public function test_put_updates_a_product(): void
    {
        $product = $this->product();

        $this->putJson('/api/products/'.$product->id, $this->validPayload())
            ->assertOk()
            ->assertJsonPath('data.name', 'Ordinateur portable Lenovo');
    }

    public function test_patch_invalid_fields_returns_422(): void
    {
        $product = $this->product();
        $this->patchJson('/api/products/'.$product->id, [
            'price' => -10,
            'quantity' => 1.5,
            'name' => null,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'quantity', 'name']);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 10]);
    }

    public function test_can_delete_product(): void
    {
        $product = $this->product();

        $this->deleteJson('/api/products/'.$product->id)->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->getJson('/api/products/'.$product->id)->assertNotFound();
    }

    public function test_pagination_and_links_keep_query_string(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->product(['name' => 'Lenovo '.$i]);
        }

        $page = $this->getJson('/api/products?name=Lenovo&sort=id&page=1')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2);

        $this->assertStringContainsString('name=Lenovo', $page->json('links.next'));
        $this->getJson('/api/products?name=Lenovo&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_name_and_price_range_filters_can_be_combined(): void
    {
        $this->product(['name' => 'Lenovo A', 'price' => 6000]);
        $this->product(['name' => 'Lenovo B', 'price' => 13000]);
        $this->product(['name' => 'HP A', 'price' => 6000]);

        $this->getJson('/api/products?name=Lenovo&price_min=5000&price_max=12000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Lenovo A');
    }

    public function test_maximum_price_filter_works_independently(): void
    {
        $this->product(['name' => 'Petit prix', 'price' => 100]);
        $this->product(['name' => 'Grand prix', 'price' => 1000]);

        $this->getJson('/api/products?price_max=500')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Petit prix');

        $this->getJson('/api/products?price_min=500')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Grand prix');
    }

    public function test_multi_column_ordering(): void
    {
        $this->product(['name' => 'A', 'price' => 100, 'quantity' => 5]);
        $this->product(['name' => 'B', 'price' => 200, 'quantity' => 1]);
        $this->product(['name' => 'C', 'price' => 100, 'quantity' => 9]);

        $this->getJson('/api/products?sort=price,quantity&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'B')
            ->assertJsonPath('data.1.name', 'C')
            ->assertJsonPath('data.2.name', 'A');
    }

    public function test_unknown_sort_columns_use_safe_fallback(): void
    {
        $a = $this->product(['price' => 900]);
        $b = $this->product(['price' => 100]);

        $this->getJson('/api/products?sort=not_a_column&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $a->id)
            ->assertJsonPath('data.1.id', $b->id);
    }

    public function test_invalid_query_parameters_are_rejected(): void
    {
        $this->getJson('/api/products?price_min=100&price_max=10&direction=random&page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max', 'direction', 'page']);

        $this->getJson('/api/products?sort[]=price')
            ->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_category_relation_can_change_and_be_removed(): void
    {
        $category = Category::create(['name' => 'Accessoires']);
        $product = $this->product();

        $this->patchJson('/api/products/'.$product->id, ['category_id' => $category->id])
            ->assertOk()->assertJsonPath('data.category.name', 'Accessoires');

        $this->assertEquals($category->id, $product->fresh()->category->id);
        $this->assertEquals($product->id, $category->products()->first()->id);

        $this->patchJson('/api/products/'.$product->id, ['category_id' => null])
            ->assertOk()->assertJsonPath('data.category', null);
    }

    public function test_category_deletion_cascades_to_linked_products(): void
    {
        $category = Category::create(['name' => 'Accessoires']);
        $linked = $this->product(['category_id' => $category->id]);
        $unlinked = $this->product();

        $category->delete();

        $this->assertDatabaseMissing('products', ['id' => $linked->id]);
        $this->assertDatabaseHas('products', ['id' => $unlinked->id]);
    }
}
