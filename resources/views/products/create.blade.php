@extends('layouts.store')

@section('title', 'Add product')

@section('content')
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <div class="flex flex-col gap-2">
            <h1 class="text-3xl font-semibold text-gray-900 dark:text-white">Add a product</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">Only superadmins can add products to the store.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('products.store') }}" class="flex flex-col gap-5 rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            @csrf

            <div class="flex flex-col gap-1">
                <label for="name" class="text-sm font-medium text-gray-700 dark:text-gray-200">Product name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autofocus class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                @error('name')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="price" class="text-sm font-medium text-gray-700 dark:text-gray-200">Price</label>
                <input id="price" name="price" type="number" value="{{ old('price') }}" min="0" step="0.01" required class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                @error('price')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1">
                <label for="status" class="text-sm font-medium text-gray-700 dark:text-gray-200">Availability</label>
                <select id="status" name="status" required class="rounded-md border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                    <option value="available" @selected(old('status', 'available') === 'available')>Available</option>
                    <option value="out_of_stock" @selected(old('status') === 'out_of_stock')>Out of stock</option>
                </select>
                @error('status')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                    Save product
                </button>
                <a href="{{ route('products.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
