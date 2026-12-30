@extends('layouts.store')

@section('title', 'Order #'.$order->id)

@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Order #{{ $order->id }}</h1>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Placed {{ $order->created_at->format('Y-m-d H:i') }}
                </p>
            </div>

            <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium capitalize text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                {{ str($order->status->value)->replace('_', ' ')->title() }}
            </span>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('status'))
            <div role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('warning'))
            <div role="alert" class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                {{ session('warning') }}
            </div>
        @endif

        <section class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Customer</h2>
            <div class="mt-3 flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-200">
                <p>{{ $order->customer->name }}</p>
                <p>{{ $order->customer->phone_number }}</p>
            </div>
        </section>

        <section class="flex flex-col gap-4 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Items</h2>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300">
                        <tr>
                            <th scope="col" class="py-3 pr-4 font-medium">Product</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Unit price</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Quantity</th>
                            <th scope="col" class="py-3 pl-4 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-3 pr-4 text-gray-900 dark:text-gray-100">{{ $item->product_name }}</td>
                                <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">{{ $item->quantity }}</td>
                                <td class="py-3 pl-4 text-right text-gray-700 dark:text-gray-200">{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" scope="row" class="pt-4 text-right font-semibold text-gray-900 dark:text-white">Total</th>
                            <td class="pt-4 pl-4 text-right font-semibold text-gray-900 dark:text-white">{{ number_format((float) $order->total_amount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            @if ($order->status === \App\OrderStatusEnum::Pending)
                <form method="POST" action="{{ route('orders.confirm', $order) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                        Confirm order
                    </button>
                </form>
            @endif

            <a href="{{ route('orders.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                Back to orders
            </a>
        </div>
    </div>
@endsection
