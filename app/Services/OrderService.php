<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\OrderStatusEnum;
use App\ProductStatusEnum;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderService
{
    public function __construct(
        private readonly OrderConfirmationEmailService $orderConfirmationEmailService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        if ($request->routeIs('api.customer.orders.index')) {
            $validated = $request->validate([
                'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            ]);

            $orders = $this->customerFromRequest($request)
                ->orders()
                ->with('items')
                ->latest('created_at')
                ->orderByDesc('id')
                ->paginate((int) ($validated['per_page'] ?? 15))
                ->appends($validated);

            return response()->json($orders);
        }

        $orders = Order::query()
            ->with(['customer', 'items'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): JsonResponse|View
    {
        if ($request->routeIs('api.customer.orders.show')) {
            $order = $this->customerFromRequest($request)
                ->orders()
                ->with('items')
                ->whereKey($order->getKey())
                ->firstOrFail();

            return response()->json($order);
        }

        $order->load(['customer', 'items']);

        return view('orders.show', compact('order'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:product_id,quantity'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $customer = $this->customerFromRequest($request);

        $order = DB::transaction(function () use ($customer, $validated): Order {
            $requestedItems = collect($validated['items']);
            $productIds = $requestedItems->pluck('product_id')->map(
                static fn (int|string $productId): int => (int) $productId,
            );
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->where('status', ProductStatusEnum::AVAILABLE->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $requestedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'All selected products must be available.',
                ]);
            }

            $totalCents = 0;
            $orderItems = [];

            foreach ($requestedItems as $requestedItem) {
                $product = $products->get((int) $requestedItem['product_id']);
                $quantity = (int) $requestedItem['quantity'];
                $unitPriceCents = (int) round((float) $product->price * 100);

                $totalCents += $unitPriceCents * $quantity;
                $orderItems[] = [
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'unit_price' => sprintf(
                        '%d.%02d',
                        intdiv($unitPriceCents, 100),
                        $unitPriceCents % 100,
                    ),
                    'quantity' => $quantity,
                ];
            }

            $order = $customer->orders()->create([
                'status' => OrderStatusEnum::Pending,
                'total_amount' => sprintf(
                    '%d.%02d',
                    intdiv($totalCents, 100),
                    $totalCents % 100,
                ),
            ]);

            $order->items()->createMany($orderItems);

            return $order->load('items');
        });

        return response()->json($order, 201);
    }

    public function cancel(Request $request, Order $order): Response
    {
        DB::transaction(function () use ($request, $order): void {
            $ownedOrder = $this->customerFromRequest($request)
                ->orders()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($ownedOrder->status !== OrderStatusEnum::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending orders can be cancelled.',
                ]);
            }

            $ownedOrder->update(['status' => OrderStatusEnum::Cancelled]);
        });

        return response()->noContent();
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $confirmedOrder = DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatusEnum::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending orders can be confirmed.',
                ]);
            }

            $lockedOrder->update(['status' => OrderStatusEnum::Confirmed]);

            return $lockedOrder;
        });

        $admin = $request->user('web');

        if (! $admin instanceof User) {
            throw new AuthenticationException;
        }

        $emailQueued = $this->orderConfirmationEmailService->queueForAdmin($confirmedOrder, $admin);

        return back()->with(
            $emailQueued ? 'status' : 'warning',
            $emailQueued
                ? 'Order confirmed and admin email notification queued.'
                : 'Order confirmed, but the admin email could not be queued. Check the application logs.',
        );
    }

    private function customerFromRequest(Request $request): Customer
    {
        $customer = $request->user('customer');

        if (! $customer instanceof Customer) {
            throw new AuthenticationException;
        }

        return $customer;
    }
}
