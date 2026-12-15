@include('home.hero-themes')
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    @foreach(\App\Models\HeroCollection::THEMES as $key => $label)
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" name="theme" value="{{ $key }}" @checked(old('theme', $selected ?? 'emerald') === $key)>
            <span class="min-w-0">
                <span class="hero-look hero-look-{{ $key }} block h-10 rounded-lg border border-gray-200"></span>
                <span class="mt-1 block text-xs font-medium text-gray-600">{{ $label }}</span>
            </span>
        </label>
    @endforeach
</div>
