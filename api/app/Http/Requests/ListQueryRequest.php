<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Query params compartilhados pelas listagens (index) dos endpoints REST.
 *
 * - `search` (opcional): filtro textual.
 * - `per_page` (opcional): tamanho da página (1..MAX_PER_PAGE).
 *   Use `0` para retornar todos os registros (útil em selects/dropdowns).
 * - `page` (opcional): número da página, 1-indexed.
 */
class ListQueryRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 15;
    public const MAX_PER_PAGE = 100;
    public const ALL_RECORDS = 0;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|int>>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'min:0', 'max:' . self::MAX_PER_PAGE],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function searchTerm(): string
    {
        return trim((string) $this->query('search', ''));
    }

    public function perPage(): int
    {
        return (int) $this->query('per_page', self::DEFAULT_PER_PAGE);
    }

    public function wantsAllRecords(): bool
    {
        return $this->perPage() === self::ALL_RECORDS;
    }
}
