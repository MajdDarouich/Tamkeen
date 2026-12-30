@extends('layouts.store')

@section('title', 'Orders')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-2">
            <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Customer orders</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">Review orders and confirm those that are pending.</p>
        </section>

        @if (session('status'))
            <div role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($orders->isEmpty())
            <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
                <p class="text-gray-700 dark:text-gray-200">There are no orders yet.</p>
            </div>
        @else
            <section aria-label="Orders" class="flex flex-col gap-4">
                @foreach ($orders as $order)
                    <article class="flex flex-col justify-between gap-5 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800 md:flex-row md:items-center">
                        <div class="flex flex-col gap-2">
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Order #{{ $order->id }} · {{ $order->customer->name }}
                            </h2>
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $order->customer->phone_number }} · {{ $order->created_at->format('Y-m-d H:i') }}
                            </p>
                            <p class="text-sm text-gray-700 dark:text-gray-200">
                                {{ $order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $order->items->count()) }}
                                · Total {{ number_format((float) $order->total_amount, 2) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium capitalize text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                {{ str($order->status->value)->replace('_', ' ')->title() }}
                            </span>
                            <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                                View order
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>

            {{ $orders->links() }}
        @endif
    </div>
@endsection
