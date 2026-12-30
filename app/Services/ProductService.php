<?php

namespace App\Services;

use App\Jobs\SendProductCreatedNotification;
use App\Models\Product;
use App\ProductStatusEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductService
{
    public function index(Request $request): JsonResponse|View
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'numeric', 'min:0', 'gte:min_price'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $isApiRequest = $request->routeIs('api.products.index') || $request->expectsJson();

        if ($isApiRequest) {
            return response()->json($this->products($filters));
        }

        $canManageProducts = $request->user('web')?->hasRole('SuperAdmin') ?? false;

        return view('products.index', [
            'products' => $this->products($filters, ! $canManageProducts),
            'canManageProducts' => $canManageProducts,
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($this->findAvailableProductOrFail($product));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::enum(ProductStatusEnum::class)],
        ]);

        $product = $this->createProduct($attributes);
        SendProductCreatedNotification::dispatch($product->id, $product->name)->afterCommit();

        if ($request->expectsJson()) {
            return response()->json($product, 201);
        }

        return redirect()
            ->route('products.index')
            ->with('status', 'Product created successfully.');
    }

    public function destroy(Request $request, Product $product): Response|RedirectResponse
    {
        $this->deleteProduct($product);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()
            ->route('products.index')
            ->with('status', 'Product deleted successfully.');
    }

    /**
     * @param  array{search?: string, min_price?: int|float|string, max_price?: int|float|string, per_page?: int|string}  $filters
     */
    private function products(array $filters, bool $availableOnly = true): LengthAwarePaginator
    {
        $query = Product::query();

        if ($availableOnly) {
            $query->where('status', ProductStatusEnum::AVAILABLE->value);
        }

        if (isset($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        return $query
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->appends($filters);
    }

    private function findAvailableProductOrFail(Product $product): Product
    {
        return Product::query()
            ->whereKey($product->getKey())
            ->where('status', ProductStatusEnum::AVAILABLE->value)
            ->firstOrFail();
    }

    /**
     * @param  array{name: string, price: int|float|string, status?: ProductStatusEnum|string}  $attributes
     */
    private function createProduct(array $attributes): Product
    {
        return Product::create($attributes);
    }

    private function deleteProduct(Product $product): void
    {
        $product->delete();
    }
}
