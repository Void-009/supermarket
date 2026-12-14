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
@forelse($recentOrders as $order)
    @php($colorClass = $statusColors[$order->status] ?? 'bg-gray-50 text-gray-700 border-gray-200')
    {{-- Phone: identity, amount, and status stay visible. Date and the order link open on tap. --}}
    <article x-data="{ open: false }">
        <button type="button"
            class="w-full px-4 py-3 text-left"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-controls="recent-order-details-{{ $order->id }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900">#{{ $order->id }}</p>
                    <p class="text-sm text-gray-600 truncate">{{ $order->customer_name ?? 'N/A' }}</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-sm font-semibold text-gray-900 tabular-nums">₦{{ number_format($order->total_amount, 2) }}</p>
                    <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $colorClass }}">
                        {{ ucfirst($order->status) }}
                    </span>
                </div>
            </div>
            <span class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                <span x-text="open ? 'Hide details' : 'Show details'"></span>
                <span class="inline-flex" :style="open ? 'transform: rotate(180deg)' : ''">
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                </span>
            </span>
        </button>
        <div id="recent-order-details-{{ $order->id }}" x-show="open" x-cloak class="px-4 pb-3 space-y-2">
            <p class="text-xs text-gray-500">
                {{ $order->created_at->format('M d, Y') }}
                <span class="text-gray-400">{{ $order->created_at->format('g:i A') }}</span>
            </p>
            @if($order->processed_at)
                <p class="text-xs text-gray-400">Processed {{ $order->processed_at->format('M d, g:i A') }}</p>
            @endif
            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center justify-center gap-1.5 min-h-[2.5rem] px-3 py-2 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors border border-emerald-200">
                <i data-lucide="eye" class="w-3.5 h-3.5"></i> View order
            </a>
        </div>
    </article>
@empty
    <div id="recent-orders-empty" class="px-4 py-12 text-center">
        <i data-lucide="inbox" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
        <p class="text-sm text-gray-500">No orders yet.</p>
    </div>
@endforelse
</div>

<div class="hidden md:block overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100">
                <th class="text-left px-4 lg:px-6 py-3 font-medium text-gray-500">Order ID</th>
                <th class="text-left px-4 lg:px-6 py-3 font-medium text-gray-500">Customer</th>
                <th class="text-left px-4 lg:px-6 py-3 font-medium text-gray-500">Amount</th>
                <th class="text-left px-4 lg:px-6 py-3 font-medium text-gray-500">Status</th>
                <th class="text-left px-4 lg:px-6 py-3 font-medium text-gray-500">Date &amp; Time</th>
                <th class="text-right px-4 lg:px-6 py-3 font-medium text-gray-500">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($recentOrders as $order)
                @php($colorClass = $statusColors[$order->status] ?? 'bg-gray-50 text-gray-700 border-gray-200')
                <tr data-order-id="{{ $order->id }}" class="hover:bg-gray-50/50 transition-colors">
                    <td class="px-4 lg:px-6 py-4 font-medium text-gray-900 whitespace-nowrap">#{{ $order->id }}</td>
                    <td class="px-4 lg:px-6 py-4 text-gray-700 max-w-[10rem] lg:max-w-[14rem] break-words">{{ $order->customer_name ?? 'N/A' }}</td>
                    <td class="px-4 lg:px-6 py-4 font-medium text-gray-900 whitespace-nowrap">₦{{ number_format($order->total_amount, 2) }}</td>
                    <td class="px-4 lg:px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $colorClass }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </td>
                    <td class="px-4 lg:px-6 py-4 text-gray-500 whitespace-nowrap">
                        <div>{{ $order->created_at->format('M d, Y') }}</div>
                        <div class="text-[11px] text-gray-400">{{ $order->created_at->format('g:i A') }}</div>
                        @if($order->processed_at)
                            <div class="text-[11px] text-gray-400">Processed {{ $order->processed_at->format('M d, g:i A') }}</div>
                        @endif
                    </td>
                    <td class="px-4 lg:px-6 py-4 text-right whitespace-nowrap">
                        <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors border border-emerald-200">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> View
                        </a>
                    </td>
                </tr>
            @empty
                <tr id="recent-orders-empty-desktop">
                    <td colspan="6" class="px-6 py-12 text-center">
                        <i data-lucide="inbox" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                        <p class="text-sm text-gray-500">No orders yet.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
