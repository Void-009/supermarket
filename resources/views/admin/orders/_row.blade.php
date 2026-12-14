@php
    $statusColors = [
        'new' => 'bg-blue-50 text-blue-700 border-blue-200',
        'processing' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
        'paid' => 'bg-green-50 text-green-700 border-green-200',
        'shipped' => 'bg-purple-50 text-purple-700 border-purple-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'cancelled' => 'bg-red-50 text-red-700 border-red-200',
    ];
    $colorClass = $statusColors[$order->status] ?? 'bg-gray-50 text-gray-700 border-gray-200';

    // Row-level shortcut so staff can answer a customer without opening the order first.
    $rowWa = \App\Services\WhatsappService::link(
        $order->customer_phone,
        \App\Services\WhatsappService::orderMessage($order, auth()->user()?->name)
    );
@endphp

<tr data-order-id="{{ $order->id }}" class="hover:bg-gray-50/50 transition-colors">
    <td class="px-2.5 py-4 w-10">
        <input type="checkbox" :value="{{ $order->id }}" x-model="selectedIds" @change="syncAllSelected()" class="order-select w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
    </td>
    <td class="px-2.5 py-4 font-semibold text-gray-900 whitespace-nowrap">#{{ $order->id }}</td>
    <td class="px-2.5 py-4 text-gray-700 max-w-[140px] break-words">{{ $order->customer_name ?? 'N/A' }}</td>
    <td class="px-2.5 py-4 text-gray-500 max-w-[120px] break-words">{{ $order->customer_phone ?? 'N/A' }}</td>
    <td class="px-2.5 py-4 text-gray-500 whitespace-nowrap">{{ $order->items->count() }}</td>
    <td class="px-2.5 py-4 font-medium text-gray-900 whitespace-nowrap">₦{{ number_format($order->total_amount, 2) }}</td>
    <td class="px-2.5 py-4 whitespace-nowrap">
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border {{ $colorClass }}">
            {{ ucfirst($order->status) }}
        </span>
    </td>
    <td class="px-2.5 py-4 text-gray-600 max-w-[140px] break-words">
        <div>{{ $order->processor?->name ?? '—' }}</div>
        @if($order->processed_at)
            <div class="text-[11px] text-gray-400 whitespace-nowrap">{{ $order->processed_at->format('M d, Y g:i A') }}</div>
        @endif
    </td>
    <td class="px-2.5 py-4 text-gray-500 whitespace-nowrap">
        <div>{{ $order->created_at->format('M d, Y') }}</div>
        <div class="text-[11px] text-gray-400">{{ $order->created_at->format('g:i A') }}</div>
    </td>
    <td class="px-2.5 py-4 text-center whitespace-nowrap">
        <div class="inline-flex items-center gap-1.5">
            @if($rowWa)
            <a href="{{ $rowWa }}" target="_blank" rel="noopener noreferrer" title="Chat on WhatsApp"
                class="inline-flex items-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg transition-colors shadow-sm">
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                WhatsApp
            </a>
            @endif
            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center gap-1 px-2 py-1.5 text-[11px] font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors border border-emerald-200">
                <i data-lucide="eye" class="w-3 h-3"></i> View
            </a>
        </div>
    </td>
</tr>
