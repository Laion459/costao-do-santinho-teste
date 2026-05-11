<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository
{
    public function __construct(private Product $model) {}

    public function all(string $search = ''): Collection
    {
        return $this->baseQuery($search)->get();
    }

    public function paginate(string $search, int $perPage): LengthAwarePaginator
    {
        return $this->baseQuery($search)->paginate($perPage);
    }

    public function find(int $id): ?Product
    {
        return $this->model->with('category')->find($id);
    }

    public function create(array $data): Product
    {
        $product = $this->model->newQuery()->create($data);

        return $product->load('category');
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh()->load('category');
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    private function baseQuery(string $search): Builder
    {
        $query = $this->model->with('category');

        if ($search !== '') {
            $like = '%' . strtolower($search) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(nome_produto) LIKE ?', [$like])
                    ->orWhereHas('category', fn (Builder $q2) => $q2->whereRaw('LOWER(nome_categoria) LIKE ?', [$like]));
            });
        }

        return $query->orderBy('nome_produto');
    }
}
