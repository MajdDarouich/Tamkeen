<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function index(Request $request): JsonResponse|View
    {
        return $this->productService->index($request);
    }

    public function show(Product $product): JsonResponse
    {
        return $this->productService->show($product);
    }

    public function create(): View
    {
        return $this->productService->create();
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        return $this->productService->store($request);
    }

    public function destroy(Request $request, Product $product): Response|RedirectResponse
    {
        return $this->productService->destroy($request, $product);
    }
}
