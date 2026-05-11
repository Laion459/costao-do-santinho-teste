<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
