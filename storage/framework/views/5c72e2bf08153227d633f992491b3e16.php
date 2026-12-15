<article x-data="{ open: false }" <?php echo e($attributes->class('border-b border-gray-100 last:border-b-0')); ?>>
    <div class="px-4 py-3">
        <div class="flex items-start gap-3">
            <?php if(isset($leading)): ?>
                <div class="pt-1 shrink-0"><?php echo e($leading); ?></div>
            <?php endif; ?>
            <button type="button" class="flex-1 min-w-0 text-left" @click="open = !open" :aria-expanded="open.toString()">
                <?php echo e($summary); ?>

                <span class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                    <span x-text="open ? 'Hide details' : 'Show details'"></span>
                    <span class="inline-flex" :style="open ? 'transform: rotate(180deg)' : ''">
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </span>
                </span>
            </button>
        </div>
        <div x-show="open" x-cloak class="mt-3 space-y-2 text-sm text-gray-600">
            <?php echo e($details); ?>

        </div>
    </div>
</article>
<?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/components/admin-mobile-row.blade.php ENDPATH**/ ?>