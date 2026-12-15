@extends('layouts.admin')

@section('title', 'Hero collections')

@section('content')
@php
    $nextOrder = ((int) $collections->max('sort_order')) + 1;
@endphp
<div class="p-4 sm:p-6">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Homepage hero collections</h1>
        <p class="text-sm text-gray-500 mt-1">Each collection swirls its own items for the time you set, then the next one that is on plays. With none turned on, the homepage card stays as it is.</p>
    </div>

    <x-alert />

    <form method="POST" action="{{ route('admin.hero-collection.store') }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 mb-6">
        @csrf
        <h2 class="text-base font-semibold text-gray-900">New collection</h2>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                <input type="text" name="title" value="{{ old('title') }}" maxlength="80" placeholder="This week's picks" class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Play order</label>
                <input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $nextOrder) }}" class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
        </div>
        <p class="mt-4 text-sm font-medium text-gray-700">Show for</p>
        <div class="mt-1 grid grid-cols-3 gap-3 max-w-md">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Hours</label>
                <input type="number" name="duration_hours" min="0" max="23" value="{{ old('duration_hours', 0) }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Minutes</label>
                <input type="number" name="duration_minutes" min="0" max="59" value="{{ old('duration_minutes', 0) }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Seconds</label>
                <input type="number" name="duration_seconds" min="0" max="59" value="{{ old('duration_seconds', 30) }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
        </div>
        @error('duration_seconds')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <p class="mt-4 text-sm font-medium text-gray-700 mb-2">Background</p>
        <div class="flex flex-wrap gap-4 text-sm text-gray-700 mb-3">
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="theme" @checked(old('background_mode', 'theme') === 'theme')> Built-in</label>
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="color" @checked(old('background_mode') === 'color')> Color</label>
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="image" @checked(old('background_mode') === 'image')> Image</label>
        </div>
        @include('admin.hero-collection._themes', ['selected' => old('theme', 'emerald')])
        <div class="mt-3 flex flex-wrap items-center gap-4">
            <label class="text-sm text-gray-700">
                Color
                <input type="color" name="background_color" value="{{ old('background_color', '#10b981') }}" class="ml-2 h-10 w-14 rounded-lg border border-gray-200 bg-white p-1 align-middle">
            </label>
            <label class="text-sm text-gray-700">
                Image
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="ml-2 text-sm">
            </label>
        </div>
        @error('image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('background_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-emerald-600" @checked(old('is_active', '1') === '1' || old('is_active') === true)>
            Play this collection on the homepage
        </label>
        <button type="submit" class="mt-4 px-5 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">Create collection</button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100">
        <div class="px-4 sm:px-6 py-4 border-b border-gray-100">
            <h2 class="text-base font-semibold text-gray-900">Your collections</h2>
        </div>
        @if($collections->isEmpty())
            <p class="p-6 text-sm text-gray-500">No collections yet. The homepage card stays as it is.</p>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach($collections as $collection)
                    <li class="flex flex-wrap items-center gap-3 px-4 sm:px-6 py-3">
                        @php
                            $swatch = '';
                            if ($collection->background_mode === 'color' && $collection->background_color) {
                                $swatch = 'background: '.$collection->background_color;
                            } elseif ($collection->background_mode === 'image' && $collection->imageUrl()) {
                                $swatch = "background-image:url('".$collection->imageUrl()."');background-size:cover";
                            }
                        @endphp
                        <span class="hero-look hero-look-{{ $collection->theme }} w-14 h-10 rounded-lg shrink-0 border border-gray-200" @if($swatch !== '') style="{{ $swatch }}" @endif></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ $collection->displayTitle() }}</p>
                            <p class="text-xs text-gray-500">{{ $collection->durationLabel() }} · {{ $collection->rows_count }} {{ $collection->rows_count === 1 ? 'item' : 'items' }} · {{ $collection->is_active ? 'On' : 'Off' }}</p>
                        </div>
                        <a href="{{ route('admin.hero-collection.edit', $collection) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700">Edit</a>
                        <form method="POST" action="{{ route('admin.hero-collection.destroy', $collection) }}" onsubmit="return confirm('Delete this collection?')">
                            @csrf
                            @method('DELETE')
                            <button class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 text-red-600">Delete</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
