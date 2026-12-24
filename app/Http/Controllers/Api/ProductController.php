<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    // GET /api/products : liste paginée, filtres et tri sécurisé.
    public function index(Request $request): JsonResponse
    {
        $rules = [
            'name' => 'sometimes|string|max:255',
            'price_min' => 'sometimes|numeric|min:0',
            'price_max' => ['sometimes', 'numeric', 'min:0'],
            'sort' => 'sometimes|string|max:255',
            'direction' => 'sometimes|in:asc,desc',
            'page' => 'sometimes|integer|min:1|max:2147483647',
        ];

        // Le prix maximal peut être fourni sans prix minimal.
        if ($request->filled('price_min')) {
            $rules['price_max'][] = 'gte:price_min';
        }

        $validated = $request->validate($rules);
        $query = Product::query()->with('category');

        if (isset($validated['name'])) {
            $query->where('name', 'like', '%'.$validated['name'].'%');
        }

        if (isset($validated['price_min'])) {
            $query->where('price', '>=', $validated['price_min']);
        }

        if (isset($validated['price_max'])) {
            $query->where('price', '<=', $validated['price_max']);
        }

        // Seules les colonnes de la liste blanche sont acceptées.
        $allowedSorts = ['id', 'name', 'price', 'quantity', 'created_at'];
        $sort = $validated['sort'] ?? 'id';
        $direction = $validated['direction'] ?? 'asc';
        $sortFields = array_map('trim', explode(',', $sort));
        $appliedSorts = [];

        foreach ($sortFields as $field) {
            if (in_array($field, $allowedSorts, true)
                && !in_array($field, $appliedSorts, true)) {
                $query->orderBy($field, $direction);
                $appliedSorts[] = $field;
            }
        }

        // Tri stable pour la pagination ; repli sur id si tout est invalide.
        if (!in_array('id', $appliedSorts, true)) {
            $query->orderBy('id', 'asc');
        }

        $products = $query->paginate(10)->withQueryString();

        return ProductResource::collection($products)->response();
    }

    // POST /api/products : création.
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());
        $product->refresh()->load('category');

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/products/{product} : détail via Route Model Binding.
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product->load('category')))->response();
    }

    // PUT/PATCH /api/products/{product} : modification.
    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());
        $product->refresh()->load('category');

        return (new ProductResource($product))->response();
    }

    // DELETE /api/products/{product} : suppression.
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }
}
