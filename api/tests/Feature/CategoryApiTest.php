<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_empty_data_when_no_categories(): void
    {
        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_index_supports_search_filter(): void
    {
        Category::query()->create(['nome_categoria' => 'Bebidas']);
        Category::query()->create(['nome_categoria' => 'Snacks']);

        $response = $this->getJson('/api/categories?search=beb');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertSame('Bebidas', $response->json('data.0.nome_categoria'));
        $this->assertSame(1, $response->json('meta.total'));
    }

    public function test_index_paginates_results(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Category::query()->create(['nome_categoria' => 'Cat-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $response = $this->getJson('/api/categories?per_page=10&page=2');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 30)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_index_returns_all_records_when_per_page_is_zero(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Category::query()->create(['nome_categoria' => 'Cat-' . $i]);
        }

        $response = $this->getJson('/api/categories?per_page=0');

        $response->assertOk()
            ->assertJsonCount(25, 'data');

        $this->assertArrayNotHasKey('meta', $response->json());
        $this->assertArrayNotHasKey('links', $response->json());
    }

    public function test_index_rejects_invalid_per_page(): void
    {
        $response = $this->getJson('/api/categories?per_page=999');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_store_creates_category_and_returns_201(): void
    {
        $response = $this->postJson('/api/categories', [
            'nome_categoria' => 'Lanches',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome_categoria', 'Lanches');

        $this->assertDatabaseHas('tb_categoria_produto', [
            'nome_categoria' => 'Lanches',
        ]);
    }

    public function test_store_rejects_duplicate_category_case_insensitive(): void
    {
        $this->postJson('/api/categories', ['nome_categoria' => 'Frutas'])->assertCreated();

        $response = $this->postJson('/api/categories', ['nome_categoria' => '  FRUTAS  ']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_categoria']);
    }

    public function test_update_allows_same_category_name_when_normalized_equals_current(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Doces']);

        $response = $this->putJson('/api/categories/'.$category->id_categoria_planejamento, [
            'nome_categoria' => '  DOCES  ',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome_categoria', 'DOCES');
    }

    public function test_update_rejects_category_name_used_by_another_category(): void
    {
        Category::query()->create(['nome_categoria' => 'Bebidas']);
        $other = Category::query()->create(['nome_categoria' => 'Snacks']);

        $response = $this->putJson('/api/categories/'.$other->id_categoria_planejamento, [
            'nome_categoria' => 'bebidas',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_categoria']);
    }

    public function test_store_validation_requires_nome_categoria(): void
    {
        $response = $this->postJson('/api/categories', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nome_categoria']);
    }

    public function test_show_returns_category(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Sobremesas']);

        $response = $this->getJson('/api/categories/'.$category->id_categoria_planejamento);

        $response->assertOk()
            ->assertJsonPath('data.id_categoria_planejamento', $category->id_categoria_planejamento)
            ->assertJsonPath('data.nome_categoria', 'Sobremesas');
    }

    public function test_show_returns_404_for_unknown_id(): void
    {
        $response = $this->getJson('/api/categories/99999');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Resource not found.');
    }

    public function test_update_changes_category(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Antigo']);

        $response = $this->putJson('/api/categories/'.$category->id_categoria_planejamento, [
            'nome_categoria' => 'Novo nome',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome_categoria', 'Novo nome');

        $this->assertDatabaseHas('tb_categoria_produto', [
            'id_categoria_planejamento' => $category->id_categoria_planejamento,
            'nome_categoria' => 'Novo nome',
        ]);
    }

    public function test_destroy_returns_204(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Vazia']);

        $response = $this->deleteJson('/api/categories/'.$category->id_categoria_planejamento);

        $response->assertNoContent();
        $this->assertDatabaseMissing('tb_categoria_produto', [
            'id_categoria_planejamento' => $category->id_categoria_planejamento,
        ]);
    }

    public function test_destroy_returns_409_when_category_has_products(): void
    {
        $category = Category::query()->create(['nome_categoria' => 'Com itens']);
        Product::query()->create([
            'id_categoria_produto' => $category->id_categoria_planejamento,
            'nome_produto' => 'Item',
            'valor_produto' => 10.5,
        ]);

        $response = $this->deleteJson('/api/categories/'.$category->id_categoria_planejamento);

        $response->assertStatus(409)
            ->assertJsonFragment([
                'message' => 'Não é possível excluir esta categoria porque existem produtos vinculados a ela. Exclua ou reassocie os produtos antes.',
            ]);
        $this->assertDatabaseHas('tb_categoria_produto', [
            'id_categoria_planejamento' => $category->id_categoria_planejamento,
        ]);
    }
}
