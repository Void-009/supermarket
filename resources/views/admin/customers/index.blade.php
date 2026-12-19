@extends('layouts.admin')

@section('title', 'Customers')
@section('header', 'Customers')

@section('content')
<div x-data="customerBulkManager()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">Customer accounts</h2>
            <p class="text-sm text-gray-500 mt-1">Review shopper signups, including unverified accounts.</p>
        </div>
        @if($counts['purgeable'] > 0)
        <form method="POST" action="{{ route('admin.customers.purge-unverified') }}" onsubmit="return confirm('Delete {{ $counts['purgeable'] }} unverified customer account(s) with no orders? This cannot be undone.')">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 bg-red-500 text-white text-sm font-semibold rounded-xl hover:bg-red-600 transition-colors shadow-sm">
                <i data-lucide="trash-2" class="w-4 h-4"></i> Delete unverified spam
            </button>
        </form>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <a href="{{ route('admin.customers.index') }}" class="bg-white rounded-xl border {{ $status === '' ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-gray-100' }} px-4 py-3">
            <p class="text-xs text-gray-500">All customers</p>
            <p class="text-xl font-bold text-gray-900">{{ number_format($counts['all']) }}</p>
        </a>
        <a href="{{ route('admin.customers.index', ['status' => 'unverified']) }}" class="bg-white rounded-xl border {{ $status === 'unverified' ? 'border-amber-300 ring-2 ring-amber-100' : 'border-gray-100' }} px-4 py-3">
            <p class="text-xs text-gray-500">Unverified</p>
            <p class="text-xl font-bold text-amber-700">{{ number_format($counts['unverified']) }}</p>
        </a>
        <a href="{{ route('admin.customers.index', ['status' => 'verified']) }}" class="bg-white rounded-xl border {{ $status === 'verified' ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-gray-100' }} px-4 py-3">
            <p class="text-xs text-gray-500">Verified</p>
            <p class="text-xl font-bold text-emerald-700">{{ number_format($counts['verified']) }}</p>
        </a>
        <div class="bg-white rounded-xl border border-gray-100 px-4 py-3">
            <p class="text-xs text-gray-500">Safe to purge</p>
            <p class="text-xl font-bold text-red-600">{{ number_format($counts['purgeable']) }}</p>
        </div>
    </div>

    @include('components.admin-search-filter')

    <div x-show="selectedIds.length > 0" x-cloak x-transition
         class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <span class="text-sm font-semibold text-emerald-700" x-text="selectedIds.length + ' customer(s) selected'"></span>
        <div class="flex flex-wrap items-center gap-2">
            <button @click="bulkAction('deactivate')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-700 bg-amber-100 hover:bg-amber-200 rounded-lg">Deactivate</button>
            <button @click="bulkAction('delete')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-red-700 bg-red-100 hover:bg-red-200 rounded-lg">Delete</button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event)" :checked="allSelected" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                        </th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Customer</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 hidden md:table-cell">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Joined</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500">Verified</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 hidden lg:table-cell">Orders</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($customers as $customer)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-4 py-3 w-10">
                            <input type="checkbox" :value="{{ $customer->id }}" x-model="selectedIds" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $customer->name }}</div>
                            <div class="text-xs text-gray-500 md:hidden break-all">{{ $customer->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-gray-600 hidden md:table-cell break-all">{{ $customer->email }}</td>
                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $customer->created_at?->format('d M Y H:i') }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($customer->email_verified_at)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Yes</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">No</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center hidden lg:table-cell">{{ number_format($customer->orders_count) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($customer->is_active)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($customer->is_active)
                            <form method="POST" action="{{ route('admin.customers.deactivate', $customer) }}" class="inline" onsubmit="return confirm('Deactivate {{ $customer->name }}?')">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-amber-700 hover:underline">Deactivate</button>
                            </form>
                            @endif
                            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" class="inline ml-2" onsubmit="return confirm('Delete {{ $customer->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-red-700 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <i data-lucide="users" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                            <p class="text-sm text-gray-500">No customers found.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
        <div class="border-t border-gray-100 px-6 py-4">
            {{ $customers->links('components.pagination') }}
        </div>
        @endif
    </div>
</div>

<script>
function customerBulkManager() {
    return {
        selectedIds: [],
        allSelected: false,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,
        toggleAll(e) {
            if (e.target.checked) {
                this.selectedIds = @js($customers->pluck('id')->toArray());
                this.allSelected = true;
            } else {
                this.selectedIds = [];
                this.allSelected = false;
            }
        },
        async bulkAction(action) {
            const msg = action === 'delete'
                ? 'Delete selected customers with no orders? Accounts that already have orders will be deactivated instead.'
                : 'Deactivate selected customers?';
            if (!confirm(msg)) return;

            try {
                const res = await fetch('{{ route("admin.customers.bulk") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ action, ids: this.selectedIds }),
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'An error occurred.');
                }
            } catch (e) {
                alert('An error occurred. Please try again.');
            }
        },
    };
}
</script>
@endsection
