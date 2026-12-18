@extends('layouts.admin')

@section('title', 'Authenticator')
@section('header', 'Authenticator App')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="px-4 sm:px-6 py-5 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-900" style="font-family:'Poppins',sans-serif;">Two-factor for superadmin deletes</h3>
            <p class="text-sm text-gray-500 mt-1">
                Deleting another superadmin always needs a one-time code. Enable an authenticator app for offline codes, or use email codes when needed.
            </p>
        </div>

        <div class="p-4 sm:p-6 space-y-6">
            @if($enabled)
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
                    Authenticator is <strong>enabled</strong>. Use your app code (or an email code) when deleting a superadmin.
                </div>

                <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="space-y-4">
                    @csrf
                    <h4 class="text-base font-semibold text-gray-900">Disable authenticator</h4>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Your password</label>
                        <input type="password" name="current_password" required autocomplete="current-password"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                        @error('current_password')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Authenticator code</label>
                        <input type="text" name="otp" required inputmode="numeric" autocomplete="one-time-code"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"
                            placeholder="6-digit code">
                        @error('otp')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-red-500 hover:bg-red-600 rounded-xl">
                        Disable authenticator
                    </button>
                </form>
            @elseif($qrDataUri)
                <div class="space-y-4">
                    <p class="text-sm text-gray-600">Scan this QR code with Google Authenticator, Authy, or a similar app, then enter the code it shows.</p>
                    <div class="flex flex-col sm:flex-row gap-6 items-start">
                        <img src="{{ $qrDataUri }}" alt="Authenticator QR code" class="w-48 h-48 rounded-xl border border-gray-200 bg-white p-2">
                        <div class="space-y-3 flex-1">
                            <div>
                                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">Manual entry key</p>
                                <code class="block text-sm break-all bg-gray-50 border border-gray-200 rounded-xl px-3 py-2">{{ $manualSecret }}</code>
                            </div>
                            <form method="POST" action="{{ route('admin.two-factor.confirm') }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirm with a code</label>
                                    <input type="text" name="otp" required inputmode="numeric" autocomplete="one-time-code" value="{{ old('otp') }}"
                                        class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"
                                        placeholder="6-digit code">
                                    @error('otp')
                                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">
                                    Confirm and enable
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('admin.two-factor.start') }}" class="space-y-4">
                    @csrf
                    <p class="text-sm text-gray-600">
                        Without an authenticator app, deletes still work with a one-time code emailed to you. Enabling an app is stronger if your email is compromised.
                    </p>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Your password</label>
                        <input type="password" name="current_password" required autocomplete="current-password"
                            class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                        @error('current_password')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="px-4 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">
                        Set up authenticator app
                    </button>
                </form>
            @endif

            <div class="pt-4 border-t border-gray-100">
                <a href="{{ route('admin.profile') }}" class="text-sm font-medium text-emerald-600 hover:text-emerald-700">← Back to profile</a>
            </div>
        </div>
    </div>
</div>
@endsection
