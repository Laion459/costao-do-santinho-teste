<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProductService
{
    public function __construct(private ProductRepository $repo) {}

    public function listAll(string $search = ''): Collection
    {
        return $this->repo->all($search);
    }

    public function paginate(string $search, int $perPage): LengthAwarePaginator
    {
        return $this->repo->paginate($search, $perPage);
    }

    public function find(int $id): Product
    {
        return $this->repo->find($id) ?? throw (new ModelNotFoundException())->setModel(Product::class, [$id]);
    }

    public function create(array $data): Product
    {
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): Product
    {
        return $this->repo->update($this->find($id), $data);
    }

    public function delete(int $id): void
    {
        $this->repo->delete($this->find($id));
    }
}
