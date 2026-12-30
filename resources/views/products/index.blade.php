@extends('layouts.store')

@section('title', 'Products')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="flex flex-col gap-2">
                <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">
                    {{ $canManageProducts ? 'Manage products' : 'Available products' }}
                </h1>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ $canManageProducts ? 'Manage all products. Customers only see products that are available.' : 'Browse products currently available to order.' }}
                </p>
            </div>

            @if ($canManageProducts)
                <a href="{{ route('products.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                    Add product
                </a>
            @endif
        </section>

        @if (session('status'))
            <div role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800 sm:grid-cols-2 lg:grid-cols-5">
            <div class="flex flex-col gap-1 lg:col-span-2">
                <label for="search" class="text-sm font-medium text-gray-700 dark:text-gray-200">Search by name</label>
                <input id="search" name="search" type="search" value="{{ request('search') }}" maxlength="255" class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100" placeholder="Product name">
            </div>

            <div class="flex flex-col gap-1">
                <label for="min_price" class="text-sm font-medium text-gray-700 dark:text-gray-200">Minimum price</label>
                <input id="min_price" name="min_price" type="number" min="0" step="0.01" value="{{ request('min_price') }}" class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            </div>

            <div class="flex flex-col gap-1">
                <label for="max_price" class="text-sm font-medium text-gray-700 dark:text-gray-200">Maximum price</label>
                <input id="max_price" name="max_price" type="number" min="0" step="0.01" value="{{ request('max_price') }}" class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            </div>

            <div class="flex flex-col gap-1">
                <label for="per_page" class="text-sm font-medium text-gray-700 dark:text-gray-200">Products per page</label>
                <select id="per_page" name="per_page" class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                    @foreach ([9, 15, 30, 60] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request('per_page', 15) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-5">
                <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:bg-gray-100 dark:text-gray-900 dark:hover:bg-white">
                    Apply filters
                </button>
                <a href="{{ route('products.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                    Clear filters
                </a>
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
                <p class="text-gray-700 dark:text-gray-200">No available products match your search.</p>
            </div>
        @else
            <section aria-label="Available products" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <article class="flex flex-col justify-between gap-5 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
                        <div class="flex flex-col gap-3">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $product->name }}</h2>
                                <span @class([
                                    'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200' => $product->status->value === 'available',
                                    'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => $product->status->value !== 'available',
                                ])>
                                    {{ str($product->status->value)->replace('_', ' ')->title() }}
                                </span>
                            </div>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ number_format((float) $product->price, 2) }}</p>
                        </div>

                        @if ($canManageProducts)
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product? It will be removed from the available products list.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md border border-red-300 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 dark:border-red-700 dark:text-red-300 dark:hover:bg-red-900/20">
                                    Delete product
                                </button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </section>

            <div>
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
