<?php
    $statusColors = [
        'new' => 'bg-blue-50 text-blue-700 border-blue-200',
        'processing' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
        'paid' => 'bg-green-50 text-green-700 border-green-200',
        'shipped' => 'bg-purple-50 text-purple-700 border-purple-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'cancelled' => 'bg-red-50 text-red-700 border-red-200',
    ];
?>

<div class="md:hidden divide-y divide-gray-100">
    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php
            $colorClass = $statusColors[$order->status] ?? 'bg-gray-50 text-gray-700 border-gray-200';
            $rowWa = \App\Services\WhatsappService::link(
                $order->customer_phone,
                \App\Services\WhatsappService::orderMessage($order, auth()->user()?->name)
            );
        ?>
        <?php if (isset($component)) { $__componentOriginalc029f6adbe1a3aef2cebd7d88c973ebf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc029f6adbe1a3aef2cebd7d88c973ebf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.admin-mobile-row','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('admin-mobile-row'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
             <?php $__env->slot('leading', null, []); ?> 
                <input type="checkbox" :value="<?php echo e($order->id); ?>" x-model="selectedIds" @change="syncAllSelected()" class="order-select w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
             <?php $__env->endSlot(); ?>
             <?php $__env->slot('summary', null, []); ?> 
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">#<?php echo e($order->id); ?></p>
                        <p class="text-sm text-gray-600 truncate"><?php echo e($order->customer_name ?? 'N/A'); ?></p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-sm font-semibold text-gray-900 tabular-nums">₦<?php echo e(number_format($order->total_amount, 2)); ?></p>
                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-medium border <?php echo e($colorClass); ?>"><?php echo e(ucfirst($order->status)); ?></span>
                    </div>
                </div>
             <?php $__env->endSlot(); ?>
             <?php $__env->slot('details', null, []); ?> 
                <p>Phone: <span class="text-gray-900"><?php echo e($order->customer_phone ?? 'N/A'); ?></span></p>
                <p>Items: <span class="text-gray-900"><?php echo e($order->items->count()); ?></span></p>
                <p>Placed: <span class="text-gray-900"><?php echo e($order->created_at->format('M d, Y g:i A')); ?></span></p>
                <p>Processed by: <span class="text-gray-900"><?php echo e($order->processor?->name ?? '—'); ?></span>
                    <?php if($order->processed_at): ?>
                        <span class="block text-xs text-gray-400"><?php echo e($order->processed_at->format('M d, Y g:i A')); ?></span>
                    <?php endif; ?>
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <?php if($rowWa): ?>
                    <a href="<?php echo e($rowWa); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 min-h-[2.5rem] px-3 py-2 text-xs font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg">WhatsApp</a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="inline-flex items-center gap-1 min-h-[2.5rem] px-3 py-2 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-200">View order</a>
                </div>
             <?php $__env->endSlot(); ?>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc029f6adbe1a3aef2cebd7d88c973ebf)): ?>
<?php $attributes = $__attributesOriginalc029f6adbe1a3aef2cebd7d88c973ebf; ?>
<?php unset($__attributesOriginalc029f6adbe1a3aef2cebd7d88c973ebf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc029f6adbe1a3aef2cebd7d88c973ebf)): ?>
<?php $component = $__componentOriginalc029f6adbe1a3aef2cebd7d88c973ebf; ?>
<?php unset($__componentOriginalc029f6adbe1a3aef2cebd7d88c973ebf); ?>
<?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div id="orders-empty" class="px-4 py-12 text-center">
            <i data-lucide="receipt" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
            <p class="text-sm text-gray-500">No orders found.</p>
        </div>
    <?php endif; ?>
</div>

<div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100">
                <th class="px-2.5 py-3 w-10">
                    <input type="checkbox" @change="toggleAll($event)" :checked="allSelected" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                </th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Order</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Customer</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Phone</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Items</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Total</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Status</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Processed By / Time</th>
                <th class="px-2.5 py-3 text-left font-medium text-gray-500">Date &amp; Time</th>
                <th class="px-2.5 py-3 text-center font-medium text-gray-500">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php echo $__env->make('admin.orders._row', ['order' => $order], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr id="orders-empty-desktop">
                    <td colspan="10" class="px-6 py-12 text-center">
                        <i data-lucide="receipt" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                        <p class="text-sm text-gray-500">No orders found.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/admin/orders/_rows.blade.php ENDPATH**/ ?>