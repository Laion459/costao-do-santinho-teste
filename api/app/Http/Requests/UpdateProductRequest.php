<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Product;
use App\Support\CatalogName;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome_produto')) {
            $this->merge([
                'nome_produto' => trim((string) $this->input('nome_produto')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'id_categoria_produto' => [
                'sometimes',
                'required',
                'integer',
                'exists:tb_categoria_produto,id_categoria_planejamento',
            ],
            'nome_produto' => ['sometimes', 'required', 'string', 'max:150'],
            'valor_produto' => ['sometimes', 'required', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $id = (int) $this->route('id');
            $product = Product::query()->find($id);
            if ($product === null) {
                return;
            }

            $categoryId = $this->filled('id_categoria_produto')
                ? (int) $this->input('id_categoria_produto')
                : $product->id_categoria_produto;
            $nome = $this->filled('nome_produto')
                ? (string) $this->input('nome_produto')
                : $product->nome_produto;

            $normalized = CatalogName::normalized($nome);

            $exists = Product::query()
                ->where('id_categoria_produto', $categoryId)
                ->where('id_produto', '!=', $id)
                ->whereRaw('lower(trim(nome_produto)) = ?', [$normalized])
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'nome_produto',
                    'Já existe um produto com este nome nesta categoria.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_categoria_produto.required' => 'A categoria do produto é obrigatória.',
            'id_categoria_produto.exists' => 'A categoria selecionada não existe.',
            'nome_produto.required' => 'O nome do produto é obrigatório.',
            'nome_produto.max' => 'O nome do produto não pode ter mais que 150 caracteres.',
            'valor_produto.required' => 'O valor do produto é obrigatório.',
            'valor_produto.numeric' => 'O valor do produto deve ser numérico.',
            'valor_produto.min' => 'O valor do produto não pode ser negativo.',
        ];
    }
}
