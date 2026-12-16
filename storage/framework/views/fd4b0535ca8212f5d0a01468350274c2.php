<?php $__env->startSection('title', $item->display_name); ?>


<?php $__env->startSection('content'); ?>




<div class="bg-gray-50 border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <nav class="flex items-center gap-2 text-sm text-gray-500 flex-wrap">
            <a href="<?php echo e(route('home')); ?>" class="hover:text-emerald-600 transition-colors"><?php echo e(__('messages.home')); ?></a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            <a href="<?php echo e(route('shop.index')); ?>" class="hover:text-emerald-600 transition-colors"><?php echo e(__('messages.shop')); ?></a>
            <?php if($item->category): ?>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <a href="<?php echo e(route('shop.index', ['category' => $item->category->slug])); ?>" class="hover:text-emerald-600 transition-colors"><?php echo e($item->category->name); ?></a>
            <?php endif; ?>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            <span class="text-gray-900 font-medium truncate max-w-[200px]"><?php echo e($item->display_name); ?></span>
        </nav>
    </div>
</div>





<?php
    $galleryUrls = [];
    if ($item->image_url) {
        $galleryUrls[] = asset('storage/' . $item->image_url);
    }
    if ($item->images) {
        foreach ($item->images as $img) {
            $galleryUrls[] = asset('storage/' . $img->path);
        }
    }
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12"
    x-data="productDetailPage(JSON.parse(atob('<?php echo e(base64_encode(json_encode($pickerProduct))); ?>')), <?php echo e(Js::from($galleryUrls)); ?>)">
    <div class="flex flex-col lg:flex-row gap-8 lg:gap-12">

        
        <div class="lg:w-[55%]">
            
            <div class="relative bg-gray-50 rounded-2xl overflow-hidden aspect-square border border-gray-100">
                <template x-if="galleryImages.length">
                    <img
                        :src="galleryImages[activeImage]"
                        alt="<?php echo e($item->name); ?>"
                        class="w-full h-full object-cover"
                    >
                </template>
                <template x-if="!galleryImages.length">
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-emerald-50 to-emerald-100">
                        <div class="text-center">
                            <i data-lucide="image" class="w-16 h-16 text-emerald-200 mx-auto mb-3"></i>
                            <span class="text-gray-400 text-sm"><?php echo e(__('messages.no_image')); ?></span>
                        </div>
                    </div>
                </template>

                <div x-show="selected ? selected.stock < 1 : <?php echo e($item->effectiveQuantity() < 1 ? 'true' : 'false'); ?>"
                    class="absolute top-4 left-4 bg-red-500 text-white px-3 py-1.5 rounded-lg text-sm font-semibold shadow-lg">
                    <?php echo e(__('messages.out_of_stock')); ?>

                </div>
            </div>

            
            <div x-show="galleryImages.length > 1" class="mt-4 grid grid-cols-4 sm:grid-cols-5 gap-3">
                <template x-for="(url, idx) in galleryImages" :key="idx">
                    <button
                        @click="activeImage = idx"
                        :class="activeImage === idx ? 'ring-2 ring-emerald-500 ring-offset-2' : 'ring-1 ring-gray-200 hover:ring-emerald-300'"
                        class="aspect-square rounded-xl overflow-hidden transition-all"
                    >
                        <img :src="url" alt="<?php echo e($item->name); ?>" class="w-full h-full object-cover">
                    </button>
                </template>
            </div>
        </div>

        
        <div class="lg:w-[45%]">
            
            <?php if($item->category): ?>
                <a href="<?php echo e(route('shop.index', ['category' => $item->category->slug])); ?>" class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 rounded-full text-xs font-semibold border border-emerald-200 hover:bg-emerald-100 transition-colors mb-4">
                    <i data-lucide="tag" class="w-3 h-3"></i>
                    <?php echo e($item->category->name); ?>

                </a>
            <?php endif; ?>

            
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900 leading-tight" style="font-family:'Poppins',sans-serif;">
                <?php echo e($item->display_name); ?>

            </h1>

            <?php if(auth()->user()?->canShareItemsOnWhatsapp()): ?>
            <div class="mt-4 flex flex-wrap gap-2" data-share='<?php echo json_encode($item->whatsappSharePayload(), 15, 512) ?>'>
                <button type="button" onclick="window.shareItemsToWhatsApp([JSON.parse(this.parentElement.getAttribute('data-share'))], 'chat')" class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white"><?php echo e(__('messages.whatsapp_chat')); ?></button>
                <button type="button" onclick="window.shareItemsToWhatsApp([JSON.parse(this.parentElement.getAttribute('data-share'))], 'status')" class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-xl bg-slate-900 hover:bg-slate-800 text-white"><?php echo e(__('messages.whatsapp_status')); ?></button>
            </div>
            <?php endif; ?>

            
            <div class="mt-4 flex flex-wrap items-baseline gap-3">
                <template x-if="selected">
                    <span class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-emerald-600" x-text="fmt(price)"></span>
                </template>
                <template x-if="compareAt && selected">
                    <span class="text-lg text-gray-400 line-through" x-text="fmt(compareAt)"></span>
                    <span class="px-2.5 py-0.5 bg-red-500 text-white text-xs font-bold rounded-md" x-text="'-' + Math.round((1 - price / compareAt) * 100) + '%'"></span>
                </template>
            </div>

            
            <template x-if="options.length > 1">
                <div class="mt-6">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider"><?php echo e(__('messages.variations')); ?></span>
                    <div class="mt-3 flex flex-col gap-2">
                        <template x-for="o in options" :key="o.id">
                            <button @click="select(o.id)" type="button"
                                :class="selectedId === o.id ? 'ring-2 ring-emerald-500 border-emerald-500 bg-emerald-50' : 'hover:border-gray-300'"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 border border-gray-200 rounded-xl bg-white transition-all cursor-pointer text-left">
                                <span class="text-sm font-semibold text-gray-900 min-w-0" x-text="o.display_name || o.name"></span>
                                <span class="flex items-center gap-3 shrink-0">
                                    <template x-if="o.stock < 1">
                                        <span class="text-xs font-semibold text-red-600"><?php echo e(__('messages.out_of_stock')); ?></span>
                                    </template>
                                    <template x-if="o.stock > 0 && packLabel(o)">
                                        <span class="text-[11px] font-medium text-gray-500 whitespace-nowrap" x-text="packLabel(o)"></span>
                                    </template>
                                    <span class="text-sm font-bold text-emerald-600" x-text="fmt(o.selling_price)"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            
            <?php if($item->description): ?>
                <div class="mt-6 text-gray-600 leading-relaxed text-sm lg:text-base">
                    <?php echo nl2br(e($item->description)); ?>

                </div>
            <?php endif; ?>

            <hr class="my-6 border-gray-100">

            
            <div class="flex items-center gap-2 mb-6">
                <template x-if="selected && selected.stock > 0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-50 text-green-700 rounded-lg text-sm font-semibold border border-green-200">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        In Stock
                        <template x-if="stockLine(selected)">
                            <span class="text-green-600 font-normal" x-text="'(' + stockLine(selected) + ')'"></span>
                        </template>
                    </span>
                </template>
                <template x-if="!selected || selected.stock < 1">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-700 rounded-lg text-sm font-semibold border border-red-200">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                        Out of Stock
                    </span>
                </template>
            </div>

                    
            <template x-if="selected && selected.stock > 0">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                    
                    <div class="flex items-center border border-gray-200 rounded-xl overflow-hidden">
                        <button @click="qty = Math.max(1, qty - 1)" class="w-12 h-12 flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                            <i data-lucide="minus" class="w-4 h-4"></i>
                        </button>
                        <input type="number" x-model.number="qty" min="1" :max="maxStock || 99999" class="w-16 h-12 text-center border-x border-gray-200 text-sm font-semibold focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button @click="incQty()" class="w-12 h-12 flex items-center justify-center text-gray-600 hover:bg-gray-50 transition-colors">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                        </button>
                    </div>

                    
                    <button @click="submit()" :disabled="adding"
                        class="flex-1 flex items-center justify-center gap-2 px-8 py-3.5 bg-emerald-500 hover:bg-emerald-600 disabled:bg-emerald-400 text-white font-bold rounded-xl shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 transition-all duration-300 text-base">
                        <template x-if="!adding && !added">
                             <span class="flex items-center gap-2"><i data-lucide="shopping-cart" class="w-5 h-5"></i> <?php echo e(__('messages.add_to_cart')); ?></span>
                        </template>
                        <template x-if="adding">
                            <span><?php echo e(__('messages.adding')); ?></span>
                        </template>
                        <template x-if="added">
                            <span class="flex items-center gap-2"><i data-lucide="check" class="w-5 h-5"></i> <?php echo e(__('messages.added')); ?></span>
                        </template>
                    </button>

                    <template x-if="message">
                        <p class="text-xs font-medium sm:ml-2" :class="success ? 'text-green-600' : 'text-red-600'" x-text="message"></p>
                    </template>
                </div>
            </template>
            <template x-if="!selected || selected.stock < 1">
                <button disabled class="w-full flex items-center justify-center gap-2 px-8 py-3.5 bg-gray-200 text-gray-500 font-bold rounded-xl cursor-not-allowed text-base mt-2">
                    <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                    <?php echo e(__('messages.out_of_stock')); ?>

                </button>
            </template>

            <hr class="my-8 border-gray-100">

            
            <div x-data="{ open: true }" class="border border-gray-200 rounded-xl overflow-hidden">
                <button @click="open = !open" class="w-full flex items-center justify-between px-5 py-4 bg-gray-50 hover:bg-gray-100 transition-colors">
                    <span class="font-semibold text-gray-900 text-sm"><?php echo e(__('messages.product_details')); ?></span>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-gray-500 transition-transform" :class="open && 'rotate-180'"></i>
                </button>
                <div x-show="open" x-cloak x-collapse>
                    <div class="px-5 py-4">
                        <dl class="space-y-3">
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-sm text-gray-500 shrink-0"><?php echo e(__('messages.item_id')); ?></dt>
                                <dd class="text-sm text-gray-900 font-medium text-right"><?php echo e($item->pos_item_id); ?></dd>
                            </div>

                            <?php if($item->barcodes && $item->barcodes->count()): ?>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-gray-500 shrink-0"><?php echo e(Str::plural('Barcode', $item->barcodes->count())); ?></dt>
                                    <dd class="text-sm text-gray-900 font-medium text-right">
                                        <?php $__currentLoopData = $item->barcodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $barcode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="inline-block px-2 py-0.5 bg-gray-100 rounded text-xs font-mono mb-1"><?php echo e($barcode->barcode_value); ?></span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </dd>
                                </div>
                            <?php endif; ?>

                            <?php if($item->category): ?>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-gray-500 shrink-0"><?php echo e(__('messages.category')); ?></dt>
                                    <dd class="text-sm text-gray-900 font-medium text-right">
                                        <a href="<?php echo e(route('shop.index', ['category' => $item->category->slug])); ?>" class="text-emerald-600 hover:text-emerald-700 transition-colors"><?php echo e($item->category->name); ?></a>
                                    </dd>
                                </div>
                            <?php endif; ?>

                            <?php if($item->last_modified): ?>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-gray-500 shrink-0"><?php echo e(__('messages.last_updated')); ?></dt>
                                    <dd class="text-sm text-gray-900 font-medium text-right"><?php echo e($item->last_modified->format('M d, Y')); ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>





<?php if($variations->count()): ?>
<section class="bg-gray-50 py-16 lg:py-20 border-t border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <span class="inline-block text-emerald-600 font-semibold text-sm uppercase tracking-widest mb-3"><?php echo e(__('messages.you_may_also_like')); ?></span>
            <h2 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900" style="font-family:'Poppins',sans-serif;"><?php echo e(__('messages.related_products')); ?></h2>
            <div class="mt-4 flex items-center justify-center gap-2">
                <span class="w-12 h-1 bg-emerald-400 rounded-full"></span>
                <span class="w-2 h-2 bg-emerald-400 rounded-full"></span>
                <span class="w-12 h-1 bg-emerald-400 rounded-full"></span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 lg:gap-6">
            <?php $__currentLoopData = $variations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $variation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($variation->id !== $item->id): ?>
                    <?php echo $__env->make('components.product-card', ['item' => $variation], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/shop/show.blade.php ENDPATH**/ ?>