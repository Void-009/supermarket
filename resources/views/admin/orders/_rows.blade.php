@php
    $statusColors = [
        'new' => 'bg-blue-50 text-blue-700 border-blue-200',
        'processing' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
        'paid' => 'bg-green-50 text-green-700 border-green-200',
        'shipped' => 'bg-purple-50 text-purple-700 border-purple-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'cancelled' => 'bg-red-50 text-red-700 border-red-200',
    ];
@endphp

<div class="md:hidden divide-y divide-gray-100">
    @forelse($orders as $order)
        @php
            $colorClass = $statusColors[$order->status] ?? 'bg-gray-50 text-gray-700 border-gray-200';
            $rowWa = \App\Services\WhatsappService::link(
                $order->customer_phone,
                \App\Services\WhatsappService::orderMessage($order, auth()->user()?->name)
            );
        @endphp
        <x-admin-mobile-row>
            <x-slot:leading>
                <input type="checkbox" :value="{{ $order->id }}" x-model="selectedIds" @change="syncAllSelected()" class="order-select w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
            </x-slot:leading>
            <x-slot:summary>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">#{{ $order->id }}</p>
                        <p class="text-sm text-gray-600 truncate">{{ $order->customer_name ?? 'N/A' }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-sm font-semibold text-gray-900 tabular-nums">₦{{ number_format($order->total_amount, 2) }}</p>
                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $colorClass }}">{{ ucfirst($order->status) }}</span>
                    </div>
                </div>
            </x-slot:summary>
            <x-slot:details>
                <p>Phone: <span class="text-gray-900">{{ $order->customer_phone ?? 'N/A' }}</span></p>
                <p>Items: <span class="text-gray-900">{{ $order->items->count() }}</span></p>
                <p>Placed: <span class="text-gray-900">{{ $order->created_at->format('M d, Y g:i A') }}</span></p>
                <p>Processed by: <span class="text-gray-900">{{ $order->processor?->name ?? '—' }}</span>
                    @if($order->processed_at)
                        <span class="block text-xs text-gray-400">{{ $order->processed_at->format('M d, Y g:i A') }}</span>
                    @endif
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    @if($rowWa)
                    <a href="{{ $rowWa }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 min-h-[2.5rem] px-3 py-2 text-xs font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg">WhatsApp</a>
                    @endif
                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 min-h-[2.5rem] px-3 py-2 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-200">View order</a>
                </div>
            </x-slot:details>
        </x-admin-mobile-row>
    @empty
        <div id="orders-empty" class="px-4 py-12 text-center">
            <i data-lucide="receipt" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
            <p class="text-sm text-gray-500">No orders found.</p>
        </div>
    @endforelse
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
            @forelse($orders as $order)
                @include('admin.orders._row', ['order' => $order])
            @empty
                <tr id="orders-empty-desktop">
                    <td colspan="10" class="px-6 py-12 text-center">
                        <i data-lucide="receipt" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                        <p class="text-sm text-gray-500">No orders found.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
