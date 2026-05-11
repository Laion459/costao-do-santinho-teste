<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListQueryRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group(name: 'Produtos', description: 'CRUD de produtos.')]
class ProductController extends Controller
{
    public function __construct(private ProductService $service) {}

    /**
     * Listar produtos.
     *
     * Retorna a lista paginada (default 15 por página). Use `per_page=0`
     * para receber todos os produtos sem paginação. O filtro `search`
     * casa contra nome do produto ou da categoria.
     */
    public function index(ListQueryRequest $request): AnonymousResourceCollection
    {
        if ($request->wantsAllRecords()) {
            return ProductResource::collection(
                $this->service->listAll($request->searchTerm())
            );
        }

        $paginator = $this->service
            ->paginate($request->searchTerm(), $request->perPage())
            ->appends($request->query());

        return ProductResource::collection($paginator);
    }

    /**
     * Cadastrar produto.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->service->create($request->validated());

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Obter produto por ID (com categoria).
     */
    public function show(int $id): ProductResource
    {
        return ProductResource::make($this->service->find($id));
    }

    /**
     * Atualizar produto.
     */
    public function update(UpdateProductRequest $request, int $id): ProductResource
    {
        $product = $this->service->update($id, $request->validated());

        return ProductResource::make($product);
    }

    /**
     * Excluir produto.
     */
    public function destroy(int $id): Response
    {
        $this->service->delete($id);

        return response()->noContent();
    }
}
