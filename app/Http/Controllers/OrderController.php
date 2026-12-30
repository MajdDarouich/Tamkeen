<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): JsonResponse|View
    {
        return $this->orderService->index($request);
    }

    public function show(Request $request, Order $order): JsonResponse|View
    {
        return $this->orderService->show($request, $order);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->orderService->store($request);
    }

    public function cancel(Request $request, Order $order): Response
    {
        return $this->orderService->cancel($request, $order);
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        return $this->orderService->confirm($request, $order);
    }
}
