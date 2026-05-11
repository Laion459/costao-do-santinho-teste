<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    public function __construct(private Category $model) {}

    public function all(string $search = ''): Collection
    {
        return $this->baseQuery($search)->get();
    }

    public function paginate(string $search, int $perPage): LengthAwarePaginator
    {
        return $this->baseQuery($search)->paginate($perPage);
    }

    public function find(int $id): ?Category
    {
        return $this->model->newQuery()->find($id);
    }

    public function create(array $data): Category
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->fresh();
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }

    private function baseQuery(string $search): Builder
    {
        $query = $this->model->newQuery();

        if ($search !== '') {
            $like = '%' . strtolower($search) . '%';
            $query->whereRaw('LOWER(nome_categoria) LIKE ?', [$like]);
        }

        return $query->orderBy('nome_categoria');
    }
}
