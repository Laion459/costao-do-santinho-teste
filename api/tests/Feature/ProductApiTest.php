<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_empty_data_when_no_products(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_index_includes_nested_category(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Bebidas']);
        Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Água',
            'valor_produto' => 3.5,
        ]);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonPath('data.0.nome_produto', 'Água')
            ->assertJsonPath('data.0.category.nome_categoria', 'Bebidas');
    }

    public function test_index_paginates_products(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'X']);
        for ($i = 1; $i <= 25; $i++) {
            Product::query()->create([
                'id_categoria_produto' => $category->id_categoria_planejamento,
                'nome_produto' => 'Prod-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'valor_produto' => $i,
            ]);
        }

        $response = $this->getJson('/api/products?per_page=10&page=3');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_store_creates_product_and_returns_201(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Doces']);

        $response = $this->postJson('/api/products', [
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Brigadeiro',
            'valor_produto' => 4.2,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome_produto', 'Brigadeiro')
            ->assertJsonPath('data.valor_produto', 4.2)
            ->assertJsonPath('data.id_categoria_produto', $category->id_categoria_planejamento);

        $this->assertDatabaseHas('tb_produto', [
            'nome_produto' => 'Brigadeiro',
            'id_categoria_produto' => $category->id_categoria_planejamento,
        ]);
    }

    public function test_store_rejects_duplicate_product_in_same_category_case_insensitive(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Hortifruti']);

        $this->postJson('/api/products', [
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Banana',
            'valor_produto' => 1,
        ])->assertCreated();

        $response = $this->postJson('/api/products', [
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => '  BANANA  ',
            'valor_produto' => 2,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_produto']);
    }

    public function test_store_allows_same_product_name_in_different_categories(): void
    {
        $a = Category::query()->create(['nome_categoria' => 'A']);
        $b = Category::query()->create(['nome_categoria' => 'B']);

        $this->postJson('/api/products', [
            'id_categoria_produto' => $a->id_categoria_planejamento,
            'nome_produto' => 'Água',
            'valor_produto' => 1,
        ])->assertCreated();

        $response = $this->postJson('/api/products', [
            'id_categoria_produto' => $b->id_categoria_planejamento,
            'nome_produto' => 'água',
            'valor_produto' => 2,
        ]);

        $response->assertCreated();
    }

    public function test_update_rejects_product_when_target_category_has_same_normalized_name(): void
    {
        $catA = Category::query()->create(['nome_categoria' => 'A']);
        $catB = Category::query()->create(['nome_categoria' => 'B']);

        Product::query()->create([
            'id_categoria_produto' => $catB->id_categoria_planejamento,
            'nome_produto' => 'Banana',
            'valor_produto' => 1,
        ]);

        $product = Product::query()->create([
            'id_categoria_produto' => $catA->id_categoria_planejamento,
            'nome_produto' => 'Maçã',
            'valor_produto' => 2,
        ]);

        $response = $this->putJson('/api/products/'.$product->id_produto, [
            'id_categoria_produto' => $catB->id_categoria_planejamento,
            'nome_produto' => 'banana',
            'valor_produto' => 3,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_produto']);
    }

    public function test_update_rejects_moving_product_to_category_that_already_has_same_name(): void
    {
        $catA = Category::query()->create(['nome_categoria' => 'A']);
        $catB = Category::query()->create(['nome_categoria' => 'B']);

        Product::query()->create([
            'id_categoria_produto' => $catB->id_categoria_planejamento,
            'nome_produto' => 'Banana',
            'valor_produto' => 1,
        ]);

        $product = Product::query()->create([
            'id_categoria_produto' => $catA->id_categoria_planejamento,
            'nome_produto' => 'Banana',
            'valor_produto' => 2,
        ]);

        $response = $this->putJson('/api/products/'.$product->id_produto, [
            'id_categoria_produto' => $catB->id_categoria_planejamento,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_produto']);
    }

    public function test_update_allows_changing_only_price_without_triggering_name_collision(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Cat']);
        $product = Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Item',
            'valor_produto' => 1,
        ]);

        $response = $this->putJson('/api/products/'.$product->id_produto, [
            'valor_produto' => 99,
        ]);

        $response->assertOk();
        $this->assertEqualsWithDelta(99.0, (float) $response->json('data.valor_produto'), 0.001);
    }

    public function test_store_validation_rejects_unknown_category(): void
    {
        $response = $this->postJson('/api/products', [
            'id_categoria_produto' => 42_424,
            'nome_produto' => 'X',
            'valor_produto' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['id_categoria_produto']);
    }

    public function test_store_validation_rejects_negative_price(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Cat']);

        $response = $this->postJson('/api/products', [
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'X',
            'valor_produto' => -1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['valor_produto']);
    }

    public function test_show_returns_product_with_category(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Saladas']);
        $product = Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Caesar',
            'valor_produto' => 32,
        ]);

        $response = $this->getJson('/api/products/'.$product->id_produto);

        $response->assertOk()
            ->assertJsonPath('data.id_produto', $product->id_produto)
            ->assertJsonPath('data.category.nome_categoria', 'Saladas');
    }

    public function test_show_returns_404_for_unknown_id(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Resource not found.');
    }

    public function test_update_changes_product(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'A']);
        $categoryB = Category::query()->create(['nome_categoria' => 'B']);
        $product = Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Antigo',
            'valor_produto' => 10,
        ]);

        $response = $this->putJson('/api/products/'.$product->id_produto, [
            'id_categoria_produto' => $categoryB->id_categoria_planejamento,
            'nome_produto' => 'Novo',
            'valor_produto' => 20.5,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome_produto', 'Novo')
            ->assertJsonPath('data.valor_produto', 20.5)
            ->assertJsonPath('data.id_categoria_produto', $categoryB->id_categoria_planejamento);
    }

    public function test_destroy_returns_204(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'C']);
        $product = Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Remover',
            'valor_produto' => 1,
        ]);

        $response = $this->deleteJson('/api/products/'.$product->id_produto);

        $response->assertNoContent();
        $this->assertDatabaseMissing('tb_produto', [
            'id_produto' => $product->id_produto,
        ]);
    }
}
