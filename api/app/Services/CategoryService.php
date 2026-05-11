<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Repositories\CategoryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CategoryService
{
    private const MSG_CATEGORY_HAS_PRODUCTS = 'Não é possível excluir esta categoria porque existem produtos vinculados a ela. Exclua ou reassocie os produtos antes.';

    public function __construct(private CategoryRepository $repo) {}

    public function listAll(string $search = ''): Collection
    {
        return $this->repo->all($search);
    }

    public function paginate(string $search, int $perPage): LengthAwarePaginator
    {
        return $this->repo->paginate($search, $perPage);
    }

    public function find(int $id): Category
    {
        return $this->repo->find($id) ?? throw (new ModelNotFoundException())->setModel(Category::class, [$id]);
    }

    public function create(array $data): Category
    {
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): Category
    {
        return $this->repo->update($this->find($id), $data);
    }

    public function delete(int $id): void
    {
        $category = $this->find($id);

        if ($category->products()->exists()) {
            throw new ConflictHttpException(self::MSG_CATEGORY_HAS_PRODUCTS);
        }

        $this->repo->delete($category);
    }
}
