<?php echo $__env->make('home.hero-themes', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div x-data="heroSwirl(<?php echo e(\Illuminate\Support\Js::from($heroCollections)); ?>)" x-init="start()" @mouseenter="paused = true" @mouseleave="paused = false; spin()" class="max-w-3xl mx-auto">
    <div class="hero-look rounded-3xl px-4 py-3 sm:px-6" :class="lookClass()" :style="lookStyle()">
        <div class="hero-stars" x-show="showStars()" x-cloak></div>
        <div class="relative text-center mb-1" style="z-index:5;">
            <p class="inline-flex items-center px-3 py-1 rounded-full text-xs sm:text-sm font-semibold uppercase tracking-widest"
               :class="current.look && current.look.ink === 'light' ? 'bg-white/90 text-gray-900' : 'bg-emerald-100 text-emerald-800'"
               x-text="current.title"></p>
            <a :href="current.url" class="mt-1 flex items-center justify-center gap-1 text-sm font-semibold"
               :class="current.look && current.look.ink === 'light' ? 'text-white' : 'text-gray-900'">
                Open collection
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>

        <div class="relative h-52" style="overflow:hidden;z-index:2;" x-ref="stage"
             @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)"
             @mousedown="touchStart($event)" @mouseup="touchEnd($event)">
            <template x-for="(item, index) in current.items" :key="item.id">
                <a :href="item.url"
                   :style="pose(index, current.items.length, angle)"
                   class="absolute left-1/2 top-1/2 block w-28 sm:w-32 no-underline">
                    <span class="block bg-white rounded-xl shadow-lg border border-white overflow-hidden">
                        <span class="block h-20 sm:h-24 bg-emerald-50">
                            <img x-show="item.image" :src="item.image" alt="" width="128" height="96" decoding="async" class="w-full h-full object-cover">
                        </span>
                        <span class="block px-2 py-1.5">
                            <span class="block text-[11px] sm:text-xs font-semibold text-gray-900 leading-tight" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;" x-text="item.name"></span>
                            <span class="block text-xs font-bold text-emerald-600 mt-0.5" x-text="item.price"></span>
                        </span>
                    </span>
                </a>
            </template>
        </div>

        <div class="relative flex items-center justify-center gap-3" style="z-index:5;" x-show="current.items.length > 1">
            <button type="button" @click="nudge(-1)" class="w-9 h-9 rounded-full bg-white text-gray-700 shadow border border-gray-200" aria-label="Previous item">
                <svg class="w-4 h-4 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <button type="button" @click="nudge(1)" class="w-9 h-9 rounded-full bg-white text-gray-700 shadow border border-gray-200" aria-label="Next item">
                <svg class="w-4 h-4 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
        <div class="relative mt-3 flex items-center justify-center gap-2" style="z-index:5;" x-show="deck.length > 1">
            <template x-for="(entry, dot) in deck" :key="entry.id">
                <button type="button" @click="go(dot)" class="h-2 rounded-full" :class="dot === active ? 'w-8 ' + (current.look && current.look.ink === 'light' ? 'bg-white' : 'bg-gray-900') : 'w-2 ' + (current.look && current.look.ink === 'light' ? 'bg-white/50' : 'bg-gray-900/30')" :aria-label="'Play collection ' + entry.title"></button>
            </template>
        </div>
    </div>
</div>
<?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/home/hero-collection.blade.php ENDPATH**/ ?>