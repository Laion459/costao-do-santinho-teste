<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Category;
use App\Support\CatalogName;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome_categoria')) {
            $this->merge([
                'nome_categoria' => trim((string) $this->input('nome_categoria')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nome_categoria' => ['sometimes', 'required', 'string', 'max:150'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('nome_categoria')) {
                return;
            }

            $id = (int) $this->route('id');
            $normalized = CatalogName::normalized((string) $this->input('nome_categoria'));

            $exists = Category::query()
                ->where('id_categoria_planejamento', '!=', $id)
                ->whereRaw('lower(trim(nome_categoria)) = ?', [$normalized])
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'nome_categoria',
                    'Já existe uma categoria com este nome.'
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
            'nome_categoria.required' => 'O nome da categoria é obrigatório.',
            'nome_categoria.max' => 'O nome da categoria não pode ter mais que 150 caracteres.',
        ];
    }
}
