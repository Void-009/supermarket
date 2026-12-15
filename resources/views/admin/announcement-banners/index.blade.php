@extends('layouts.admin')

@section('title', 'Advert banner')

@section('content')
@php
    $text = old('text', $editing->text ?? '');
    $bg = old('background_color', $editing->background_color ?? '#10b981');
    $fg = old('text_color', $editing->text_color ?? '#ffffff');
    $storedDuration = (int) ($editing->duration_seconds ?? 8);
    $hours = old('duration_hours', intdiv($storedDuration, 3600));
    $minutes = old('duration_minutes', intdiv($storedDuration % 3600, 60));
    $seconds = old('duration_seconds', $storedDuration % 60);
    $playOrder = old('sort_order', $editing->sort_order ?? (((int) $banners->max('sort_order')) + 1));
    $link = old('link_url', $editing->link_url ?? '');
    $isOn = (string) old('is_active', $editing ? ($editing->is_active ? '1' : '0') : '1') === '1';
    $crawlSpeed = old('crawl_speed', $editing->crawl_speed ?? $defaultCrawlSpeed);
@endphp
<div class="p-4 sm:p-6">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Advert banner</h1>
        <p class="text-sm text-gray-500 mt-1">The green bar at the top of the shop. With nothing turned on, it keeps the usual message and scrolls it from left to right. Turn ads on and they take turns for the time you set.</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 mb-6">
        <h2 class="text-base font-semibold text-gray-900 mb-1">Usual message speed</h2>
        <p class="text-sm text-gray-500 mb-4">How fast the words crawl when no advert is turned on.</p>
        <form method="POST" action="{{ route('admin.announcement-banners.speed') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="default-crawl-speed" class="block text-sm font-medium text-gray-700 mb-1">Crawl speed</label>
                <select id="default-crawl-speed" name="crawl_speed" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    @foreach(\App\Models\AnnouncementBanner::CRAWL_SPEEDS as $key => $speed)
                        <option value="{{ $key }}" @selected($defaultCrawlSpeed === $key)>{{ $speed['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">Save speed</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 mb-6">
        <h2 class="text-base font-semibold text-gray-900 mb-4">{{ $editing ? 'Edit advert' : 'New advert' }}</h2>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.announcement-banners.update', $editing) : route('admin.announcement-banners.store') }}" class="space-y-4">
            @csrf
            @if($editing)
                @method('PUT')
            @endif

            <div>
                <label for="banner-text" class="block text-sm font-medium text-gray-700 mb-1">Advert text</label>
                <input id="banner-text" name="text" type="text" maxlength="180" value="{{ $text }}" placeholder="Shop quality products at unbeatable prices!" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                @error('text')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="banner-bg" class="block text-sm font-medium text-gray-700 mb-1">Background</label>
                    <div class="flex items-center gap-3">
                        <input id="banner-bg" name="background_color" type="color" value="{{ $bg }}" class="h-10 w-14 rounded-lg border border-gray-200 bg-white p-1">
                        <span class="text-xs text-gray-500">Shown behind the words. An image covers this.</span>
                    </div>
                    @error('background_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="banner-fg" class="block text-sm font-medium text-gray-700 mb-1">Text color</label>
                    <input id="banner-fg" name="text_color" type="color" value="{{ $fg }}" class="h-10 w-14 rounded-lg border border-gray-200 bg-white p-1">
                    @error('text_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="banner-image" class="block text-sm font-medium text-gray-700 mb-1">Background image</label>
                @if($editing && $editing->image_path)
                    <img src="{{ $editing->imageUrl() }}" alt="" class="mb-2 h-12 w-full object-cover rounded-lg border border-gray-200">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-600 mb-2">
                        <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300 text-emerald-600">
                        Remove the current image
                    </label>
                @endif
                <input id="banner-image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                <p class="text-xs text-gray-400 mt-1">Optional. A wide strip works best. JPEG, PNG, WebP, or GIF. Max 4MB.</p>
                @error('image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <p class="block text-sm font-medium text-gray-700 mb-1">Show for</p>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="banner-hours" class="block text-xs text-gray-500 mb-1">Hours</label>
                        <input id="banner-hours" name="duration_hours" type="number" min="0" max="23" value="{{ $hours }}" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="banner-minutes" class="block text-xs text-gray-500 mb-1">Minutes</label>
                        <input id="banner-minutes" name="duration_minutes" type="number" min="0" max="59" value="{{ $minutes }}" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="banner-seconds" class="block text-xs text-gray-500 mb-1">Seconds</label>
                        <input id="banner-seconds" name="duration_seconds" type="number" min="0" max="59" value="{{ $seconds }}" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    </div>
                </div>
                <p class="text-xs text-gray-400 mt-1">How long this ad plays before the next one that is on.</p>
                @error('duration_hours')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('duration_minutes')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('duration_seconds')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="banner-crawl" class="block text-sm font-medium text-gray-700 mb-1">Crawl speed</label>
                <select id="banner-crawl" name="crawl_speed" class="w-full sm:w-56 rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    @foreach(\App\Models\AnnouncementBanner::CRAWL_SPEEDS as $key => $speed)
                        <option value="{{ $key }}" @selected($crawlSpeed === $key)>{{ $speed['label'] }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1">How fast this advert’s words move. It can differ from the usual message.</p>
                @error('crawl_speed')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="banner-order" class="block text-sm font-medium text-gray-700 mb-1">Play order</label>
                    <input id="banner-order" name="sort_order" type="number" min="0" max="999" value="{{ $playOrder }}" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    <p class="text-xs text-gray-400 mt-1">Lower numbers play first.</p>
                </div>
                <div>
                    <label for="banner-link" class="block text-sm font-medium text-gray-700 mb-1">Link (optional)</label>
                    <input id="banner-link" name="link_url" type="url" value="{{ $link }}" placeholder="https://" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm">
                    @error('link_url')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-emerald-600" @checked($isOn)>
                Play this advert
            </label>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">{{ $editing ? 'Save changes' : 'Save advert' }}</button>
                @if($editing)
                    <a href="{{ route('admin.announcement-banners.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Cancel</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Saved adverts</h2>
        @if($banners->isEmpty())
            <p class="text-sm text-gray-500 py-8 text-center">No adverts yet. The shop is showing the usual scrolling message.</p>
        @else
            <div class="space-y-3">
                @foreach($banners as $banner)
                    <div class="rounded-xl border border-gray-200 overflow-hidden">
                        <div class="px-4 py-2 text-sm font-medium truncate" style="background: {{ $banner->background_color }}; color: {{ $banner->text_color }}; {{ $banner->image_path ? 'background-image:url('.$banner->imageUrl().');background-size:cover;background-position:center;' : '' }}">
                            {{ $banner->text ?: 'Image advert' }}
                        </div>
                        <div class="px-4 py-3 flex flex-wrap items-center gap-2 text-sm">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $banner->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $banner->is_active ? 'On' : 'Off' }}
                            </span>
                            <span class="text-gray-500">{{ $banner->durationLabel() }}</span>
                            <span class="text-gray-500">{{ $banner->speedLabel($banner->crawl_speed) }}</span>
                            <span class="text-gray-400">Order {{ $banner->sort_order }}</span>
                            <div class="ml-auto flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.announcement-banners.toggle', $banner) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg {{ $banner->is_active ? 'bg-gray-100 text-gray-700 hover:bg-gray-200' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">
                                        {{ $banner->is_active ? 'Turn off' : 'Turn on' }}
                                    </button>
                                </form>
                                <a href="{{ route('admin.announcement-banners.index', ['edit' => $banner->id]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-50">Edit</a>
                                <form method="POST" action="{{ route('admin.announcement-banners.destroy', $banner) }}" onsubmit="return confirm('Delete this advert?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 text-red-600 hover:bg-red-100">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
