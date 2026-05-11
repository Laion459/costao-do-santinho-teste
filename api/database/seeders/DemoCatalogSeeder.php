<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Catálogo fictício para desenvolvimento local / demonstração no Docker.
 * Idempotente: usa {@see Category::firstOrCreate} e {@see Product::firstOrCreate} para reexecuções sem duplicar linhas.
 */
class DemoCatalogSeeder extends Seeder
{
    /**
     * @var array<string, list<array{nome: string, valor: float}>>
     */
    private const CATALOG = [
        'Bebidas' => [
            ['nome' => 'Água mineral 500 ml', 'valor' => 6.5],
            ['nome' => 'Suco natural — laranja', 'valor' => 14.0],
            ['nome' => 'Refrigerante lata', 'valor' => 8.9],
        ],
        'Refeições' => [
            ['nome' => 'Prato executivo do dia', 'valor' => 42.9],
            ['nome' => 'Salada Caesar', 'valor' => 36.0],
        ],
        'Sobremesas' => [
            ['nome' => 'Petit gâteau', 'valor' => 24.5],
            ['nome' => 'Sorvete artesanal (2 bolas)', 'valor' => 18.0],
        ],
        'Lanches e cafés' => [
            ['nome' => 'Café expresso', 'valor' => 9.0],
            ['nome' => 'Sanduíche natural', 'valor' => 22.5],
        ],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $nomeCategoria => $produtos) {
            $categoria = Category::query()->firstOrCreate(
                ['nome_categoria' => $nomeCategoria],
            );

            foreach ($produtos as $item) {
                Product::query()->firstOrCreate(
                    [
                        'id_categoria_produto' => $categoria->id_categoria_planejamento,
                        'nome_produto' => $item['nome'],
                    ],
                    ['valor_produto' => $item['valor']],
                );
            }
        }
    }
}
