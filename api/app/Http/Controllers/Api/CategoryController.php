<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListQueryRequest;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group(name: 'Categorias', description: 'CRUD de categorias de produto.')]
class CategoryController extends Controller
{
    public function __construct(private CategoryService $service) {}

    /**
     * Listar categorias.
     *
     * Retorna a lista paginada (default 15 por página). Use `per_page=0`
     * para receber todas as categorias sem paginação (ex.: selects).
     */
    public function index(ListQueryRequest $request): AnonymousResourceCollection
    {
        if ($request->wantsAllRecords()) {
            return CategoryResource::collection(
                $this->service->listAll($request->searchTerm())
            );
        }

        $paginator = $this->service
            ->paginate($request->searchTerm(), $request->perPage())
            ->appends($request->query());

        return CategoryResource::collection($paginator);
    }

    /**
     * Cadastrar categoria.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->service->create($request->validated());

        return CategoryResource::make($category)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Obter categoria por ID.
     */
    public function show(int $id): CategoryResource
    {
        return CategoryResource::make($this->service->find($id));
    }

    /**
     * Atualizar categoria.
     */
    public function update(UpdateCategoryRequest $request, int $id): CategoryResource
    {
        $category = $this->service->update($id, $request->validated());

        return CategoryResource::make($category);
    }

    /**
     * Excluir categoria.
     *
     * Retorna 409 quando há produtos vinculados à categoria.
     */
    public function destroy(int $id): Response
    {
        $this->service->delete($id);

        return response()->noContent();
    }
}
