<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="M-DELIGHT SINGER STORES — Your trusted Nigerian supermarket for fresh groceries, household essentials, and more.">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="M-DELIGHT">
    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">

    <title><?php if (! empty(trim($__env->yieldContent('title')))): ?> <?php echo $__env->yieldContent('title'); ?> | <?php endif; ?> M-DELIGHT SINGER STORES</title>

    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo e(asset('favicon-32x32.png')); ?>?v=<?php echo e(md5_file(public_path('favicon-32x32.png'))); ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo e(asset('favicon-16x16.png')); ?>?v=<?php echo e(md5_file(public_path('favicon-16x16.png'))); ?>">
    <link rel="icon" type="image/x-icon" href="<?php echo e(asset('favicon.ico')); ?>?v=<?php echo e(md5_file(public_path('favicon.ico'))); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo e(asset('apple-touch-icon.png')); ?>?v=<?php echo e(md5_file(public_path('apple-touch-icon.png'))); ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo e(asset('android-chrome-192x192.png')); ?>?v=<?php echo e(md5_file(public_path('android-chrome-192x192.png'))); ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?php echo e(asset('android-chrome-512x512.png')); ?>?v=<?php echo e(md5_file(public_path('android-chrome-512x512.png'))); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js', 'resources/js/pwa.js', 'resources/js/price-checker.js']); ?>

    <script defer src="<?php echo e(asset('js/collapse.min.js')); ?>"></script>
    <script defer src="<?php echo e(asset('js/alpine.min.js')); ?>"></script>
    <script defer src="<?php echo e(asset('js/lucide.min.js')); ?>"></script>

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', sans-serif; overflow-x: hidden; }
        html { overflow-x: hidden; }
        h1, h2, h3, h4, h5, h6 { font-family: 'Poppins', sans-serif; }

        .category-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        @media print {
            .no-print { display: none !important; }
            .no-print * { display: none !important; }
        }

        .advert-marquee {
            display: flex;
            width: max-content;
            animation: advert-ltr 80s linear infinite;
        }
        .advert-copy {
            padding-right: 3rem;
            white-space: nowrap;
        }
        @keyframes advert-ltr {
            from { transform: translateX(-50%); }
            to { transform: translateX(0); }
        }
        @media (prefers-reduced-motion: reduce) {
            .advert-marquee { animation: none; }
        }

        /* Checkout on a phone is one screen: hide the store chrome so the form can use the height. */
        @media (max-width: 1023px) {
            body.checkout-fit {
                height: 100dvh;
                overflow: hidden;
            }
            body.checkout-fit .checkout-hide-phone {
                display: none !important;
            }
            body.checkout-fit main {
                flex: 1 1 auto;
                min-height: 0;
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }
            body.checkout-fit .checkout-fit-root,
            body.checkout-fit .checkout-form {
                flex: 1 1 auto;
                min-height: 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            body.checkout-fit .checkout-fields {
                flex: 1 1 auto;
                min-height: 0;
                overflow-x: hidden;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            body.checkout-fit .checkout-fields .bg-white {
                padding: 0.5rem;
            }
        }
        html.native-app body { padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom); }
        html.native-app .native-hide,
        html.native-app .pwa-install-chip { display: none !important; }
        .checkout-span { grid-column: 1 / -1; }
        @media (max-width: 1023px) {
            .phone-drawer { width: 4.25rem !important; overflow: visible; }
            .phone-drawer .drawer-scroll { flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden; }
            .phone-drawer .drawer-item { justify-content: center; gap: 0; padding-left: 0.35rem; padding-right: 0.35rem; }
            .phone-drawer .drawer-label,
            .phone-drawer .drawer-hide {
                position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
                overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
            }
            .drawer-tip {
                position: fixed; z-index: 1000; transform: translateY(-50%);
                padding: 0.35rem 0.7rem; border-radius: 0.65rem;
                background: #0f172a; color: #fff; font-size: 0.8125rem; font-weight: 600;
                line-height: 1.2; white-space: nowrap; pointer-events: none;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.35); border: 1px solid rgba(255,255,255,0.1);
            }
            .drawer-tip[hidden] { display: none !important; }
            .drawer-flyout {
                position: fixed; left: 4.75rem; z-index: 1000;
                width: min(13.5rem, calc(100vw - 5.5rem)); max-height: 46vh; overflow-y: auto;
                background: #0f172a; color: #e2e8f0; border-radius: 0.85rem; padding: 0.35rem;
                box-shadow: 0 12px 32px rgba(0,0,0,.35); border: 1px solid rgba(255,255,255,0.08);
            }
        }
        @media (min-width: 1024px) {
            .checkout-stack { grid-template-columns: minmax(0, 1fr); }
            .checkout-contact-toggle { display: none !important; }
            .checkout-contact-body { display: block !important; }
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 antialiased min-h-screen flex flex-col overflow-x-hidden<?php echo e(request()->routeIs('checkout.index') ? ' checkout-fit' : ''); ?>">
    <div id="local-cart-note" hidden class="bg-amber-50 border-b border-amber-200 text-amber-900 text-xs sm:text-sm text-center px-3 py-2"></div>

    <script>
        window.__isLoggedIn = <?php echo e(Auth::check() ? 'true' : 'false'); ?>;
        window.__APP_URL = '<?php echo e(url('/')); ?>';
        window.VAPID_PUBLIC_KEY = '<?php echo e(config('services.vapid.public_key')); ?>';
        if (window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()) {
            document.documentElement.classList.add('native-app');
        }
    </script>

    
    <?php
        $advertCrawl = \App\Models\AnnouncementBanner::normalizeSpeed(\App\Models\Setting::get('announcement_crawl_speed', 'medium'));
        $advertFallback = [
            'text' => __('messages.free_delivery').'  |  '.__('messages.open_hours'),
            'background_color' => '#10b981',
            'text_color' => '#ffffff',
            'image_url' => null,
            'link_url' => null,
            'duration_seconds' => 8,
            'crawl_speed' => $advertCrawl,
            'crawl_pixels' => \App\Models\AnnouncementBanner::pixels($advertCrawl),
        ];
        $advertInitial = collect($announcementBanners ?? [])->first() ?: $advertFallback;
        $advertPiece = trim((string) ($advertInitial['text'] ?? ''));
        $advertLine = $advertPiece === '' ? '' : implode('    ·    ', array_fill(0, 6, $advertPiece));
        $advertStyle = 'color:'.($advertInitial['text_color'] ?? '#ffffff').';background-color:'.($advertInitial['background_color'] ?? '#10b981').';';
        if (! empty($advertInitial['image_url'])) {
            $advertStyle .= 'background-image:url('.json_encode($advertInitial['image_url']).');background-size:cover;background-position:center;';
        }
    ?>
    <div class="checkout-hide-phone relative overflow-hidden"
        x-data="advertBanner(<?php echo e(\Illuminate\Support\Js::from($announcementBanners ?? [])); ?>, <?php echo e(\Illuminate\Support\Js::from($advertFallback)); ?>)"
        x-init="init()"
        style="<?php echo e($advertStyle); ?>"
        :style="barStyle"
        role="region"
        aria-label="Advert">
        <a x-show="current.link_url" x-cloak :href="current.link_url" class="absolute inset-0 z-10" aria-label="Open advert"></a>
        <div x-show="line" class="advert-marquee py-2 text-xs sm:text-sm font-medium tracking-wide" <?php if($advertLine === ''): ?> style="display:none" <?php endif; ?>>
            <span class="advert-copy" x-text="line"><?php echo e($advertLine); ?></span>
            <span class="advert-copy" x-text="line" aria-hidden="true"><?php echo e($advertLine); ?></span>
        </div>
        <div x-show="!line" x-cloak class="h-11"></div>
    </div>
    <script>
        function advertBanner(ads, fallback) {
            return {
                ads: Array.isArray(ads) ? ads : [],
                fallback: fallback || {},
                index: 0,
                init() {
                    this.queue();
                    this.$nextTick(() => this.pace());
                    this.$watch('index', () => this.$nextTick(() => this.pace()));
                },
                pace() {
                    const track = this.$root.querySelector('.advert-marquee');
                    if (!track) return;
                    const distance = track.scrollWidth / 2;
                    if (!distance) return;
                    const speed = Math.min(80, Math.max(12, Number(this.current.crawl_pixels) || 24));
                    track.style.animationDuration = Math.max(8, Math.round(distance / speed)) + 's';
                },
                get current() {
                    return this.ads.length ? this.ads[this.index] : this.fallback;
                },
                get line() {
                    const piece = String(this.current.text || '').trim();
                    if (!piece) return '';
                    return Array.from({ length: 6 }, () => piece).join('    ·    ');
                },
                get barStyle() {
                    const ad = this.current || {};
                    let style = 'color:' + (ad.text_color || '#ffffff') + ';background-color:' + (ad.background_color || '#10b981') + ';';
                    if (ad.image_url) {
                        style += 'background-image:url(' + JSON.stringify(String(ad.image_url)) + ');background-size:cover;background-position:center;';
                    }
                    return style;
                },
                queue() {
                    if (this._timer) clearTimeout(this._timer);
                    if (this.ads.length < 2) return;
                    const seconds = Math.min(86399, Math.max(2, Number(this.current.duration_seconds) || 8));
                    this._timer = setTimeout(() => {
                        this.index = (this.index + 1) % this.ads.length;
                        this.queue();
                    }, seconds * 1000);
                },
            };
        }
    </script>

    
    <div x-data="pwaInstall()" x-init="init()" x-show="show" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        class="checkout-hide-phone pwa-install-chip fixed left-4 bottom-6 z-[55] w-max max-w-[calc(100vw-6.5rem)]"
        style="z-index: 55; margin-bottom: env(safe-area-inset-bottom, 0px);">
        <div class="inline-flex items-center gap-2 bg-slate-900 text-white rounded-full shadow-lg pl-2 pr-1.5 py-1">
            <img src="<?php echo e(asset('storage/logo/mdelight logo.png')); ?>" alt="" class="rounded-full object-cover shrink-0" style="width: 18px; height: 18px;">
            <span class="text-xs font-medium whitespace-nowrap">Install app</span>
            <button type="button" @click="install()" x-show="!isIOS && !installing" class="text-xs font-semibold bg-emerald-500 hover:bg-emerald-600 rounded-full px-2.5 py-1">Install</button>
            <span x-show="installing" class="text-[11px] text-gray-300">Installing…</span>
            <span x-show="isIOS" class="text-[11px] text-gray-300 leading-tight max-w-[11rem]">Use Share, then Add to Home Screen</span>
            <button type="button" @click="dismiss()" class="text-gray-300 hover:text-white shrink-0" aria-label="Not now">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    
    <nav class="hidden lg:block bg-slate-900 text-white border-b border-white/10" x-data="{ topMenuOpen: false, catMaxH: 0 }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-center gap-5 sm:gap-8 h-10">
                <a href="<?php echo e(route('home')); ?>" class="text-xs sm:text-sm font-semibold text-emerald-400 hover:text-emerald-300 transition-colors whitespace-nowrap"><?php echo e(__('messages.home')); ?></a>
                <a href="<?php echo e(route('shop.index')); ?>" class="text-xs sm:text-sm font-medium text-gray-300 hover:text-white transition-colors whitespace-nowrap"><?php echo e(__('messages.shop')); ?></a>
                <a href="<?php echo e(route('price-checker.index')); ?>" class="text-xs sm:text-sm font-medium text-gray-300 hover:text-white transition-colors whitespace-nowrap"><?php echo e(__('messages.price_checker')); ?></a>
                <div class="relative" @mouseenter="catMaxH = (() => { const hero = document.getElementById('hero-section'); if (!hero) return 320; const rect = hero.getBoundingClientRect(); const navBottom = $el.parentElement.getBoundingClientRect().bottom; return Math.max(80, Math.floor(rect.bottom - navBottom - 12)); })(); topMenuOpen = true" @mouseleave="topMenuOpen = false">
                    <button @click="topMenuOpen = !topMenuOpen" class="inline-flex items-center gap-1 text-xs sm:text-sm font-medium text-gray-300 hover:text-white transition-colors whitespace-nowrap">
                        <?php echo e(__('messages.categories')); ?>

                        <i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="topMenuOpen && 'rotate-180'"></i>
                    </button>
                    <div x-show="topMenuOpen" @click.outside="topMenuOpen = false" @wheel.stop x-cloak x-transition :style="'max-height:' + (catMaxH || 320) + 'px'" class="absolute left-1/2 -translate-x-1/2 top-full mt-1 w-52 bg-slate-900 border border-white/10 rounded-xl shadow-2xl py-2 z-[60] overflow-y-auto overscroll-contain scroll-smooth">
                        <a href="<?php echo e(route('shop.index')); ?>" class="block px-4 py-2 text-sm text-gray-300 hover:text-emerald-400 hover:bg-white/5 transition-colors"><?php echo e(__('messages.all_categories')); ?></a>
                        <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('shop.index', ['category' => $cat->slug])); ?>" @click="topMenuOpen = false" class="category-name block px-4 py-2 text-sm text-gray-300 hover:text-emerald-400 hover:bg-white/5 transition-colors"><?php echo e($cat->title_name); ?></a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    
    <header class="bg-slate-900 text-white sticky top-0 z-50 shadow-lg" x-data="{ mobileOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            
            <div class="hidden lg:flex items-center justify-between h-20 gap-6">

                
                <a href="<?php echo e(route('home')); ?>" class="flex items-center gap-2 shrink-0">
                    <img src="<?php echo e(asset('storage/logo/mdelight logo.png')); ?>" alt="M-DELIGHT" class="w-12 h-12 rounded-full object-cover border-2 border-emerald-400">
                    <div class="leading-tight">
                        <span class="text-xl font-extrabold tracking-tight text-white block" style="font-family:'Poppins',sans-serif;">M-DELIGHT</span>
                        <span class="text-[10px] text-emerald-400 font-medium tracking-widest uppercase">Singer Stores</span>
                    </div>
                </a>

                
                <div class="relative flex-1 max-w-2xl" x-data="liveSearch({ scannerContainerId: 'headerScanTarget' })" @click.outside="close()">
                    <div class="w-full flex bg-white rounded-xl overflow-hidden shadow-sm focus-within:ring-2 focus-within:ring-emerald-500">
                        <select x-model="category" @change="search()" class="shrink-0 bg-gray-100 border-r border-gray-200 text-sm text-gray-700 px-2.5 py-2 focus:outline-none max-w-[9rem] cursor-pointer">
                            <option value=""><?php echo e(__('messages.all_categories')); ?></option>
                            <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($cat->slug); ?>"><?php echo e($cat->title_name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <div class="relative flex-1">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                            <input
                                type="text"
                                x-ref="searchInput"
                                x-model="query"
                                @input.debounce.300ms="search()"
                                @keydown.enter.prevent="handleEnter()"
                                @keydown.arrow-down.prevent="navigate(1)"
                                @keydown.arrow-up.prevent="navigate(-1)"
                                @keydown.escape="close()"
                                @focus="if (results.length) { open = true; fitSearchNames(); }"
                                :placeholder="mode === 'barcode' ? <?php echo json_encode(__('messages.search_placeholder_barcode'), 15, 512) ?> : (mode === 'id' ? <?php echo json_encode(__('messages.search_placeholder_id'), 15, 512) ?> : <?php echo json_encode(__('messages.search_placeholder'), 15, 512) ?>)"
                                class="w-full pl-9 pr-9 py-2 text-sm text-gray-900 placeholder-gray-400 focus:outline-none"
                            >
                            <div x-show="loading" x-cloak class="absolute right-9 top-1/2 -translate-y-1/2">
                                <svg class="animate-spin h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            </div>
                            <button type="button" x-show="query.length > 0" @click="clear()" x-cloak class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="startScanner()"
                            :title="scanTitle"
                            :aria-label="scanTitle"
                            class="shrink-0 px-2.5 border-l border-gray-200 flex items-center transition-colors"
                            :class="scannerActive ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:text-emerald-700 hover:bg-gray-50'"
                        >
                            <i data-lucide="scan-line" class="w-5 h-5"></i>
                        </button>
                    </div>

                    
                    <?php if (isset($component)) { $__componentOriginal7e391cb031ada08666e6ea5185667a0a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e391cb031ada08666e6ea5185667a0a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.scan-overlay','data' => ['containerId' => 'headerScanTarget']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('scan-overlay'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['container-id' => 'headerScanTarget']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7e391cb031ada08666e6ea5185667a0a)): ?>
<?php $attributes = $__attributesOriginal7e391cb031ada08666e6ea5185667a0a; ?>
<?php unset($__attributesOriginal7e391cb031ada08666e6ea5185667a0a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7e391cb031ada08666e6ea5185667a0a)): ?>
<?php $component = $__componentOriginal7e391cb031ada08666e6ea5185667a0a; ?>
<?php unset($__componentOriginal7e391cb031ada08666e6ea5185667a0a); ?>
<?php endif; ?>

                    
                    <div
                        x-show="open && results.length > 0"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border border-gray-100 py-2 z-[60] max-h-[60vh] overflow-y-auto overscroll-contain"
                        x-ref="resultsDropdown"
                    >
                        <template x-for="(item, index) in visibleResults" :key="item.id">
                            <button
                                type="button"
                                @click="selectItem(item)"
                                @mouseenter="activeIndex = index"
                                class="w-full flex items-start gap-3 px-4 py-3 text-left transition-colors"
                                :class="activeIndex === index ? 'bg-emerald-50' : 'hover:bg-gray-50'"
                            >
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 shrink-0 flex items-center justify-center">
                                    <template x-if="item.image_url">
                                        <img :src="'/storage/' + item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!item.image_url">
                                        <span class="text-lg">&#x1F6D2;</span>
                                    </template>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 break-words leading-snug" x-text="item.display_name || item.name"></p>
                                    <p class="text-xs break-words mt-1">
                                        <span class="text-emerald-600" x-text="item.category || 'Uncategorized'"></span>
                                        <span class="text-gray-300"> · </span>
                                        <span class="font-medium" :class="Number(item.stock) > 0 ? 'text-gray-700' : 'text-red-600'" x-text="Number(item.stock || 0).toLocaleString() + ' in stock'"></span>
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold text-emerald-600 whitespace-nowrap" x-text="'₦' + Number(item.discount_price || item.selling_price || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></p>
                                    <template x-if="item.stock_status === 'low_stock' && Number(item.stock || 0) > 0">
                                        <span class="mt-1 inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">Low</span>
                                    </template>
                                    <template x-if="item.stock_status === 'out_of_stock' || Number(item.stock || 0) <= 0">
                                        <span class="mt-1 inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">Out</span>
                                    </template>
                                    <template x-if="item.stock_status !== 'low_stock' && item.stock_status !== 'out_of_stock' && Number(item.stock || 0) > 0">
                                        <span class="mt-1 inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">In Stock</span>
                                    </template>
                                </div>
                            </button>
                        </template>
                        <div class="px-4 py-2 border-t border-gray-100 flex items-center gap-2">
                            <span x-show="modeLabel" x-cloak
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700"
                                x-text="modeLabel"></span>
                            <p class="text-xs text-gray-400">
                                <span x-show="!exactMatch && mode === 'id'" x-cloak><?php echo json_encode(__('messages.search_hint_id'), 15, 512) ?></span>
                                <span x-show="!exactMatch && mode === 'barcode'" x-cloak><?php echo json_encode(__('messages.search_hint_barcode'), 15, 512) ?></span>
                                <span x-show="!exactMatch && mode === 'text'">Type an item ID and press Enter</span>
                                <span x-show="exactMatch" class="text-emerald-600 font-medium">Exact match found</span>
                            </p>
                        </div>
                        <button type="button" x-show="hasMore" x-cloak @click="handleEnter()"
                            class="w-full px-4 py-2.5 border-t border-gray-100 text-xs font-semibold text-emerald-700 bg-emerald-50/50 hover:bg-emerald-50 transition-colors"
                            x-text="'<?php echo json_encode(__('messages.view_all_results'), 15, 512) ?>' + ' (' + results.length + ')'">
                        </button>
                    </div>

                    
                    <div
                        x-show="open && query.length >= 2 && results.length === 0 && !loading"
                        x-cloak
                        class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border border-gray-100 py-6 z-[60] text-center"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <p class="text-sm text-gray-500">No items found for "<span x-text="query" class="font-medium"></span>"</p>
                    </div>
                </div>

                
                <div class="flex items-center gap-2 shrink-0">

                    
                    <div class="flex items-center gap-1.5 text-xs font-medium mr-1">
                        <a href="<?php echo e(route('lang.switch', 'en')); ?>" class="px-2 py-1 rounded <?php echo e(app()->getLocale() === 'en' ? 'text-emerald-400 font-bold' : 'text-gray-400 hover:text-white'); ?> transition-colors">EN</a>
                        <span class="text-gray-600">|</span>
                        <a href="<?php echo e(route('lang.switch', 'ha')); ?>" class="px-2 py-1 rounded <?php echo e(app()->getLocale() === 'ha' ? 'text-emerald-400 font-bold' : 'text-gray-400 hover:text-white'); ?> transition-colors">HA</a>
                    </div>

                    
                    <a href="<?php echo e(route('cart.index')); ?>" class="relative p-2 text-gray-300 hover:text-white hover:bg-white/10 rounded-lg transition-colors" x-data="{ count: <?php echo e($cartCount ?? 0); ?> }" @cart-updated.window="typeof $event.detail.count === 'number' ? count = $event.detail.count : ($event.detail.bump ? count = Number(count) + Number($event.detail.bump) : refreshCartCount())">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                        <span class="absolute -top-0.5 -right-0.5 bg-emerald-500 text-white text-[10px] font-bold h-5 w-5 flex items-center justify-center rounded-full">
                            <span x-text="count"></span>
                        </span>
                    </a>

                    
                    <?php if(auth()->guard()->check()): ?>
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-300 hover:text-white hover:bg-white/10 rounded-lg transition-colors">
                                <i data-lucide="user" class="w-4 h-4"></i>
                                <span class="max-w-[7rem] truncate"><?php echo e(Auth::user()->name); ?></span>
                                <i data-lucide="chevron-down" class="w-3 h-3"></i>
                            </button>
                            <div x-show="open" @click.away="open = false" x-cloak x-transition class="absolute right-0 mt-2 w-48 bg-white text-gray-800 rounded-xl shadow-xl border border-gray-100 py-2 z-50">
                                <?php if(Auth::user()->isAdminOrAgent()): ?>
                                    <a href="<?php echo e(route('admin.dashboard')); ?>" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i> <?php echo e(__('messages.dashboard')); ?>

                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo e(route('customer.orders')); ?>" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-emerald-50 hover:text-emerald-600 transition-colors">
                                    <i data-lucide="package" class="w-4 h-4"></i> <?php echo e(__('messages.my_orders')); ?>

                                </a>
                                <button @click="togglePushNotifications()" class="w-full flex items-center gap-2 px-4 py-2 text-sm hover:bg-emerald-50 hover:text-emerald-600 transition-colors" x-data="pushNotifyBtn()" x-init="init()">
                                    <template x-if="subscribed">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                                    </template>
                                    <template x-if="!subscribed">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68c-.24.06-.47.15-.69.23L18 14.18V16zm-2.27-8.73L18 9.9V16H5.58L16.9 4.68l.83.83zM2.1 3.51l2.84 2.84C4.35 7.34 4 8.62 4 10v5l-2 2v1h13.73l2 2L21 21.73 22.49 20.1 3.51 2.1 2.1 3.51z"/></svg>
                                    </template>
                                    <span x-text="subscribed ? 'Notifications On' : 'Enable Notifications'"></span>
                                </button>
                                <hr class="my-1 border-gray-100">
                                <form method="POST" action="<?php echo e(route('logout')); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        <i data-lucide="log-out" class="w-4 h-4"></i> <?php echo e(__('messages.logout')); ?>

                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center gap-2">
                            <a href="<?php echo e(route('login')); ?>" class="px-3 py-2 text-sm text-gray-300 hover:text-white transition-colors font-medium"><?php echo e(__('messages.login')); ?></a>
                            <a href="<?php echo e(route('register')); ?>" class="px-4 py-2 text-sm bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-lg transition-colors"><?php echo e(__('messages.register')); ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="lg:hidden flex items-center justify-between h-14">
                <a href="<?php echo e(route('home')); ?>" class="flex items-center gap-2 shrink-0">
                    <img src="<?php echo e(asset('storage/logo/mdelight logo.png')); ?>" alt="M-DELIGHT" class="w-9 h-9 rounded-full object-cover border-2 border-emerald-400">
                    <span class="text-lg font-extrabold tracking-tight text-white" style="font-family:'Poppins',sans-serif;">M-DELIGHT</span>
                </a>
                <div class="flex items-center gap-1">
                    <div class="flex items-center gap-1 text-xs font-medium mr-0.5">
                        <a href="<?php echo e(route('lang.switch', 'en')); ?>" class="px-1.5 py-1 rounded <?php echo e(app()->getLocale() === 'en' ? 'text-emerald-400 font-bold' : 'text-gray-400 hover:text-white'); ?> transition-colors">EN</a>
                        <span class="text-gray-600">|</span>
                        <a href="<?php echo e(route('lang.switch', 'ha')); ?>" class="px-1.5 py-1 rounded <?php echo e(app()->getLocale() === 'ha' ? 'text-emerald-400 font-bold' : 'text-gray-400 hover:text-white'); ?> transition-colors">HA</a>
                    </div>
                    <a href="<?php echo e(route('cart.index')); ?>" class="relative p-2 text-gray-300 hover:text-white hover:bg-white/10 rounded-lg transition-colors" x-data="{ count: <?php echo e($cartCount ?? 0); ?> }" @cart-updated.window="typeof $event.detail.count === 'number' ? count = $event.detail.count : ($event.detail.bump ? count = Number(count) + Number($event.detail.bump) : refreshCartCount())">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                        <span class="absolute -top-0.5 -right-0.5 bg-emerald-500 text-white text-[10px] font-bold h-5 w-5 flex items-center justify-center rounded-full">
                            <span x-text="count"></span>
                        </span>
                    </a>
                    <button @click="mobileOpen = !mobileOpen" class="p-2 text-gray-300 hover:text-white hover:bg-white/10 rounded-lg transition-colors">
                        <i x-show="!mobileOpen" data-lucide="menu" class="w-5 h-5"></i>
                        <i x-show="mobileOpen" x-cloak data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            
            <div class="checkout-hide-phone relative lg:hidden pb-3" x-data="liveSearch({ scannerContainerId: 'mobileHeaderScanTarget' })" @click.outside="close()">
                <div class="w-full flex bg-white rounded-xl overflow-hidden shadow-sm focus-within:ring-2 focus-within:ring-emerald-500">
                    <select x-model="category" @change="search()" class="shrink-0 bg-gray-100 border-r border-gray-200 text-xs sm:text-sm text-gray-700 px-2 py-2 focus:outline-none max-w-[6.5rem] cursor-pointer">
                        <option value=""><?php echo e(__('messages.all_categories')); ?></option>
                        <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($cat->slug); ?>"><?php echo e($cat->title_name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                        <input
                            type="text"
                            x-ref="searchInput"
                            x-model="query"
                            @input.debounce.300ms="search()"
                            @keydown.enter.prevent="handleEnter()"
                            @keydown.arrow-down.prevent="navigate(1)"
                            @keydown.arrow-up.prevent="navigate(-1)"
                            @keydown.escape="close()"
                            @focus="if (results.length) { open = true; fitSearchNames(); }"
                            :placeholder="mode === 'barcode' ? <?php echo json_encode(__('messages.search_placeholder_barcode'), 15, 512) ?> : (mode === 'id' ? <?php echo json_encode(__('messages.search_placeholder_id'), 15, 512) ?> : <?php echo json_encode(__('messages.search_placeholder'), 15, 512) ?>)"
                            class="w-full pl-9 pr-9 py-2 text-sm text-gray-900 placeholder-gray-400 focus:outline-none"
                        >
                        <div x-show="loading" x-cloak class="absolute right-9 top-1/2 -translate-y-1/2">
                            <svg class="animate-spin h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        </div>
                        <button type="button" x-show="query.length > 0" @click="clear()" x-cloak class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="startScanner()"
                        :title="scanTitle"
                        :aria-label="scanTitle"
                        class="shrink-0 px-2.5 border-l border-gray-200 flex items-center transition-colors"
                        :class="scannerActive ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:text-emerald-700 hover:bg-gray-50'"
                    >
                        <i data-lucide="scan-line" class="w-5 h-5"></i>
                    </button>
                </div>

                
                <?php if (isset($component)) { $__componentOriginal7e391cb031ada08666e6ea5185667a0a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e391cb031ada08666e6ea5185667a0a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.scan-overlay','data' => ['containerId' => 'mobileHeaderScanTarget']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('scan-overlay'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['container-id' => 'mobileHeaderScanTarget']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7e391cb031ada08666e6ea5185667a0a)): ?>
<?php $attributes = $__attributesOriginal7e391cb031ada08666e6ea5185667a0a; ?>
<?php unset($__attributesOriginal7e391cb031ada08666e6ea5185667a0a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7e391cb031ada08666e6ea5185667a0a)): ?>
<?php $component = $__componentOriginal7e391cb031ada08666e6ea5185667a0a; ?>
<?php unset($__componentOriginal7e391cb031ada08666e6ea5185667a0a); ?>
<?php endif; ?>

                
                <div
                    x-show="open && results.length > 0"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border border-gray-100 py-2 z-[60] max-h-[60vh] overflow-y-auto overscroll-contain"
                    x-ref="resultsDropdown"
                >
                    <template x-for="(item, index) in results" :key="item.id">
                        <button
                            type="button"
                            @click="selectItem(item)"
                            @mouseenter="activeIndex = index"
                            class="w-full flex items-center gap-2 px-3 py-2 text-left transition-colors"
                            :class="activeIndex === index ? 'bg-emerald-50' : 'hover:bg-gray-50'"
                        >
                            <div class="w-8 h-8 rounded-lg overflow-hidden bg-gray-100 shrink-0 flex items-center justify-center">
                                <template x-if="item.image_url">
                                    <img :src="'/storage/' + item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!item.image_url">
                                    <span class="text-sm">&#x1F6D2;</span>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-gray-900 whitespace-nowrap leading-snug" data-search-name x-text="item.display_name || item.name"></p>
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <p class="text-xs min-w-0 truncate">
                                        <span class="text-emerald-600" x-text="item.category || 'Uncategorized'"></span>
                                        <span class="text-gray-300"> · </span>
                                        <span class="font-medium" :class="Number(item.stock) > 0 ? 'text-gray-700' : 'text-red-600'" x-text="Number(item.stock || 0).toLocaleString() + ' in stock'"></span>
                                    </p>
                                    <p class="text-xs font-semibold text-emerald-600 whitespace-nowrap shrink-0" x-text="'₦' + Number(item.discount_price || item.selling_price || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></p>
                                </div>
                            </div>
                        </button>
                    </template>
                    <div class="px-4 py-2 border-t border-gray-100 flex items-center gap-2">
                        <span x-show="modeLabel" x-cloak
                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700"
                            x-text="modeLabel"></span>
                        <p class="text-xs text-gray-400">
                            <span x-show="!exactMatch && mode === 'id'" x-cloak><?php echo json_encode(__('messages.search_hint_id'), 15, 512) ?></span>
                            <span x-show="!exactMatch && mode === 'barcode'" x-cloak><?php echo json_encode(__('messages.search_hint_barcode'), 15, 512) ?></span>
                            <span x-show="!exactMatch && mode === 'text'">Type an item ID and press Enter</span>
                            <span x-show="exactMatch" class="text-emerald-600 font-medium">Exact match found</span>
                        </p>
                    </div>
                    <button type="button" x-show="hasMore" x-cloak @click="handleEnter()"
                        class="w-full px-4 py-2.5 border-t border-gray-100 text-xs font-semibold text-emerald-700 bg-emerald-50/50 hover:bg-emerald-50 transition-colors"
                        x-text="'<?php echo json_encode(__('messages.view_all_results'), 15, 512) ?>' + ' (' + results.length + ')'">
                    </button>
                </div>

                
                <div
                    x-show="open && query.length >= 2 && results.length === 0 && !loading"
                    x-cloak
                    class="absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border border-gray-100 py-6 z-[60] text-center"
                >
                    <p class="text-sm text-gray-500">No items found</p>
                </div>
            </div>
        </div>

        
        <div class="checkout-hide-phone border-t border-white/10 bg-slate-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-1 overflow-x-auto py-2" data-hscroll style="scrollbar-width:none;">
                    <a href="<?php echo e(route('shop.index')); ?>" class="shrink-0 px-3 py-1.5 text-xs sm:text-sm font-semibold text-emerald-400 hover:bg-white/10 hover:text-emerald-300 rounded-full whitespace-nowrap transition-colors"><?php echo e(__('messages.all_categories')); ?></a>
                    <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('shop.index', ['category' => $cat->slug])); ?>" class="category-name shrink-0 px-3 py-1.5 text-xs sm:text-sm text-gray-300 hover:text-white hover:bg-white/10 rounded-full whitespace-nowrap transition-colors"><?php echo e($cat->title_name); ?></a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <span class="w-px h-4 bg-white/10 mx-1 shrink-0"></span>
                    <a href="<?php echo e(route('price-checker.index')); ?>" class="inline-flex items-center gap-1 shrink-0 px-3 py-1.5 text-xs sm:text-sm font-medium text-gray-300 hover:text-white hover:bg-white/10 rounded-full whitespace-nowrap transition-colors">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i> Price Checker
                    </a>
                </div>
            </div>
        </div>

        
        <div x-show="mobileOpen" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" class="fixed inset-0 z-50 lg:hidden" style="display:none;">
            
            <div class="absolute inset-0 bg-black/50" @click="mobileOpen = false"></div>
            
            <div class="phone-drawer absolute inset-y-0 left-0 w-80 bg-slate-900 shadow-2xl flex flex-col">
                <div class="flex flex-col items-center gap-1 py-2 border-b border-white/10">
                    <a href="<?php echo e(route('home')); ?>" class="drawer-item flex items-center justify-center p-1">
                        <img src="<?php echo e(asset('storage/logo/mdelight logo.png')); ?>" alt="" class="w-8 h-8 rounded-full object-cover border border-emerald-400">
                        <span class="drawer-label">M-DELIGHT</span>
                    </a>
                    <button type="button" @click="mobileOpen = false" class="drawer-item flex items-center justify-center p-2 text-gray-400 hover:text-white">
                        <i data-lucide="x" class="w-5 h-5"></i>
                        <span class="drawer-label">Close</span>
                    </button>
                </div>

                <nav class="drawer-scroll px-1.5 py-2 space-y-1">
                    <a href="<?php echo e(route('home')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium">
                        <i data-lucide="home" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.home')); ?></span>
                    </a>
                    <a href="<?php echo e(route('shop.index')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium">
                        <i data-lucide="shopping-bag" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.shop')); ?></span>
                    </a>
                    <a href="<?php echo e(route('price-checker.index')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium">
                        <i data-lucide="search" class="w-5 h-5 shrink-0"></i> <span class="drawer-label">Price Checker</span>
                    </a>
                    <div x-data="{ showCats: false, top: 80 }" @click.outside="showCats = false">
                        <button type="button" @click="showCats = !showCats; top = $event.currentTarget.getBoundingClientRect().top" class="drawer-item flex items-center w-full px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium" :class="showCats && 'bg-white/10 text-white'">
                            <i data-lucide="grid-3x3" class="w-5 h-5 shrink-0"></i>
                            <span class="drawer-label"><?php echo e(__('messages.categories')); ?></span>
                        </button>
                        <div x-show="showCats" x-cloak class="drawer-flyout" :style="'top:' + top + 'px'">
                            <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <a href="<?php echo e(route('shop.index', ['category' => $cat->slug])); ?>" class="category-name block px-3 py-2 text-sm text-gray-300 hover:text-emerald-400 hover:bg-white/5 rounded-lg transition-colors">
                                    <?php echo e($cat->title_name); ?>

                                </a>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>

                    <div x-data="{ showLang: false, top: 80 }" @click.outside="showLang = false">
                        <button type="button" @click="showLang = !showLang; top = $event.currentTarget.getBoundingClientRect().top" class="drawer-item flex items-center w-full px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium" :class="showLang && 'bg-white/10 text-white'">
                            <i data-lucide="globe" class="w-5 h-5 shrink-0"></i>
                            <span class="drawer-label"><?php echo e(__('messages.language')); ?></span>
                        </button>
                        <div x-show="showLang" x-cloak class="drawer-flyout" :style="'top:' + top + 'px'">
                            <a href="<?php echo e(route('lang.switch', 'en')); ?>" class="block px-3 py-2 text-sm rounded-lg transition-colors <?php echo e(app()->getLocale() === 'en' ? 'text-emerald-400 bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5'); ?>">English</a>
                            <a href="<?php echo e(route('lang.switch', 'ha')); ?>" class="block px-3 py-2 text-sm rounded-lg transition-colors <?php echo e(app()->getLocale() === 'ha' ? 'text-emerald-400 bg-white/5' : 'text-gray-300 hover:text-white hover:bg-white/5'); ?>">Hausa</a>
                        </div>
                    </div>

                    <?php if(auth()->guard()->check()): ?>
                        <?php if(Auth::user()->isAdminOrAgent()): ?>
                        <a href="<?php echo e(route('admin.dashboard')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors">
                            <i data-lucide="layout-dashboard" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.dashboard')); ?></span>
                        </a>
                        <?php endif; ?>
                        <a href="<?php echo e(route('customer.orders')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors">
                            <i data-lucide="package" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.my_orders')); ?></span>
                        </a>
                        <button type="button" @click="togglePushNotifications()" class="drawer-item w-full flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors" x-data="pushNotifyBtn()" x-init="init()">
                            <template x-if="subscribed">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                            </template>
                            <template x-if="!subscribed">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.89 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68c-.24.06-.47.15-.69.23L18 14.18V16zm-2.27-8.73L18 9.9V16H5.58L16.9 4.68l.83.83zM2.1 3.51l2.84 2.84C4.35 7.34 4 8.62 4 10v5l-2 2v1h13.73l2 2L21 21.73 22.49 20.1 3.51 2.1 2.1 3.51z"/></svg>
                            </template>
                            <span class="drawer-label" x-text="subscribed ? 'Notifications On' : 'Enable Notifications'"></span>
                        </button>
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="drawer-item w-full flex items-center gap-3 px-3 py-2.5 text-red-400 hover:bg-red-500/10 rounded-xl transition-colors">
                                <i data-lucide="log-out" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.logout')); ?></span>
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="<?php echo e(route('login')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-gray-300 hover:bg-white/10 hover:text-white rounded-xl transition-colors font-medium">
                            <i data-lucide="log-in" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.login')); ?></span>
                        </a>
                        <a href="<?php echo e(route('register')); ?>" class="drawer-item flex items-center gap-3 px-3 py-2.5 text-emerald-400 hover:bg-emerald-500/10 rounded-xl transition-colors font-semibold">
                            <i data-lucide="user-plus" class="w-5 h-5 shrink-0"></i> <span class="drawer-label"><?php echo e(__('messages.register')); ?></span>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    
    <main class="flex-1">
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    
    <footer class="checkout-hide-phone bg-slate-900 text-gray-400 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">

                
                <div>
                    <h4 class="text-white font-semibold text-sm uppercase tracking-wider mb-4" style="font-family:'Poppins',sans-serif;"><?php echo e(__('messages.customer_care')); ?></h4>
                    <ul class="space-y-3">
                        <li class="flex items-start gap-3 text-sm">
                            <i data-lucide="map-pin" class="w-4 h-4 mt-0.5 text-emerald-500 shrink-0"></i>
                            <span>182 Dorayi Babba Kuntau Road, Kano State</span>
                        </li>
                        <li class="flex items-start gap-3 text-sm">
                            <i data-lucide="phone" class="w-4 h-4 mt-0.5 text-emerald-500 shrink-0"></i>
                            <span>08061400220 / 07038214833</span>
                        </li>
                        <li class="flex items-start gap-3 text-sm">
                            <i data-lucide="mail" class="w-4 h-4 mt-0.5 text-emerald-500 shrink-0"></i>
                            <span>mdelightsingerstores@gmail.com</span>
                        </li>
                        <li class="flex items-start gap-3 text-sm">
                            <i data-lucide="clock" class="w-4 h-4 mt-0.5 text-emerald-500 shrink-0"></i>
                            <span><?php echo e(__('messages.hours')); ?></span>
                        </li>
                    </ul>
                    <ul class="mt-5 space-y-2.5">
                        <li><a href="<?php echo e(route('faqs')); ?>" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2"><i data-lucide="chevron-right" class="w-3 h-3"></i> <?php echo e(__('messages.faqs')); ?></a></li>
                        <li><a href="<?php echo e(route('contact')); ?>" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2"><i data-lucide="chevron-right" class="w-3 h-3"></i> <?php echo e(__('messages.contact_us')); ?></a></li>
                        <li><a href="<?php echo e(route('contact')); ?>" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2"><i data-lucide="chevron-right" class="w-3 h-3"></i> <?php echo e(__('messages.returns')); ?></a></li>
                    </ul>
                </div>

                
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <img src="<?php echo e(asset('storage/logo/mdelight logo.png')); ?>" alt="M-DELIGHT" class="w-10 h-10 rounded-full object-cover border-2 border-emerald-400">
                        <div class="leading-tight">
                            <span class="text-lg font-extrabold text-white block" style="font-family:'Poppins',sans-serif;">M-DELIGHT</span>
                            <span class="text-[10px] text-emerald-400 font-medium tracking-widest uppercase">Singer Stores</span>
                        </div>
                    </div>
                    <p class="text-sm leading-relaxed break-words"><?php echo e(__('messages.footer_desc')); ?></p>
                    <ul class="mt-5 space-y-2.5">
                        <li><a href="<?php echo e(route('about')); ?>" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2"><i data-lucide="chevron-right" class="w-3 h-3"></i> <?php echo e(__('messages.about_us')); ?></a></li>
                        <li><a href="<?php echo e(route('shop.index')); ?>" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2"><i data-lucide="chevron-right" class="w-3 h-3"></i> <?php echo e(__('messages.shop')); ?></a></li>
                        <li class="native-hide">
                            <button type="button" onclick="window.dispatchEvent(new CustomEvent('show-pwa-install'))" class="text-sm hover:text-emerald-400 transition-colors inline-flex items-center gap-2 cursor-pointer">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i> Install App
                            </button>
                        </li>
                    </ul>
                    <?php
                        $social = $activePaymentSettings ?? null;
                        $facebook = $social ? $social->facebook_url : null;
                        $instagram = $social ? $social->instagram_url : null;
                        $xUrl = $social ? $social->x_url : null;
                        $tiktok = $social ? $social->tiktok_url : null;
                        $whatsapp = $social ? $social->whatsapp_number : null;
                    ?>
                    <?php if($facebook || $instagram || $xUrl || $tiktok || $whatsapp): ?>
                    <div class="flex items-center gap-3 mt-5">
                        <?php if($facebook): ?>
                        <a href="<?php echo e($facebook); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if($instagram): ?>
                        <a href="<?php echo e($instagram); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if($xUrl): ?>
                        <a href="<?php echo e($xUrl); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if($tiktok): ?>
                        <a href="<?php echo e($tiktok); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/></svg>
                        </a>
                        <?php endif; ?>
                        <?php if($whatsapp): ?>
                        <a href="https://wa.me/<?php echo e($whatsapp); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-lg bg-white/5 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                
                <div>
                    <h4 class="text-white font-semibold text-sm uppercase tracking-wider mb-4" style="font-family:'Poppins',sans-serif;"><?php echo e(__('messages.payment_delivery')); ?></h4>
                    <p class="text-sm font-semibold text-white mb-2"><?php echo e(__('messages.payment_methods')); ?></p>
                    <ul class="space-y-2.5">
                        <li class="flex items-center gap-2 text-sm"><i data-lucide="banknote" class="w-4 h-4 text-emerald-500 shrink-0"></i> <?php echo e(__('messages.cash_on_delivery')); ?></li>
                        <li class="flex items-center gap-2 text-sm"><i data-lucide="landmark" class="w-4 h-4 text-emerald-500 shrink-0"></i> <?php echo e(__('messages.bank_transfer')); ?></li>
                    </ul>
                    <p class="text-sm font-semibold text-white mt-6 mb-2"><?php echo e(__('messages.delivery_info')); ?></p>
                    <ul class="space-y-2.5">
                        <li class="flex items-center gap-2 text-sm"><i data-lucide="truck" class="w-4 h-4 text-emerald-500 shrink-0"></i> <?php echo e(__('messages.delivery_locations')); ?></li>
                        <li class="flex items-center gap-2 text-sm"><i data-lucide="clock" class="w-4 h-4 text-emerald-500 shrink-0"></i> <?php echo e(__('messages.hours')); ?></li>
                    </ul>
                    <?php if(isset($activePaymentSettings) && $activePaymentSettings && $activePaymentSettings->whatsapp_number): ?>
                        <a href="https://wa.me/<?php echo e($activePaymentSettings->whatsapp_number); ?>" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold rounded-xl transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            <?php echo e(__('messages.order_via_whatsapp')); ?>

                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
        <div class="border-t border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                    <p class="text-xs text-gray-500 break-words">&copy; <?php echo e(date('Y')); ?> M-DELIGHT SINGER STORES. All rights reserved.</p>
                    <div class="flex items-center gap-4">
                        <a href="#" class="text-xs text-gray-500 hover:text-gray-300 transition-colors"><?php echo e(__('messages.privacy_policy')); ?></a>
                        <a href="#" class="text-xs text-gray-500 hover:text-gray-300 transition-colors"><?php echo e(__('messages.terms_service')); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    
    <?php echo $__env->make('components.product-quick-view', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <script>
        window.MDELIGHT_CATALOG = {
            snapshotUrl: <?php echo json_encode(route('api.catalog.snapshot'), 15, 512) ?>,
            cartAddUrl: <?php echo json_encode(route('cart.add'), 15, 512) ?>,
            csrfUrl: <?php echo json_encode(route('csrf.token'), 15, 512) ?>,
            savedMessage: <?php echo json_encode(__('messages.catalog_saved_cart'), 15, 512) ?>,
            pendingMessage: <?php echo json_encode(__('messages.catalog_pending'), 15, 512) ?>
        };
    </script>
    <script src="<?php echo e(asset('js/catalog-cache.js')); ?>?v=<?php echo e(file_exists(public_path('js/catalog-cache.js')) ? filemtime(public_path('js/catalog-cache.js')) : 1); ?>"></script>
    <script>
        function openQuickView(el) {
            var data = JSON.parse(el.getAttribute('data-item'));
            window.dispatchEvent(new CustomEvent('open-quick-view', { detail: data }));
        }

        function openQuickViewData(data) {
            window.dispatchEvent(new CustomEvent('open-quick-view', { detail: data }));
        }

        function liveSearch(options) {
            // One instance per search bar, so each needs its own scanner target
            // and its own result cache.
            var opts = options || {};
            var containerId = opts.scannerContainerId || null;
            var cache = new Map();
            var CACHE_MAX = 40;
            var RENDER_MAX = 40;

            return {
                query: '',
                category: '',
                results: [],
                total: 0,
                open: false,
                loading: false,
                activeIndex: -1,
                exactMatch: false,
                mode: 'text',
                scannerActive: false,
                _abortController: null,

                /**
                 * Barcode first, then item ID:
                 *   12+ digits -> barcode
                 *   3-5 digits -> item ID
                 *   anything else -> name / partial text
                 */
                computeMode(q) {
                    q = (q === undefined ? this.query : q) || '';
                    q = q.trim();
                    if (/^\d{12,}$/.test(q)) return 'barcode';
                    if (/^\d{3,5}$/.test(q)) return 'id';
                    return 'text';
                },

                get modeLabel() {
                    if (this.mode === 'barcode') return <?php echo json_encode(__('messages.search_mode_barcode'), 15, 512) ?>;
                    if (this.mode === 'id') return <?php echo json_encode(__('messages.search_mode_id'), 15, 512) ?>;
                    return '';
                },

                get scanTitle() {
                    if (this.scannerActive) return <?php echo json_encode(__('messages.stop_scanner'), 15, 512) ?>;
                    return <?php echo json_encode(__('messages.scan_barcode'), 15, 512) ?>;
                },

                search() {
                    this.activeIndex = -1;
                    var q = this.query.trim();
                    var mode = this.computeMode(q);
                    this.mode = mode;

                    if (q.length < 2) {
                        this.results = [];
                        this.open = false;
                        this.exactMatch = false;
                        this.loading = false;
                        return;
                    }

                    var key = mode + '|' + q + '|' + this.category;
                    var hasLocalCache = window.catalogCache && catalogCache.count() > 0;
                    var localComplete = window.catalogCache && catalogCache.isComplete();
                    var showedLocal = false;

                    if (hasLocalCache) {
                        var local = catalogCache.search(q, mode, this.category, 80, 'live');
                        if (local.items.length > 0) {
                            this.results = local.items;
                            this.total = local.total;
                            this.exactMatch = !!local.exact;
                            this.loading = false;
                            this.open = true;
                            this.fitSearchNames();
                            showedLocal = true;
                            // When the local catalog is complete we still refresh from the server
                            // so price/name/image/stock changes appear without a full re-download.
                            // If offline, keep the local results.
                            if (!localComplete || !navigator.onLine) return;
                        } else if (localComplete && !navigator.onLine) {
                            // Offline with a complete cache: empty result is authoritative.
                            this.results = [];
                            this.total = 0;
                            this.exactMatch = false;
                            this.loading = false;
                            this.open = true;
                            return;
                        }
                        // Complete cache but no local match while online: fall through to server
                        // so newly synced/changed items appear immediately.
                    }

                    // Re-typing or deleting characters used to re-hit the server
                    // for text we had already fetched. Skip this when the local catalog is
                    // complete so server freshness checks can pick up price/name/image changes.
                    if (!localComplete && cache.has(key)) {
                        var hit = cache.get(key);
                        this.results = hit.items;
                        this.total = hit.total;
                        this.exactMatch = hit.exactMatch;
                        this.loading = false;
                        this.open = true;
                        this.fitSearchNames();
                        return;
                    }

                    if (this._abortController) this._abortController.abort();
                    this._abortController = new AbortController();
                    if (!showedLocal) {
                        this.loading = true;
                        this.open = true;
                    }

                    // No limit for text: the server returns every match so
                    // nothing is hidden. Barcode / id lookups resolve to one
                    // row anyway, so they ask for 1.
                    var url = '<?php echo e(route("api.search")); ?>?q=' + encodeURIComponent(q);
                    if (mode !== 'text') url += '&by=' + mode + '&limit=1';
                    if (this.category) url += '&category=' + encodeURIComponent(this.category);

                    fetch(url, {
                        signal: this._abortController.signal,
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        this.results = data.items || [];
                        this.total = typeof data.total === 'number' ? data.total : this.results.length;
                        this.exactMatch = data.exact_match || false;
                        this.loading = false;
                        this.open = true;
                        if (cache.size >= CACHE_MAX) cache.clear();
                        cache.set(key, { items: this.results, exactMatch: this.exactMatch, total: this.total });
                        this.fitSearchNames();
                        if (window.catalogCache && typeof catalogCache.sync === 'function') {
                            catalogCache.sync();
                        }
                    }.bind(this))
                    .catch(function(err) {
                        if (err.name !== 'AbortError') this.loading = false;
                    }.bind(this));
                },

                /** Rendered slice. Rendering 500 rows in the dropdown is what
                 *  makes typing feel laggy, so we show RENDER_MAX and give the
                 *  rest away via the "view all" footer and the results page. */
                get visibleResults() {
                    return this.results.length > RENDER_MAX
                        ? this.results.slice(0, RENDER_MAX)
                        : this.results;
                },

                get hasMore() {
                    return this.results.length > RENDER_MAX;
                },

                fitSearchNames() {
                    this.$nextTick(() => {
                        var dd = this.$refs.resultsDropdown;
                        if (!dd) return;
                        dd.querySelectorAll('[data-search-name]').forEach(function (el) {
                            el.style.whiteSpace = 'nowrap';
                            el.style.fontSize = '12px';
                            var size = 12;
                            while (el.scrollWidth > el.clientWidth + 1 && size > 8.5) {
                                size -= 0.5;
                                el.style.fontSize = size + 'px';
                            }
                            if (el.scrollWidth > el.clientWidth + 1) {
                                el.style.whiteSpace = 'normal';
                                el.style.fontSize = '11px';
                            }
                        });
                    });
                },

                get resultCountLabel() {
                    var n = this.results.length;
                    return n + (n === 1 ? ' result' : ' results');
                },

                async startScanner() {
                    if (!containerId || typeof window.scanBarcode !== 'function') return;
                    if (this.scannerActive) { this.stopScanner(); return; }
                    this.scannerActive = true;
                    try {
                        const text = await window.scanBarcode({ containerId: containerId });
                        const s = (typeof window.normalizeScanText === 'function' ? window.normalizeScanText(text) : '').trim();
                        if (s) {
                            const hit = window.takeScanMatch ? await window.takeScanMatch(s, '<?php echo e(route("api.search")); ?>') : null;
                            if (hit && hit.item) {
                                this.selectItem(hit.item);
                                return;
                            }
                            this.query = (hit && hit.parsed && hit.parsed.code) ? hit.parsed.code : s;
                            this.$nextTick(() => this.search());
                        }
                    } catch (e) {
                        if (e !== 'Cancelled') console.error('[Search] scanner error:', e);
                    } finally {
                        this.scannerActive = false;
                    }
                },

                stopScanner() {
                    if (window.stopScanBarcode) window.stopScanBarcode();
                    else if (window._scanAbort) window._scanAbort.abort();
                    this.scannerActive = false;
                },

                handleEnter() {
                    // Barcode / item ID: the server already narrowed this to a
                    // single item, so open it in the quick-view popup. That was
                    // the point of typing the number in the first place.
                    if (this.mode !== 'text' && this.results.length) {
                        this.selectItem(this.results[0]);
                        return;
                    }

                    // Free text: go to the results page. Opening a popup here
                    // would hide every other match ("oil" has 593).
                    var params = new URLSearchParams();
                    var q = this.query.trim();
                    if (q.length >= 1) params.set('search', q);
                    if (this.category) params.set('category', this.category);
                    this.close();
                    window.location.href = '<?php echo e(route("shop.index")); ?>' + (params.toString() ? '?' + params.toString() : '');
                },

                selectItem(item) {
                    this.close();
                    this.query = '';
                    this.results = [];
                    this.exactMatch = false;
                    this.mode = 'text';
                    if (this._abortController) {
                        this._abortController.abort();
                        this._abortController = null;
                    }
                    if (typeof openQuickViewData === 'function') {
                        openQuickViewData(item);
                    } else {
                        window.location.href = '/shop?search=' + encodeURIComponent(item.display_name || item.name);
                    }
                },

                navigate(dir) {
                    // Bound against the rendered slice, not the full result set,
                    // or the keyboard can highlight a row that is not on screen.
                    var n = this.visibleResults.length;
                    if (!n) return;
                    this.activeIndex += dir;
                    if (this.activeIndex < 0) this.activeIndex = n - 1;
                    if (this.activeIndex >= n) this.activeIndex = 0;
                    var self = this;
                    this.$nextTick(function() {
                        var dd = self.$refs.resultsDropdown;
                        if (!dd) return;
                        var btn = dd.querySelector('.bg-emerald-50');
                        if (btn) btn.scrollIntoView({ block: 'nearest' });
                    });
                },

                close() {
                    this.open = false;
                    this.activeIndex = -1;
                },

                clear() {
                    this.query = '';
                    this.results = [];
                    this.open = false;
                    this.exactMatch = false;
                    this.mode = 'text';
                    this.$refs.searchInput.focus();
                }
            }
        }

        function showToast(message, type) {
            type = type || 'success';
            window.dispatchEvent(new CustomEvent('show-toast', { detail: { message: message, type: type } }));
        }

        function toastNotification() {
            return {
                show: false,
                message: '',
                type: 'success',
                timeout: null,

                init() {
                    window.addEventListener('show-toast', (e) => {
                        this.message = e.detail.message;
                        this.type = e.detail.type || 'success';
                        this.show = true;
                        if (this.timeout) clearTimeout(this.timeout);
                        this.timeout = setTimeout(() => { this.show = false; }, 3500);
                    });
                }
            }
        }

        // Shared JSON POST helper with automatic CSRF retry. If the session
        // token goes stale (page opened too long, session regenerated, etc.)
        // Laravel returns 419 - refresh the token once and retry.
        async function postJson(url, payload) {
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var token = csrfMeta ? csrfMeta.content : '';

            async function send(tok) {
                return await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': tok,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
            }

            var response = await send(token);
            if (response.status === 419) {
                try {
                    var refresh = await fetch('<?php echo e(route("csrf.token")); ?>', { headers: { 'Accept': 'application/json' } });
                    var fresh = await refresh.json();
                    if (fresh.token) {
                        token = fresh.token;
                        if (csrfMeta) csrfMeta.content = fresh.token;
                    }
                } catch (e) {}
                response = await send(token);
            }
            return response;
        }

        function variationPicker(options, initialId) {
            return {
                options: options || [],
                selectedId: initialId || null,
                qty: 1,
                adding: false,
                added: false,
                message: '',
                success: false,

                get selected() {
                    var self = this;
                    return this.options.find(function (o) { return o.id === self.selectedId; }) || null;
                },

                get price() {
                    return this.selected ? this.selected.selling_price : 0;
                },

                get compareAt() {
                    return this.selected ? this.selected.compare_at_price : null;
                },

                get unlimited() {
                    return this.maxStock === null;
                },

                get maxStock() {
                    if (!this.selected) return null;
                    var max = this.selected.max_purchasable_quantity;
                    return (max === null || max === undefined) ? null : max;
                },

                get available() {
                    return this.selected ? this.selected.stock > 0 : false;
                },

                /**
                 * True when the variation is sold in packs (a carton/roll) and
                 * the till reports how many base pieces a pack holds.
                 */
                isPacked(o) {
                    if (!o) return false;
                    var pack = Number(o.unit_quantity || 0);
                    return pack > 1;
                },

                /**
                 * How many the customer can still buy: "3 packs left" for a
                 * carton, "7 available" for single units. Always show when
                 * pack stock is tracked.
                 */
                packLabel(o) {
                    if (!o) return '';
                    var max = o.max_purchasable_quantity;
                    if (max === null || max === undefined) return '';
                    if (max < 1) return '';

                    if (!this.isPacked(o)) return max + ' available';

                    return max + (max === 1 ? ' pack left' : ' packs left');
                },

                /** Stock line text, e.g. "3 packs left · pack of 12". */
                stockLine(o) {
                    var label = this.packLabel(o);
                    if (!label) return '';
                    return this.isPacked(o) ? label + ' \u00b7 pack of ' + o.unit_quantity : label;
                },

                /** Always a number the customer can read, even for a single unit. */
                availableText(o) {
                    var line = this.stockLine(o);
                    if (line) return line;
                    var n = Number(o && o.stock ? o.stock : 0);
                    return n.toLocaleString() + ' available';
                },

                fmt(n) {
                    return '\u20A6' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                select(id) {
                    this.selectedId = id;
                    this.qty = 1;
                    this.message = '';
                    this.success = false;
                    this.added = false;
                },

                incQty() {
                    if (this.unlimited) { this.qty++; return; }
                    this.qty = Math.min(this.maxStock, this.qty + 1);
                },

                async submit() {
                    if (this.adding || !this.selectedId || !this.available) return;

                    // Never ask for more packs than the parent can support.
                    if (this.maxStock !== null) {
                        this.qty = Math.max(1, Math.min(this.maxStock, this.qty || 1));
                    }

                    this.adding = true;
                    this.message = '';
                    this.success = false;

                    try {
                        var result = window.catalogCache
                            ? await catalogCache.add(this.selectedId, this.qty)
                            : null;
                        if (!result) {
                            var response = await postJson('<?php echo e(route("cart.add")); ?>', {
                                item_id: this.selectedId,
                                quantity: this.qty,
                            });
                            var data = await response.json();
                            result = {
                                ok: response.ok && data.success,
                                message: data.message,
                                cart_count: data.cart_count
                            };
                        }

                        if (result.ok) {
                            this.added = true;
                            this.success = true;
                            this.message = result.message || 'Added to cart!';
                            if (typeof result.cart_count === 'number') {
                                window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: result.cart_count } }));
                            }
                            var self = this;
                            setTimeout(function () { self.added = false; self.message = ''; }, 2000);
                        } else {
                            this.success = false;
                            this.message = result.message || 'Something went wrong.';
                        }
                    } catch (e) {
                        this.success = false;
                        this.message = 'Network error. Please try again.';
                    } finally {
                        this.adding = false;
                    }
                }
            }
        }

        function buildVariationPicker(product) {
            var options = [];
            var initialId = null;

            if (product.is_variation) {
                options = (product.variations && product.variations.length ? product.variations : []).slice();
                initialId = product.id;
            } else {
                if (product.stock > 0) {
                    options.push({
                        id: product.id,
                        name: product.name,
                        display_name: product.display_name,
                        slug: product.slug,
                        selling_price: product.selling_price,
                        compare_at_price: product.compare_at_price || null,
                        image_url: product.image_url || null,
                        stock: product.stock,
                        unit_quantity: product.unit_quantity || 1,
                        max_purchasable_quantity: (product.max_purchasable_quantity === undefined ? null : product.max_purchasable_quantity),
                        is_smaller_unit: !!product.is_smaller_unit,
                        is_variation: false,
                    });
                    initialId = product.id;
                }
                (product.variations || []).forEach(function (v) { options.push(v); });
                if (!initialId) {
                    var first = options.find(function (o) { return o.stock > 0; });
                    initialId = first ? first.id : null;
                }
            }

            return variationPicker(options, initialId);
        }

        function productQuickView() {
            return {
                open: false,
                product: null,
                picker: null,

                init() {
                    var self = this;
                    window.addEventListener('open-quick-view', (e) => {
                        self.product = e.detail;
                        self.picker = buildVariationPicker(e.detail);
                        self.open = true;
                        document.body.style.overflow = 'hidden';
                    });
                },

                get displayImage() {
                    if (!this.product) return null;
                    var sel = this.picker ? this.picker.selected : null;
                    var img = sel && sel.image_url ? sel.image_url : this.product.image_url;
                    return imgUrl(img);
                },

                closeModal() {
                    this.open = false;
                    this.product = null;
                    this.picker = null;
                    document.body.style.overflow = '';
                }
            }
        }

        function imgUrl(path) {
            if (!path) return null;
            if (/^(https?:)?\/\//i.test(path) || path.indexOf('/') === 0) return path;
            return '/storage/' + path;
        }

        function storageKey(url) {
            if (!url) return '';
            var i = url.indexOf('/storage/');
            return i === -1 ? url : url.substring(i + 9);
        }

        function productDetailPage(payload, baseImages) {
            var state = buildVariationPicker(payload);
            state.activeImage = 0;
            state.baseImages = Array.isArray(baseImages) ? baseImages : [];
            Object.defineProperty(state, 'galleryImages', {
                enumerable: true,
                configurable: true,
                get: function () {
                    var sel = this.selected;
                    var own = sel && sel.image_url ? imgUrl(sel.image_url) : null;
                    var base = this.baseImages.slice();
                    if (!own) return base;
                    var ownKey = storageKey(own);
                    return [own].concat(base.filter(function (u) { return storageKey(u) !== ownKey; }));
                }
            });
            state.init = function () {
                var self = this;
                this.$watch('selectedId', function () { self.activeImage = 0; });
            };
            return state;
        }

        function addToCartForm(itemId) {
            return {
                itemId: itemId,
                qty: 1,
                adding: false,
                added: false,
                message: '',
                success: false,

                async submit() {
                    if (this.adding) return;
                    this.adding = true;
                    this.message = '';

                    try {
                        var result = window.catalogCache
                            ? await catalogCache.add(this.itemId, this.qty)
                            : null;
                        if (!result) {
                            var response = await postJson('<?php echo e(route("cart.add")); ?>', {
                                item_id: this.itemId,
                                quantity: this.qty,
                            });
                            var data = await response.json();
                            result = {
                                ok: response.ok && data.success,
                                message: data.message,
                                cart_count: data.cart_count
                            };
                        }

                        if (result.ok) {
                            this.added = true;
                            this.success = true;
                            this.message = result.message || 'Added to cart!';
                            if (typeof result.cart_count === 'number') {
                                window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: result.cart_count } }));
                            }
                            setTimeout(() => {
                                this.added = false;
                                this.message = '';
                            }, 2000);
                        } else {
                            this.success = false;
                            this.message = result.message || 'Something went wrong.';
                        }
                    } catch (e) {
                        this.success = false;
                        this.message = 'Network error. Please try again.';
                    } finally {
                        this.adding = false;
                    }
                }
            }
        }

        function pwaInstall() {
            return {
                show: false,
                installing: false,
                deferredPrompt: null,
                dismissed: false,
                isIOS: false,
                scrolled: false,

                init() {
                    var self = this;
                    if (window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()) {
                        this.dismissed = true;
                        this.show = false;
                        return;
                    }
                    this.isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                    var onScroll = function () { self.scrolled = window.scrollY > 300; };
                    window.addEventListener('scroll', onScroll, { passive: true });
                    onScroll();
                    if (localStorage.getItem('pwa_install_dismissed')) {
                        this.dismissed = true;
                    }
                    window.addEventListener('beforeinstallprompt', function (e) {
                        e.preventDefault();
                        self.deferredPrompt = e;
                        self.show = true;
                    });
                    window.addEventListener('appinstalled', function () {
                        self.show = false;
                        self.installing = false;
                        localStorage.setItem('pwa_install_dismissed', 'true');
                    });
                    window.addEventListener('show-pwa-install', function () {
                        localStorage.removeItem('pwa_install_dismissed');
                        self.dismissed = false;
                        self.show = true;
                    });
                    setTimeout(function () {
                        if (!self.dismissed && !self.show) {
                            self.show = true;
                        }
                    }, 4000);
                },

                install() {
                    if (this.isIOS || !this.deferredPrompt) return;
                    this.installing = true;
                    this.deferredPrompt.prompt();
                    var self = this;
                    this.deferredPrompt.userChoice.then(function (choice) {
                        self.installing = false;
                        self.show = false;
                        if (choice.outcome === 'accepted') {
                            localStorage.setItem('pwa_install_dismissed', 'true');
                        }
                        self.deferredPrompt = null;
                    });
                },

                dismiss() {
                    this.show = false;
                    localStorage.setItem('pwa_install_dismissed', 'true');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            refreshCartCount();

            document.querySelectorAll('[data-hscroll]').forEach(function (el) {
                el.addEventListener('wheel', function (e) {
                    if (el.scrollWidth > el.clientWidth) {
                        e.preventDefault();
                        el.scrollLeft += e.deltaY || e.deltaX;
                    }
                }, { passive: false });
            });
        });

        function refreshCartCount() {
            fetch('<?php echo e(route("cart.count")); ?>', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (typeof data.count === 'number') {
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: data.count } }));
                    }
                })
                .catch(function () {});
        }

        document.addEventListener('sw-ready', function () {
            if (window.__isLoggedIn && 'Notification' in window && Notification.permission === 'granted') {
                window.getPushSubscriptionStatus().then(function (subscribed) {
                    if (!subscribed) {
                        window.subscribeToPush().catch(function () {});
                    }
                });
            }
        });
    </script>

    
    
    <?php if(auth()->guard()->guest()): ?>
    <?php if(!request()->routeIs('checkout.index')): ?>
    <div x-data="{ show: false }" x-init="setTimeout(() => { if (!sessionStorage.getItem('guestBannerDismissed')) { show = true; lucide.createIcons(); } }, 3000)"
        x-show="show" x-cloak
        x-transition:enter="transition ease-out duration-500"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="fixed bottom-0 left-0 right-0 z-50">
        <div class="max-w-3xl mx-auto px-2.5 pb-2.5 sm:px-4 sm:pb-4">
            <div class="bg-emerald-600 rounded-xl shadow-2xl shadow-emerald-900/20">
                <div class="relative flex items-center gap-2 sm:gap-3 px-2.5 py-2 sm:px-4 sm:py-3">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <div class="w-7 h-7 bg-white/20 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-white"></i>
                        </div>
                        <p class="text-white text-xs sm:text-sm font-medium truncate">
                            Create an account for faster checkout & exclusive deals.
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                        <a href="<?php echo e(route('register')); ?>" class="px-2.5 py-1.5 sm:px-3.5 sm:py-2 bg-white text-emerald-700 font-bold text-xs sm:text-sm rounded-lg hover:bg-emerald-50 transition-colors whitespace-nowrap">
                            Sign up
                        </a>
                        <a href="<?php echo e(route('login')); ?>" class="hidden sm:inline-flex px-3.5 py-2 bg-white/15 text-white font-semibold text-sm rounded-lg hover:bg-white/25 transition-colors border border-white/20 whitespace-nowrap">
                            Log in
                        </a>
                        <button @click="show = false; sessionStorage.setItem('guestBannerDismissed', '1')" class="flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 bg-black/10 hover:bg-black/20 text-white/80 hover:text-white rounded-full transition-colors" title="Cancel">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    
    <div x-data="toastNotification()" x-init="init()"
        x-show="show"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        class="fixed top-20 right-4 sm:right-6 z-[100] max-w-sm"
        style="pointer-events:none;"
    >
        <div class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg border"
            :class="type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : type === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-blue-50 border-blue-200 text-blue-800'"
            style="pointer-events:auto;"
        >
            <template x-if="type === 'success'">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </template>
            <template x-if="type === 'error'">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
            </template>
            <p class="text-sm font-medium" x-text="message"></p>
        </div>
    </div>

    <?php if(auth()->user()?->canShareItemsOnWhatsapp()): ?>
        <?php echo $__env->make('components.item-whatsapp-share', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>

    
    
    <div x-data="{ show: false }" @scroll.window="show = window.scrollY > 300"
         class="checkout-hide-phone fixed right-4 sm:right-6 z-[55] flex flex-col gap-3 <?php echo e(request()->routeIs('checkout.index') ? 'lg:bottom-6' : 'bottom-6'); ?>"
         style="padding-bottom: env(safe-area-inset-bottom, 0px);">
        
        <a href="<?php echo e(route('cart.index')); ?>"
           x-show="show"
           x-transition:enter="transition ease-out duration-300"
           x-transition:enter-start="opacity-0 translate-y-4"
           x-transition:enter-end="opacity-100 translate-y-0"
           x-transition:leave="transition ease-in duration-200"
           x-transition:leave-start="opacity-100 translate-y-0"
           x-transition:leave-end="opacity-0 translate-y-4"
           class="w-14 h-14 bg-green-500 hover:bg-green-600 rounded-full shadow-lg flex items-center justify-center transition-all hover:scale-110 group no-print relative"
           style="box-shadow: 0 4px 20px rgba(34, 197, 94, 0.4);"
           title="View Cart"
           x-data="{ count: <?php echo e($cartCount ?? 0); ?> }" @cart-updated.window="typeof $event.detail.count === 'number' ? count = $event.detail.count : ($event.detail.bump ? count = Number(count) + Number($event.detail.bump) : refreshCartCount())">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
            </svg>
            <span class="absolute -top-1 -right-1 bg-white text-green-600 text-[11px] font-bold h-5 w-5 flex items-center justify-center rounded-full shadow">
                <span x-text="count"></span>
            </span>
            <span class="absolute -top-10 right-0 bg-gray-900 text-white text-xs font-medium px-3 py-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none">
                View Cart
            </span>
        </a>

        
        
        <?php if(isset($activePaymentSettings) && $activePaymentSettings && $activePaymentSettings->whatsapp_number): ?>
        <a href="https://wa.me/<?php echo e($activePaymentSettings->whatsapp_number); ?>" target="_blank" rel="noopener noreferrer"
           x-transition:enter="transition ease-out duration-300"
           x-transition:enter-start="opacity-0 translate-y-4"
           x-transition:enter-end="opacity-100 translate-y-0"
           x-transition:leave="transition ease-in duration-200"
           x-transition:leave-start="opacity-100 translate-y-0"
           x-transition:leave-end="opacity-0 translate-y-4"
           class="w-14 h-14 bg-green-500 hover:bg-green-600 rounded-full shadow-lg flex items-center justify-center transition-all hover:scale-110 group no-print"
           style="box-shadow: 0 4px 20px rgba(34, 197, 94, 0.4);"
           title="Chat on WhatsApp">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="white">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span class="absolute -top-10 right-0 bg-gray-900 text-white text-xs font-medium px-3 py-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none">
                Chat on WhatsApp
            </span>
        </a>
        <?php endif; ?>

        
        <?php if(auth()->guard()->check()): ?>
            <?php if (isset($component)) { $__componentOriginal2f2d6d240d8b5bb0ae740a50d4cd2158 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2f2d6d240d8b5bb0ae740a50d4cd2158 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.chat-widget','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('chat-widget'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2f2d6d240d8b5bb0ae740a50d4cd2158)): ?>
<?php $attributes = $__attributesOriginal2f2d6d240d8b5bb0ae740a50d4cd2158; ?>
<?php unset($__attributesOriginal2f2d6d240d8b5bb0ae740a50d4cd2158); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2f2d6d240d8b5bb0ae740a50d4cd2158)): ?>
<?php $component = $__componentOriginal2f2d6d240d8b5bb0ae740a50d4cd2158; ?>
<?php unset($__componentOriginal2f2d6d240d8b5bb0ae740a50d4cd2158); ?>
<?php endif; ?>
        <?php endif; ?>
    </div>

    <?php echo $__env->yieldPushContent('scripts'); ?>
    <div id="drawer-tip" class="drawer-tip" hidden></div>
    <script>
        (function () {
            var tip = document.getElementById('drawer-tip');
            if (!tip) return;
            function itemFrom(e) {
                return e.target && e.target.closest ? e.target.closest('.drawer-item') : null;
            }
            function show(item) {
                var label = item.querySelector('.drawer-label');
                var text = (label ? label.textContent : '').replace(/\s+/g, ' ').trim();
                if (!text) { tip.hidden = true; return; }
                var r = item.getBoundingClientRect();
                if (r.width < 2) { tip.hidden = true; return; }
                tip.textContent = text;
                tip.hidden = false;
                tip.style.top = (r.top + r.height / 2) + 'px';
                tip.style.left = (r.right + 10) + 'px';
            }
            function hide() { tip.hidden = true; }
            document.addEventListener('pointerover', function (e) {
                var item = itemFrom(e);
                if (item) show(item);
            });
            document.addEventListener('pointerout', function (e) {
                var item = itemFrom(e);
                if (!item) return;
                if (e.relatedTarget && item.contains(e.relatedTarget)) return;
                hide();
            });
            document.addEventListener('pointerdown', function (e) {
                var item = itemFrom(e);
                if (item) show(item);
            });
            document.addEventListener('pointerup', function (e) {
                if (e.pointerType === 'touch') hide();
            });
            document.addEventListener('pointercancel', hide);
            document.addEventListener('click', function (e) {
                var item = itemFrom(e);
                if (item && item.tagName === 'BUTTON') hide();
            });
        })();
    </script>
</body>
</html>
<?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/layouts/main.blade.php ENDPATH**/ ?>