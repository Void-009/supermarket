@extends('layouts.main')

@section('title', $title)

@section('content')
<section class="bg-gradient-to-br from-emerald-50 via-emerald-50 to-emerald-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Home
        </a>
        <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold text-gray-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-gray-600">{{ $items->count() }} {{ $items->count() === 1 ? 'item' : 'items' }} in this collection.</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if($items->isEmpty())
        <p class="text-gray-500">This collection is not on show right now.</p>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($items as $item)
                <a href="{{ route('shop.show', $item->slug) }}" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                    <span class="block h-36 bg-emerald-50">
                        @if($item->image_url)
                            <img src="{{ \App\Support\PublicImage::url($item->image_url, 320) }}" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        @endif
                    </span>
                    <span class="block p-3">
                        <span class="block text-sm font-semibold text-gray-900 leading-snug">{{ $item->display_name }}</span>
                        <span class="block mt-1 text-sm font-bold text-emerald-600">₦{{ number_format($item->effectivePrice(), 0) }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
