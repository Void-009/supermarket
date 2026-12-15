{{-- One-time permission so the phone can sound when an order changes,
     even after the browser is closed. Hidden once this device is subscribed. --}}
<div x-data="pushNotifyBtn()" x-init="init()" x-show="!checking && !subscribed" x-cloak
    class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 sm:p-5 mb-6">
    <p class="text-sm font-semibold text-emerald-900">Hear order updates on this phone</p>
    <p class="text-sm text-emerald-800 mt-1">Turn this on once. Your phone will sound when the order is being prepared, on the way, or delivered, even if you have closed the browser.</p>
    <button type="button" @click="togglePushNotifications()"
        class="mt-3 inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-colors">
        Turn on order alerts
    </button>
</div>
