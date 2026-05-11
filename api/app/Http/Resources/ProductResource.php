<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_produto' => $this->id_produto,
            'id_categoria_produto' => $this->id_categoria_produto,
            'nome_produto' => $this->nome_produto,
            'valor_produto' => (float) $this->valor_produto,
            'data_cadastro' => optional($this->data_cadastro)->toIso8601String(),
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}
