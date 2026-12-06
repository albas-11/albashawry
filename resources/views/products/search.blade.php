@extends('layouts.app')

@section('title', __('search.results'))
@section('robots', 'noindex, follow')

@section('content')
    <div class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

            {{-- Title --}}
            <div class="mb-8">
                <h1 class="text-3xl font-light tracking-tight text-gray-900">{{ __('search.results') }}</h1>

                @if ($query !== '')
                    <p class="mt-2 text-sm text-gray-500">
                        {{ __('search.results_for') }}
                        <span class="font-semibold text-gray-900">"{{ $query }}"</span>
                    </p>
                @endif
            </div>

            {{-- Refine the search --}}
            <form method="GET" action="{{ route('products.search') }}"
                class="grid grid-cols-1 md:grid-cols-12 gap-3 mb-8">
                <input type="search" name="q" value="{{ $query }}" autocomplete="off"
                    placeholder="{{ __('search.placeholder') }}"
                    class="md:col-span-4 bg-gray-50 border-0 rounded-full py-3 px-5 text-sm focus:ring-2 focus:ring-gray-200">

                <select name="category"
                    class="md:col-span-3 bg-gray-50 border-0 rounded-full py-3 px-5 text-sm focus:ring-2 focus:ring-gray-200">
                    <option value="">{{ __('search.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) $categoryId === (int) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <select name="brand"
                    class="md:col-span-3 bg-gray-50 border-0 rounded-full py-3 px-5 text-sm focus:ring-2 focus:ring-gray-200">
                    <option value="">{{ __('search.all_brands') }}</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((int) $brandId === (int) $brand->id)>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                    class="md:col-span-2 py-3 rounded-full bg-[#2E3192] text-white text-sm font-semibold transition hover:opacity-90">
                    {{ __('search.submit') }}
                </button>
            </form>

            {{-- Count --}}
            <div class="mb-6 border-b border-gray-100 pb-4 flex items-center justify-between">
                <p class="text-[10px] text-gray-400 uppercase font-bold tracking-[0.2em]">
                    {{ $products->total() }} @lang('message.products')
                </p>

                @if ($query !== '' || $categoryId || $brandId)
                    <a href="{{ route('products.search') }}"
                        class="text-[10px] font-bold text-gray-400 uppercase underline hover:text-black">
                        @lang('message.Reset All')
                    </a>
                @endif
            </div>

            {{-- Products --}}
            @if ($products->count())
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-y-12 gap-x-6">
                    @foreach ($products as $product)
                        @include('components.product-card-enhanced', ['product' => $product])
                    @endforeach
                </div>

                <div class="mt-16">
                    {{ $products->links() }}
                </div>
            @else
                <div class="text-center py-32 bg-gray-50 rounded-3xl border border-dashed border-gray-200">
                    <p class="text-gray-400 text-sm uppercase tracking-widest font-medium">
                        @lang('message.No products found').
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection