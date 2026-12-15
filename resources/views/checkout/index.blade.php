@extends('layouts.main')
@section('title', __('messages.checkout'))

@section('content')

<noscript>
    <style>[x-cloak] { display: block !important; }</style>
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:16px;margin-bottom:24px;color:#991b1b;font-size:14px;">
        JavaScript is disabled in your browser. The checkout form will still work, but some features may be limited. Please enable JavaScript for the best experience.
    </div>
</noscript>

@if(session('error'))
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:16px;margin-bottom:24px;color:#991b1b;font-size:14px;">
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:16px;margin-bottom:24px;color:#991b1b;font-size:14px;">
        <strong>Please fix the following errors:</strong>
        <ul style="margin-top:8px;margin-left:20px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

    <div class="checkout-fit-root max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 lg:py-12">
    {{-- Page Header --}}
    <div class="hidden lg:block mb-2 lg:mb-8">
        <nav class="hidden lg:flex items-center gap-2 text-sm text-gray-500 mb-0 lg:mb-4">
            <a href="{{ route('home') }}" class="hover:text-emerald-600 transition-colors">{{ __('messages.home') }}</a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            <a href="{{ route('cart.index') }}" class="hover:text-emerald-600 transition-colors">{{ __('messages.cart') }}</a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            <span class="text-gray-900 font-medium">{{ __('messages.checkout') }}</span>
        </nav>
        <h1 class="hidden lg:block text-lg lg:text-4xl font-extrabold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.checkout') }}</h1>
    </div>

    {{-- Progress Steps (Desktop) --}}
    <div class="hidden lg:flex items-center justify-center mb-6 sm:mb-10 max-w-lg mx-auto px-4">
        <div class="flex items-center w-full">
            <div class="flex flex-col items-center flex-1">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-green-500 text-white flex items-center justify-center text-xs sm:text-sm font-bold shadow-sm">
                    <i data-lucide="check" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                </div>
                <span class="text-[10px] sm:text-xs font-semibold text-green-600 mt-1.5 sm:mt-2">{{ __('messages.cart') }}</span>
            </div>
            <div class="flex-1 h-0.5 bg-emerald-500 -mx-1 sm:-mx-2"></div>
            <div class="flex flex-col items-center flex-1">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs sm:text-sm font-bold shadow-sm">2</div>
                <span class="text-[10px] sm:text-xs font-semibold text-emerald-600 mt-1.5 sm:mt-2">{{ __('messages.checkout') }}</span>
            </div>
            <div class="flex-1 h-0.5 bg-gray-200 -mx-1 sm:-mx-2"></div>
            <div class="flex flex-col items-center flex-1">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center text-xs sm:text-sm font-bold">3</div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-400 mt-1.5 sm:mt-2">{{ __('messages.confirm') }}</span>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('error'))
        @include('components.alert', ['type' => 'error', 'message' => session('error')])
    @endif

    @if($cartItems->isEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="w-20 h-20 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-6">
                <i data-lucide="shopping-cart" class="w-10 h-10 text-gray-300"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2" style="font-family:'Poppins',sans-serif;">{{ __('messages.cart_empty') }}</h2>
            <p class="text-gray-500 mb-6">{{ __('messages.add_items_before_checkout') }}</p>
            <a href="{{ route('shop.index') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl transition-colors">
                <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                {{ __('messages.browse_shop') }}
            </a>
        </div>
    @else

        <form action="{{ route('checkout.place') }}" method="POST" enctype="multipart/form-data" x-data="checkoutPage()" @submit.prevent="submitOrder" @input="onFormInput($event)" @change="onFormChange($event)" @focusout="onFormFocusOut($event)" novalidate class="checkout-form flex flex-col lg:flex-row gap-2 lg:gap-8">
            @csrf

            {{-- Left: Checkout Form. One page on every screen size. --}}
            <div class="checkout-fields flex-1 min-h-0 lg:w-[60%]">

                <div class="space-y-1.5 lg:space-y-6">

                {{-- Contact Information --}}
                <div>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-3 lg:p-6">
                    <button type="button" class="checkout-contact-toggle flex items-center gap-2 w-full text-left" x-show="deliveryMethod === 'delivery'" x-cloak @click="contactOpen = !contactOpen" :aria-expanded="contactOpen">
                        <span class="min-w-0 flex-1">
                            <span class="block text-[13px] font-semibold text-gray-900 truncate" x-text="contactTitle"></span>
                            <span class="block text-[11px] text-gray-500 truncate" x-show="contactLine && (contactOpen || !contactFieldError)" x-text="contactLine"></span>
                            <span class="block text-[11px] text-red-500 truncate" x-show="!contactOpen && contactFieldError" x-cloak x-text="contactFieldError"></span>
                        </span>
                        <svg class="w-4 h-4 text-gray-500 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" :style="contactOpen ? 'transform: rotate(180deg)' : ''"><path d="M5.4 7.5a1 1 0 0 1 1.4 0L10 10.7l3.2-3.2a1 1 0 1 1 1.4 1.4l-3.9 3.9a1 1 0 0 1-1.4 0l-3.9-3.9a1 1 0 0 1 0-1.4z"/></svg>
                    </button>
                    <div class="hidden lg:flex items-center gap-3 mb-2 lg:mb-6">
                        <div class="hidden lg:flex w-8 h-8 bg-emerald-100 rounded-lg items-center justify-center">
                            <i data-lucide="user" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <h2 class="hidden lg:block text-sm lg:text-lg font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.contact_info') }}</h2>
                    </div>

                    <div class="checkout-contact-body" x-show="contactOpen || deliveryMethod !== 'delivery'">
                    <div class="grid grid-cols-2 gap-2 lg:gap-5" :class="deliveryMethod === 'delivery' && contactOpen ? 'mt-2' : ''">
                        <div>
                            <label for="customer_name" class="block text-xs lg:text-sm font-semibold text-gray-700 mb-1">{{ __('messages.full_name') }} <span class="text-red-500">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $user?->name ?? '') }}" required class="w-full px-3 py-2 lg:px-4 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" placeholder="e.g. Amina Bello" x-ref="customerName" :class="fieldErrors.customer_name ? 'border-red-400 ring-2 ring-red-400' : ''">
                            @error('customer_name')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                            <p x-show="fieldErrors.customer_name" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.customer_name"></p>
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs lg:text-sm font-semibold text-gray-700 mb-1">{{ __('messages.phone_number') }} <span class="text-red-500">*</span></label>
                            <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $user?->phone ?? '') }}" required class="w-full px-3 py-2 lg:px-4 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" placeholder="e.g. 0801 234 5678" x-ref="customerPhone" :class="fieldErrors.customer_phone ? 'border-red-400 ring-2 ring-red-400' : ''">
                            @error('customer_phone')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                            <p x-show="fieldErrors.customer_phone" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.customer_phone"></p>
                        </div>
                        <div class="checkout-span col-span-2">
                            <label for="customer_email" class="block text-xs lg:text-sm font-semibold text-gray-700 mb-1">{{ __('messages.email') }} <span class="text-gray-400 font-normal">{{ __('messages.optional') }}</span></label>
                            <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email', $user?->email ?? '') }}" class="w-full px-3 py-2 lg:px-4 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" placeholder="e.g. amina@example.com" x-ref="customerEmail" :class="fieldErrors.customer_email ? 'border-red-400 ring-2 ring-red-400' : ''">
                            @error('customer_email')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                            <p x-show="fieldErrors.customer_email" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.customer_email"></p>
                        </div>
                    </div>

                    @if($user)
                    <div class="mt-1 lg:mt-4 flex items-center lg:items-start gap-2 p-0 lg:p-3 bg-transparent lg:bg-gray-50 border-0 lg:border lg:border-gray-200 rounded-xl">
                        <input type="hidden" name="save_account_details" value="0">
                        <input type="checkbox" id="save_account_details" name="save_account_details" value="1"
                               @checked(old('save_account_details', '1') == '1')
                               class="mt-0.5 w-4 h-4 rounded border-gray-300 text-emerald-500 focus:ring-emerald-500">
                        <label for="save_account_details" class="text-xs leading-relaxed cursor-pointer select-none">
                            <span class="block font-semibold text-gray-800">{{ __('messages.save_details_to_account') }}</span>
                            <span class="hidden lg:block text-gray-500 mt-0.5">{{ __('messages.save_details_to_account_hint') }}</span>
                        </label>
                    </div>
                    @endif
                    </div>
                </div>
                </div>

                {{-- Delivery Method + Order Notes --}}
                <div class="space-y-1.5 lg:space-y-6">
                {{-- Delivery Method --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-3 lg:p-6">
                    <div class="hidden lg:flex items-center gap-3 mb-2 lg:mb-6">
                        <div class="hidden lg:flex w-8 h-8 bg-emerald-100 rounded-lg items-center justify-center">
                            <i data-lucide="truck" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <h2 class="hidden lg:block text-sm lg:text-lg font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.delivery_method') }}</h2>
                    </div>

                    <div class="checkout-stack grid grid-cols-2 gap-2 lg:grid-cols-1 lg:gap-3" x-ref="delivery_method">
                        <label class="flex items-center gap-2 lg:gap-4 p-2 lg:p-4 border-2 rounded-xl cursor-pointer transition-all" :class="deliveryMethod === 'pickup' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="delivery_method" value="pickup" x-model="deliveryMethod" class="w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-500">
                            <div class="flex items-center gap-2 lg:gap-3 flex-1 min-w-0">
                                <i data-lucide="store" class="hidden lg:block w-5 h-5 text-emerald-600"></i>
                                <div class="min-w-0">
                                    <span class="font-semibold text-gray-900 text-[11px] lg:text-sm whitespace-nowrap">{{ __('messages.store_pickup') }}</span>
                                    <p class="hidden lg:block text-xs text-gray-500">{{ __('messages.store_pickup_desc') }}</p>
                                </div>
                            </div>
                            <span class="text-xs lg:text-sm font-bold text-green-600">FREE</span>
                        </label>

                        <label class="flex items-center gap-2 lg:gap-4 p-2 lg:p-4 border-2 rounded-xl cursor-pointer transition-all" :class="deliveryMethod === 'delivery' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="delivery_method" value="delivery" x-model="deliveryMethod" class="w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-500">
                            <div class="flex items-center gap-2 lg:gap-3 flex-1 min-w-0">
                                <i data-lucide="map-pin" class="hidden lg:block w-5 h-5 text-emerald-600"></i>
                                <div class="min-w-0">
                                    <span class="font-semibold text-gray-900 text-[11px] lg:text-sm whitespace-nowrap">{{ __('messages.home_delivery') }}</span>
                                    <p class="hidden lg:block text-xs text-gray-500">{{ __('messages.home_delivery_desc') }}</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    @error('delivery_method')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                    <p x-show="fieldErrors.delivery_method" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.delivery_method"></p>

                    {{-- Delivery Address --}}
                    <div x-show="deliveryMethod === 'delivery'" x-cloak class="mt-2 lg:mt-4 space-y-2 lg:space-y-3">

                        @if($deliverySettings['show_fee_selector'])
                        {{-- Delivery Location Selector (standard mode) --}}
                        <div>
                            <label for="delivery_location_id" class="block text-xs lg:text-sm font-semibold text-gray-700 mb-1">{{ __('messages.delivery_area') }} <span class="text-red-500">*</span></label>
                            @if($deliveryLocations->isEmpty())
                                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-xl text-sm text-yellow-700">
                                    {{ __('messages.no_delivery_locations') }}
                                </div>
                            @else
                                <select name="delivery_location_id" id="delivery_location_id" x-model="selectedLocationId" @change="onLocationChange()" :required="deliveryMethod === 'delivery'" :class="fieldErrors.delivery_location_id ? 'border-red-400 ring-2 ring-red-400' : ''" class="w-full px-3 py-2 lg:px-4 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all">
                                    <option value="">{{ __('messages.select_delivery_area') }}</option>
                                    @foreach($deliveryLocations as $loc)
                                        <option value="{{ $loc->id }}" data-cost="{{ $loc->cost }}">{{ $loc->name }} — ₦{{ number_format($loc->cost, 2) }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('delivery_location_id')
                                <p class="text-xs text-red-500 mt-1">{{ $message}}</p>
                            @enderror
                            <p x-show="fieldErrors.delivery_location_id" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.delivery_location_id"></p>
                        </div>
                        @else
                        {{-- Contact Agent Card (selector disabled mode) --}}
                        <div class="flex flex-wrap items-center gap-1.5 lg:block p-1.5 lg:p-4 bg-blue-50 lg:bg-gradient-to-br lg:from-blue-50 lg:to-indigo-50 border border-blue-200 rounded-lg lg:rounded-xl">
                            <div class="flex items-center lg:items-start gap-2 lg:gap-3 lg:mb-3 min-w-0 flex-1">
                                <div class="hidden lg:flex w-9 h-9 bg-blue-100 rounded-full items-center justify-center flex-shrink-0 mt-0.5">
                                    <i data-lucide="headphones" class="w-4.5 h-4.5 text-blue-600"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs lg:text-sm font-semibold text-blue-900">Delivery fee is confirmed by our agent.</p>
                                    <p class="hidden lg:block text-xs text-blue-600 mt-1 leading-snug">{{ $deliverySettings['contact_message'] }}</p>
                                </div>
                            </div>

                            @php
                                $contactPhones = $deliverySettings['contact_phones'] ?? [];
                                $contactWhatsapps = $deliverySettings['contact_whatsapps'] ?? [];
                            @endphp

                            @if(count($contactPhones) || count($contactWhatsapps))
                            <div class="flex flex-wrap gap-1 lg:gap-2 lg:mt-3 shrink-0" x-data="contactPopup()">
                                @if(count($contactWhatsapps))
                                @if(count($contactWhatsapps) === 1)
                                <a href="https://wa.me/{{ $contactWhatsapps[0] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                    Chat on WhatsApp
                                </a>
                                @else
                                <button type="button" @click="open('whatsapp')" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                    Chat on WhatsApp
                                </button>
                                @endif
                                @endif

                                @if(count($contactPhones))
                                @if(count($contactPhones) === 1)
                                <a href="tel:{{ $contactPhones[0] }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                                    <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                                    Call Us
                                </a>
                                <a href="sms:{{ $contactPhones[0] }}" class="hidden lg:inline-flex items-center gap-1.5 px-3 py-2 bg-gray-500 hover:bg-gray-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                                    <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
                                    Send SMS
                                </a>
                                @else
                                <button type="button" @click="open('call')" class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm cursor-pointer">
                                    <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                                    Call Us
                                </button>
                                <button type="button" @click="open('sms')" class="hidden lg:inline-flex items-center gap-1.5 px-3 py-2 bg-gray-500 hover:bg-gray-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm cursor-pointer">
                                    <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
                                    Send SMS
                                </button>
                                @endif
                                @endif

                            {{-- Contact numbers popup --}}
                            <div x-show="visible" x-cloak style="position:fixed; inset:0; z-index:2147483646;" class="flex items-end sm:items-center justify-center p-4">
                                <div class="absolute inset-0 bg-black/50" @click="close()"></div>
                                <div x-show="visible" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden">
                                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                                        <h3 class="text-sm font-bold text-gray-900" style="font-family:'Poppins',sans-serif;" x-text="title"></h3>
                                        <button type="button" @click="close()" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center transition-colors cursor-pointer" title="Cancel">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="p-3 max-h-[60vh] overflow-y-auto">
                                        <template x-for="(number, i) in numbers" :key="i">
                                            <a :href="link(number)" :target="type === 'whatsapp' ? '_blank' : '_self'" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-gray-50 transition-colors border-b border-gray-50 last:border-0">
                                                <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0" :class="type === 'whatsapp' ? 'bg-emerald-100 text-emerald-600' : type === 'sms' ? 'bg-gray-100 text-gray-600' : 'bg-blue-100 text-blue-600'">
                                                    <svg x-show="type === 'whatsapp'" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                                    <svg x-show="type === 'sms'" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                                    <svg x-show="type === 'call'" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                </span>
                                                <span class="text-sm font-semibold text-gray-800" x-text="number"></span>
                                            </a>
                                        </template>
                                        <template x-if="!numbers.length">
                                            <p class="text-sm text-gray-400 text-center py-6">No contact numbers available.</p>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            </div>
                            @endif
                        </div>
                        @endif

                        <div>
                            <label for="delivery_address" class="block text-[11px] lg:text-sm font-semibold text-gray-700 mb-0.5 lg:mb-1">{{ __('messages.street_address') }} <span class="text-red-500">*</span></label>
                            <textarea id="delivery_address" name="delivery_address" rows="1" class="w-full px-3 py-2 lg:px-4 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all resize-none" placeholder="{{ __('messages.street_address_placeholder') }}" x-ref="deliveryAddress" :class="fieldErrors.delivery_address ? 'border-red-400 ring-2 ring-red-400' : ''">{{ old('delivery_address', $user?->address ?? '') }}</textarea>
                            @error('delivery_address')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                            <p x-show="fieldErrors.delivery_address" x-cloak class="text-xs text-red-500 mt-1" x-text="fieldErrors.delivery_address"></p>
                        </div>
                    </div>

                    {{-- Bulk Order Notice --}}
                    @if($isBulkOrder)
                    <div x-show="deliveryMethod === 'delivery'" x-cloak class="mt-1 lg:mt-4 p-1.5 lg:p-4 bg-amber-50 border border-amber-200 rounded-xl">
                        <p class="lg:hidden text-[11px] font-semibold text-amber-800">Bulk order. Delivery fee is confirmed after you place it.</p>
                        <div class="hidden lg:flex items-start gap-3">
                            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-500 mt-0.5 shrink-0"></i>
                            <div>
                                <p class="text-sm font-semibold text-amber-800">Bulk Order Detected</p>
                                <p class="text-xs text-amber-600 mt-1">Your order contains bulky items ({{ $totalQuantity }} total items). The exact delivery fee will be calculated and confirmed by our delivery team after your order is placed. You will be contacted to confirm the final delivery cost.</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Order Notes stay closed unless the customer has something to add. --}}
                <details class="hidden lg:block bg-white rounded-2xl shadow-sm border border-gray-100 p-2.5 lg:p-6" @if(old('notes')) open @endif>
                    <summary class="flex items-center gap-3 cursor-pointer list-none" style="list-style: none;">
                        <div class="hidden lg:flex w-8 h-8 bg-emerald-100 rounded-lg items-center justify-center">
                            <i data-lucide="message-square" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <h2 class="text-sm lg:text-lg font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.order_notes') }}</h2>
                        <span class="text-xs text-gray-400 font-normal">{{ __('messages.optional') }}</span>
                    </summary>
                    <textarea name="notes" rows="2" class="mt-3 w-full px-4 py-2.5 lg:py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all resize-none" placeholder="{{ __('messages.special_instructions') }}">{{ old('notes') }}</textarea>
                </details>
                </div>

                {{-- Payment Method --}}
                <div>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-3 lg:p-6">
                    <div class="hidden lg:flex items-center gap-3 mb-2 lg:mb-6">
                        <div class="hidden lg:flex w-8 h-8 bg-emerald-100 rounded-lg items-center justify-center">
                            <i data-lucide="credit-card" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <h2 class="hidden lg:block text-sm lg:text-lg font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.payment_method') }}</h2>
                    </div>

                    <div class="checkout-stack grid grid-cols-2 gap-2 lg:grid-cols-1 lg:gap-4" x-ref="payment_method">
                        <label class="flex items-center gap-2 lg:gap-4 p-2 lg:p-4 border-2 rounded-xl transition-all" :class="deliveryMethod === 'delivery' ? 'border-gray-100 bg-gray-50/50 opacity-60' : (paymentMethod === 'cash_on_delivery' ? 'border-emerald-500 bg-emerald-50 cursor-pointer' : 'border-gray-200 hover:border-gray-300 cursor-pointer')">
                            <input type="radio" name="payment_method" value="cash_on_delivery" x-model="paymentMethod" :disabled="deliveryMethod === 'delivery'" class="w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-500 disabled:opacity-50">
                            <div class="flex items-center gap-2 lg:gap-3 flex-1 min-w-0">
                                <i data-lucide="banknote" class="hidden lg:block w-5 h-5" :class="deliveryMethod === 'delivery' ? 'text-gray-400' : 'text-emerald-600'"></i>
                                <div class="min-w-0">
                                    <span class="font-semibold text-[11px] lg:text-sm whitespace-nowrap" :class="deliveryMethod === 'delivery' ? 'text-gray-400' : 'text-gray-900'">{{ __('messages.cash_on_delivery') }}</span>
                                    <p class="hidden lg:block text-xs" :class="deliveryMethod === 'delivery' ? 'text-gray-400' : 'text-gray-500'">
                                        @if(auth()->check())
                                            Pay with cash when you pick up your order at the store
                                        @else
                                            Pay with cash when you pick up your order at the store
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <span class="text-[11px] lg:text-sm font-bold" :class="deliveryMethod === 'delivery' ? 'text-gray-400' : 'text-green-600'">COD</span>
                        </label>

                        <label class="flex items-center gap-2 lg:gap-4 p-2 lg:p-4 border-2 rounded-xl cursor-pointer transition-all" :class="paymentMethod === 'bank_transfer' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" @click="onBankTransferPicked()" class="w-4 h-4 text-emerald-500 border-gray-300 focus:ring-emerald-500">
                            <div class="flex items-center gap-2 lg:gap-3 flex-1 min-w-0">
                                <i data-lucide="building" class="hidden lg:block w-5 h-5 text-emerald-600"></i>
                                <div class="min-w-0">
                                    <span class="font-semibold text-gray-900 text-[11px] lg:text-sm whitespace-nowrap">{{ __('messages.bank_transfer') }}</span>
                                    <p class="hidden lg:block text-xs text-gray-500">{{ __('messages.bank_transfer_desc') }}</p>
                                </div>
                            </div>
                        </label>
                    </div>

                    <p x-show="deliveryMethod === 'delivery'" x-cloak class="hidden lg:block mt-1 text-[11px] lg:text-xs text-amber-700">Cash on pickup only. Delivery orders use bank transfer.</p>

                    @error('payment_method')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                    <p x-show="fieldErrors.payment_method" x-cloak class="text-xs text-red-500 mt-2" x-text="fieldErrors.payment_method"></p>

                    {{-- Bank Transfer Details --}}
                    <div x-show="paymentMethod === 'bank_transfer'" x-cloak class="mt-2 lg:mt-4 p-2 lg:p-4 bg-purple-50 border border-purple-200 rounded-xl">
                        <h3 class="hidden lg:block text-sm font-semibold text-purple-800 mb-3 lg:mb-4">{{ __('messages.bank_transfer_details') }}</h3>
                        @if($bankAccounts->isNotEmpty())
                            <div class="space-y-2 lg:space-y-4 text-sm">
                                <p class="hidden lg:block text-purple-700">{{ __('messages.bank_transfer_instructions') }}</p>
                                @if($paymentSettings && $paymentSettings->bank_transfer_instructions)
                                    <p class="hidden lg:block text-purple-800 whitespace-pre-line break-words">{{ $paymentSettings->bank_transfer_instructions }}</p>
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs lg:text-sm text-purple-700 font-medium">{{ __('messages.amount') }}</span>
                                    <span class="text-sm lg:text-lg font-bold text-purple-900" x-text="'₦' + formatNumber(grandTotal)"></span>
                                    <button type="button" @click="showBankAccounts = true" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs lg:text-base rounded-xl transition-colors">
                                        {{ __('messages.view_accounts') }}
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="text-purple-700 text-sm">{{ __('messages.bank_not_configured') }}</div>
                        @endif

                        {{-- Bank Receipt Upload --}}
                        <div class="mt-1 lg:mt-4" x-ref="receiptUpload">
                            <label for="bank_receipt" class="hidden lg:block text-sm font-medium text-purple-700 mb-2">{{ __('messages.upload_receipt') }}</label>

                            {{-- The real input stays focusable for keyboards/screen readers, but the
                                 friendly dropzone below is what people actually see and tap. --}}
                            <input type="file" id="bank_receipt" name="bank_receipt"
                                   accept="image/jpeg,image/png,application/pdf"
                                   class="sr-only" x-ref="receiptInput"
                                   @change="onReceiptChange($event)">

                            {{-- Empty state: big, tactile dropzone --}}
                            <div x-show="!receiptFile" x-cloak
                                 @dragover.prevent="receiptDragOver = true"
                                 @dragleave.prevent="receiptDragOver = false"
                                 @drop.prevent="onReceiptDrop($event)"
                                 :class="receiptDragOver ? 'border-emerald-500 bg-emerald-50' : 'border-purple-300 bg-white hover:bg-purple-50'"
                                 class="border-2 border-dashed rounded-2xl transition-colors focus-within:ring-2 focus-within:ring-purple-500 focus-within:ring-offset-2">
                                <label for="bank_receipt" class="flex items-center justify-center gap-2 px-3 py-1.5 lg:flex-col lg:px-4 lg:py-7 text-center cursor-pointer">
                                    <span class="hidden lg:flex w-14 h-14 rounded-full bg-purple-100 items-center justify-center">
                                        <i data-lucide="upload-cloud" class="w-7 h-7 text-purple-600"></i>
                                    </span>
                                    <span class="text-[11px] lg:text-base font-bold text-gray-900 whitespace-nowrap">Attach receipt</span>
                                    <span class="hidden lg:block text-xs text-gray-500">{{ __('messages.receipt_formats') }}</span>
                                </label>
                            </div>

                            {{-- Filled state: thumbnail + reassuring green check --}}
                            <div x-show="receiptFile" x-cloak role="status" aria-live="polite"
                                 class="flex items-center gap-3 p-3 bg-emerald-50 border-2 border-emerald-200 rounded-2xl">
                                <div class="w-16 h-16 flex-shrink-0 rounded-xl overflow-hidden bg-white border border-emerald-200 flex items-center justify-center">
                                    <img x-show="receiptPreview" :src="receiptPreview" alt="{{ __('messages.receipt_attached') }}" class="w-full h-full object-cover">
                                    <i x-show="!receiptPreview" data-lucide="file-text" class="w-8 h-8 text-emerald-600"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="flex items-center gap-1.5 text-sm font-bold text-emerald-700">
                                        <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
                                        {{ __('messages.receipt_attached') }}
                                    </p>
                                    <p class="text-xs text-gray-600 truncate mt-0.5" x-text="receiptName"></p>
                                </div>
                                <div class="flex flex-col items-end gap-1 flex-shrink-0">
                                    <label for="bank_receipt" class="px-3 py-1.5 text-xs font-semibold text-purple-700 bg-white border border-purple-200 rounded-lg cursor-pointer hover:bg-purple-50 transition-colors">
                                        {{ __('messages.change_file') }}
                                    </label>
                                    <button type="button" @click="clearReceipt()" class="px-2 py-0.5 text-xs font-medium text-gray-500 hover:text-red-600 transition-colors">
                                        {{ __('messages.remove_file') }}
                                    </button>
                                </div>
                            </div>

                            <p x-show="receiptError" x-cloak aria-live="polite" class="text-xs text-red-500 mt-1.5" x-text="receiptError"></p>
                            <p x-show="!receiptError && !receiptFile" class="hidden lg:block text-xs text-purple-600 mt-1">{{ __('messages.upload_receipt_desc') }}</p>
                            @error('bank_receipt')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Payment Note --}}
                    <div class="hidden lg:flex bg-blue-50 border border-blue-100 rounded-2xl p-3 lg:p-4 mt-3 lg:mt-4">
                        <div class="flex items-start gap-2 lg:gap-3">
                            <i data-lucide="info" class="w-4 h-4 lg:w-5 lg:h-5 text-blue-500 mt-0.5 shrink-0"></i>
                            <div>
                                <p class="text-xs lg:text-sm font-semibold text-blue-800">{{ __('messages.payment_info') }}</p>
                                <p class="text-xs lg:text-sm text-blue-600 mt-0.5 lg:mt-1">{{ __('messages.payment_info_desc') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                </div>

                </div>
            </div>

            {{-- Right: Order Summary (desktop only; mobile uses the sticky bar below) --}}
            <div class="hidden lg:block lg:w-[40%]">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:sticky lg:top-24">
                    <h2 class="text-base lg:text-lg font-bold text-gray-900 mb-6" style="font-family:'Poppins',sans-serif;">{{ __('messages.your_order') }}</h2>

                    @include('components.order-summary-body')

                    {{-- Place Order Button (Desktop) --}}
                    <button type="submit" class="hidden lg:flex mt-6 items-center justify-center gap-2 w-full py-3.5 font-bold rounded-xl transition-colors"
                            :disabled="submitting"
                            :class="receiptBlocked ? 'bg-amber-100 text-amber-800 border-2 border-amber-300' : 'bg-emerald-500 hover:bg-emerald-600 text-white shadow-lg shadow-emerald-500/25'">
                        <svg x-show="submitting" class="animate-spin w-5 h-5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <i x-show="receiptBlocked" data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0"></i>
                        <span class="text-center leading-tight" x-text="receiptBlocked ? '{{ __('messages.upload_receipt_cta') }}' : '{{ __('messages.place_order') }} — ₦' + formatNumber(grandTotal)"></span>
                    </button>

                    <a href="{{ route('cart.index') }}" class="mt-3 flex items-center justify-center gap-2 w-full py-3 border border-gray-200 text-gray-600 font-medium rounded-xl hover:bg-gray-50 transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        {{ __('messages.back_to_cart') }}
                    </a>
                </div>
            </div>

            {{-- Phone: the order total stays visible, and Place order is always one tap away. --}}
            <div class="lg:hidden shrink-0 -mx-3 mt-2 bg-white border-t border-gray-200" style="padding-bottom: env(safe-area-inset-bottom, 0px);">
                <div class="flex items-center gap-2 px-3 py-2">
                    <button type="button" @click="summaryOpen = true" class="shrink-0 text-left">
                        <p class="text-[11px] font-medium text-gray-500" x-text="totalQuantity + ' {{ __('messages.items_in_cart') }}'"></p>
                        <p class="text-[11px] font-bold text-emerald-600">{{ __('messages.view_order_summary') }}</p>
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="flex-1 min-w-0 flex items-center justify-center gap-2 py-2.5 font-bold rounded-xl transition-all"
                        :class="receiptBlocked ? 'bg-amber-100 text-amber-800 border-2 border-amber-300' : 'bg-emerald-500 hover:bg-emerald-600 text-white shadow-lg shadow-emerald-500/25 active:scale-[0.98]'">
                        <svg x-show="submitting" class="animate-spin w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <i x-show="receiptBlocked" data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0"></i>
                        <span class="text-center leading-tight truncate" :class="receiptBlocked ? 'text-xs' : 'text-sm'" x-text="receiptBlocked ? '{{ __('messages.upload_receipt_cta') }}' : '{{ __('messages.place_order') }} — ₦' + formatNumber(grandTotal)"></span>
                    </button>
                </div>
            </div>

            {{-- Mobile Order Summary Sheet --}}
            <div x-show="summaryOpen" x-cloak @click="summaryOpen = false"
                class="lg:hidden fixed inset-0 z-[59] bg-black/50"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

            <div x-show="summaryOpen" x-cloak
                class="lg:hidden fixed bottom-0 inset-x-0 z-[61] flex flex-col justify-end pointer-events-none"
                style="max-height:85vh; max-height:85dvh;"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full">
                <div class="bg-white rounded-t-2xl shadow-2xl flex flex-col min-h-0 pointer-events-auto" style="max-height:85vh; max-height:85dvh;">
                    <div class="flex-none flex items-center justify-between gap-3 px-4 pt-3 pb-3 border-b border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-1 h-8 bg-gray-200 rounded-full flex-shrink-0"></div>
                            <h2 class="text-base font-bold text-gray-900 truncate" style="font-family:'Poppins',sans-serif;">{{ __('messages.your_order') }}</h2>
                        </div>
                        <button type="button" @click="summaryOpen = false" class="w-8 h-8 flex-shrink-0 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 transition-colors">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 py-4" @click.stop>
                        @include('components.order-summary-body')

                        <a href="{{ route('cart.index') }}" @click="summaryOpen = false" class="mt-4 flex items-center justify-center gap-2 w-full py-3 border border-gray-200 text-gray-600 font-medium rounded-xl hover:bg-gray-50 transition-colors">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            {{ __('messages.back_to_cart') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Bank Accounts Popup --}}
            <div x-show="showBankAccounts" x-cloak
                 class="fixed inset-0 z-[2147483647] flex items-center justify-center p-4"
                 style="background:rgba(0,0,0,0.55);"
                 @click.self="showBankAccounts = false">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[80vh] overflow-hidden" @click.stop>
                    <div class="flex items-center justify-between p-5 border-b border-gray-100">
                        <div>
                            <h3 class="text-base lg:text-lg font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">{{ __('messages.bank_accounts_popup_title') }}</h3>
                            <p class="text-xs text-gray-500 mt-0.5">{{ __('messages.bank_transfer_instructions') }}</p>
                        </div>
                        <button @click="showBankAccounts = false" class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <div class="p-5 space-y-4 overflow-y-auto max-h-[60vh]">
                        @foreach($bankAccounts as $account)
                        <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl">
                            <div class="flex items-start justify-between mb-3">
                                <div>
                                    <h4 class="text-sm font-bold text-gray-900">{{ $account->bank_name }}</h4>
                                </div>
                                <span class="text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-medium">{{ __('messages.transfer_to') }}</span>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-gray-500">{{ __('messages.account_name') }}</span>
                                    <span class="text-sm font-semibold text-gray-900">{{ $account->account_name }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-gray-500">{{ __('messages.account_number') }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-mono font-bold text-gray-900">{{ $account->account_number }}</span>
                                        <button type="button" @click="copyAccountNumber('{{ $account->account_number }}', $el)" class="p-1 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 rounded transition-colors" title="Copy">
                                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                                @if($account->bank_code)
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-gray-500">{{ __('messages.bank_code') }}</span>
                                    <span class="text-sm font-mono text-gray-700">{{ $account->bank_code }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div class="p-4 border-t border-gray-100 bg-gray-50 rounded-b-2xl">
                        <button @click="showBankAccounts = false" class="w-full py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-sm rounded-xl transition-colors">
                            {{ __('messages.close') }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- Error Alert --}}
            <div x-show="error" x-cloak x-transition class="fixed top-6 left-4 right-4 sm:left-auto sm:right-6 z-[2147483647] max-w-sm w-full bg-red-50 border border-red-200 rounded-xl shadow-lg p-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 mt-0.5 shrink-0"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-red-800">Error</p>
                        <p class="text-sm text-red-600 mt-1" x-text="error"></p>
                    </div>
                    <button @click="error = ''" class="text-red-400 hover:text-red-600 shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            {{-- Success Popup (shown after a successful order, then redirects home) --}}
            <div x-show="showSuccess" x-cloak
                 class="fixed inset-0 z-[2147483647] flex items-center justify-center p-4"
                 style="background:rgba(0,0,0,0.55);">
                <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-8 text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-5">
                        <i data-lucide="check" class="w-8 h-8 text-green-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2" style="font-family:'Poppins',sans-serif;">{{ __('messages.order_placed') }}</h3>
                    <p class="text-gray-500 text-sm">{!! __('messages.order_placed_desc') !!}.<br>{{ __('messages.redirecting_home') }}</p>
                    <div class="mt-6 flex justify-center">
                        <span class="w-6 h-6 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></span>
                    </div>
                </div>
            </div>

        </form>

    @endif
</div>

@endsection

@push('scripts')
@php
    $contactPhones = $deliverySettings['contact_phones'] ?? [];
    $contactWhatsapps = $deliverySettings['contact_whatsapps'] ?? [];
    $contactPopupData = [
        'call' => $contactPhones,
        'sms' => $contactPhones,
        'whatsapp' => $contactWhatsapps,
    ];
@endphp
<script>
function checkoutPage() {
    var receiptObjectUrl = null;

    var ERR = {
        name: @json(__('messages.required_field')),
        nameLong: @json(__('messages.name_too_long')),
        phone: @json(__('messages.required_field')),
        phoneInvalid: @json(__('messages.invalid_phone')),
        email: @json(__('messages.invalid_email')),
        delivery: @json(__('messages.select_delivery_method_error')),
        area: @json(__('messages.select_delivery_area_error')),
        address: @json(__('messages.enter_delivery_address')),
        payment: @json(__('messages.select_payment_method_error')),
        notes: @json(__('messages.notes_too_long')),
        receipt: @json(__('messages.upload_receipt_error')),
        receiptType: @json(__('messages.invalid_receipt_type')),
        receiptSize: @json(__('messages.receipt_too_large')),
        receiptEmpty: @json(__('messages.receipt_empty')),
    };

    return {
        deliveryMethod: @json(old('delivery_method', '')),
        paymentMethod: @json(old('payment_method', '')),
        submitting: false,
        showSuccess: false,
        showBankAccounts: false,
        error: '',
        subtotal: {{ $total }},
        deliveryFee: 0,
        selectedLocationId: '',
        selectedLocationName: '',
        deliveryLocations: @json($deliveryLocations),
        isBulkOrder: @json($isBulkOrder),
        showFeeSelector: @json($deliverySettings['show_fee_selector']),
        totalQuantity: {{ $totalQuantity }},

        // --- Bank transfer receipt ---
        receiptFile: null,
        receiptName: '',
        receiptPreview: null,
        receiptError: '',
        receiptDragOver: false,

        summaryOpen: false,
        contactOpen: true,
        fieldErrors: {},
        attempted: false,

        get contactTitle() {
            var name = (this.$refs.customerName && this.$refs.customerName.value || '').trim();
            return name || @json(__('messages.contact_info'));
        },

        get contactLine() {
            var phone = (this.$refs.customerPhone && this.$refs.customerPhone.value || '').trim();
            var email = (this.$refs.customerEmail && this.$refs.customerEmail.value || '').trim();
            return [phone, email].filter(Boolean).join(' · ');
        },

        get contactFieldError() {
            return this.fieldErrors.customer_name || this.fieldErrors.customer_phone || this.fieldErrors.customer_email || '';
        },

        init() {
            this.$watch('deliveryMethod', (val) => {
                if (val === 'delivery') {
                    this.paymentMethod = 'bank_transfer';
                    this.contactOpen = false;
                } else if (val === 'pickup') {
                    this.contactOpen = true;
                }
                this.reconcileErrors();
                this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
            });
            this.$watch('paymentMethod', (val) => {
                if (val !== 'bank_transfer') this.receiptError = '';
                if (val) this.clearFieldError('payment_method');
            });
            if (this.deliveryMethod === 'delivery') {
                this.paymentMethod = 'bank_transfer';
                this.contactOpen = false;
            }
        },

        fieldValue(refName) {
            var el = this.$refs[refName];
            return (el && el.value ? String(el.value) : '').trim();
        },

        phoneMessage(phone) {
            if (!phone) return ERR.phone;
            if (phone.length > 50) return ERR.phoneInvalid;
            var compact = phone.replace(/[\s().-]/g, '');
            if (compact.charAt(0) === '+') compact = compact.slice(1);
            if (!/^\d{7,15}$/.test(compact)) return ERR.phoneInvalid;
            return '';
        },

        /** Current problem for one field, or '' when that field is fine. */
        messageFor(key) {
            if (key === 'customer_name') {
                var name = this.fieldValue('customerName');
                if (!name) return ERR.name;
                if (name.length > 255) return ERR.nameLong;
                return '';
            }
            if (key === 'customer_phone') return this.phoneMessage(this.fieldValue('customerPhone'));
            if (key === 'customer_email') {
                var email = this.fieldValue('customerEmail');
                if (!email) return '';
                if (email.length > 255 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return ERR.email;
                return '';
            }
            if (key === 'delivery_method') return this.deliveryMethod ? '' : ERR.delivery;
            if (key === 'delivery_location_id') {
                if (this.deliveryMethod !== 'delivery' || !this.showFeeSelector) return '';
                return this.selectedLocationId ? '' : ERR.area;
            }
            if (key === 'delivery_address') {
                if (this.deliveryMethod !== 'delivery') return '';
                return this.fieldValue('deliveryAddress') ? '' : ERR.address;
            }
            if (key === 'payment_method') {
                if (this.deliveryMethod === 'delivery') {
                    return this.paymentMethod === 'bank_transfer' ? '' : ERR.payment;
                }
                return this.paymentMethod ? '' : ERR.payment;
            }
            return '';
        },

        allFieldErrors() {
            var errs = {};
            var keys = ['customer_name', 'customer_phone', 'customer_email', 'delivery_method', 'delivery_location_id', 'delivery_address', 'payment_method'];
            for (var i = 0; i < keys.length; i++) {
                var msg = this.messageFor(keys[i]);
                if (msg) errs[keys[i]] = msg;
            }
            return errs;
        },

        setFieldError(key, msg) {
            if (this.fieldErrors[key] === msg) return;
            var next = Object.assign({}, this.fieldErrors);
            next[key] = msg;
            this.fieldErrors = next;
        },

        clearFieldError(key) {
            if (!this.fieldErrors[key]) return;
            var next = Object.assign({}, this.fieldErrors);
            delete next[key];
            this.fieldErrors = next;
        },

        /** A phone or email that has text but is not valid yet. Don't flash "invalid" on every keystroke. */
        isIncompleteFormat(key) {
            if (key === 'customer_phone') {
                var phone = this.fieldValue('customerPhone');
                return phone !== '' && this.phoneMessage(phone) !== '';
            }
            if (key === 'customer_email') {
                var email = this.fieldValue('customerEmail');
                return email !== '' && this.messageFor('customer_email') !== '';
            }
            return false;
        },

        /**
         * Keep the red text in step with the form.
         * Leaving a field, changing it, or placing the order may reveal an error.
         * Typing clears an error as soon as the field is valid, and drops a stale
         * "required" message as soon as the customer starts fixing it.
         */
        syncField(key, committed) {
            var msg = this.messageFor(key);
            var showing = !!this.fieldErrors[key];
            if (!committed && msg && this.isIncompleteFormat(key)) {
                if (showing) this.clearFieldError(key);
                return;
            }
            if (!msg) {
                if (showing) this.clearFieldError(key);
                return;
            }
            if (committed || this.attempted || showing) this.setFieldError(key, msg);
        },

        reconcileErrors() {
            if (this.attempted) {
                this.fieldErrors = this.allFieldErrors();
                if (this.paymentMethod === 'bank_transfer' && this.receiptFile && this.receiptError === ERR.receipt) {
                    this.receiptError = '';
                }
                return;
            }
            var next = {};
            var keys = Object.keys(this.fieldErrors);
            for (var i = 0; i < keys.length; i++) {
                var msg = this.messageFor(keys[i]);
                if (msg) next[keys[i]] = msg;
            }
            this.fieldErrors = next;
        },

        fieldKey(el) {
            var name = el && el.name;
            if (name === 'customer_name' || name === 'customer_phone' || name === 'customer_email' || name === 'delivery_address' || name === 'delivery_location_id') {
                return name;
            }
            return '';
        },

        onFormInput(e) {
            var key = this.fieldKey(e.target);
            if (key) this.syncField(key, false);
        },

        onFormChange(e) {
            var key = this.fieldKey(e.target);
            if (key) this.syncField(key, true);
        },

        onFormFocusOut(e) {
            var key = this.fieldKey(e.target);
            if (key) this.syncField(key, true);
        },

        onBankTransferPicked() {
            this.attempted = true;
            if (this._bankPickQueued) return;
            this._bankPickQueued = true;
            var self = this;
            this.$nextTick(function () {
                self._bankPickQueued = false;
                self.paymentMethod = 'bank_transfer';
                self.fieldErrors = self.allFieldErrors();
                if (self.receiptFile && self.receiptError === ERR.receipt) self.receiptError = '';
                var first = Object.keys(self.fieldErrors)[0];
                if (first) self.focusField(first);
            });
        },

        focusField(key) {
            var self = this;
            if (key === 'customer_name' || key === 'customer_phone' || key === 'customer_email') {
                this.contactOpen = true;
            }
            this.$nextTick(function () {
                var target = self.$refs[key] || document.getElementById(key);
                if (!target) return;
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (target.focus) target.focus();
            });
        },

        copyAccountNumber(number, el) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(number).then(() => {
                    el.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5 text-green-500"></i>';
                    setTimeout(() => {
                        el.innerHTML = '<i data-lucide="copy" class="w-3.5 h-3.5"></i>';
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }, 1500);
                }).catch(() => {});
            }
        },

        onLocationChange() {
            const loc = this.deliveryLocations.find(l => l.id == this.selectedLocationId);
            if (loc) {
                this.deliveryFee = parseFloat(loc.cost);
                this.selectedLocationName = loc.name;
            } else {
                this.deliveryFee = 0;
                this.selectedLocationName = '';
            }
            this.syncField('delivery_location_id', true);
        },

        get grandTotal() {
            if (this.deliveryMethod !== 'delivery') return this.subtotal;
            if (this.isBulkOrder || !this.showFeeSelector) return this.subtotal;
            return this.subtotal + this.deliveryFee;
        },

        formatNumber(num) {
            return Number(num).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        /** Bank transfers are blocked until the customer attaches a valid receipt. */
        get needsReceipt() {
            return this.paymentMethod === 'bank_transfer';
        },

        get receiptBlocked() {
            return this.needsReceipt && !this.receiptFile;
        },

        onReceiptChange(e) {
            var file = e.target.files && e.target.files[0];
            if (!file) { this.clearReceipt(); return; }
            this.processReceipt(file);
        },

        onReceiptDrop(e) {
            this.receiptDragOver = false;
            var file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;

            // Mirror the dropped file into the real input so the browser submits it
            // with the rest of the form. submitOrder has a fallback for older browsers.
            var input = this.$refs.receiptInput;
            if (input && typeof DataTransfer !== 'undefined') {
                try {
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                } catch (err) {}
            }

            this.processReceipt(file);
        },

        processReceipt(file) {
            var name = (file.name || '').toLowerCase();
            // Some mobile browsers leave file.type empty, so also check the extension.
            var isImage = file.type === 'image/jpeg' || file.type === 'image/jpg' || file.type === 'image/pjpeg' || file.type === 'image/png' || /\.(jpe?g|png)$/.test(name);
            var isPdf = file.type === 'application/pdf' || /\.pdf$/.test(name);

            if (!file.size) {
                this.clearReceipt(true);
                this.receiptError = ERR.receiptEmpty;
                return;
            }
            if (!isImage && !isPdf) {
                this.clearReceipt(true);
                this.receiptError = ERR.receiptType;
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.clearReceipt(true);
                this.receiptError = ERR.receiptSize;
                return;
            }

            if (receiptObjectUrl) {
                URL.revokeObjectURL(receiptObjectUrl);
                receiptObjectUrl = null;
            }

            this.receiptFile = file;
            this.receiptName = file.name;
            this.receiptError = '';

            if (isImage) {
                receiptObjectUrl = URL.createObjectURL(file);
                this.receiptPreview = receiptObjectUrl;
            } else {
                this.receiptPreview = null;
            }

            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        clearReceipt(keepError) {
            var input = this.$refs.receiptInput;
            if (input) input.value = '';

            if (receiptObjectUrl) {
                URL.revokeObjectURL(receiptObjectUrl);
                receiptObjectUrl = null;
            }

            this.receiptFile = null;
            this.receiptName = '';
            this.receiptPreview = null;
            if (!keepError) this.receiptError = (this.attempted && this.needsReceipt) ? ERR.receipt : '';
        },

        applyServerErrors(errors) {
            this.attempted = true;
            var next = {};
            var first = '';
            var extra = [];
            var self = this;
            var known = {
                customer_name: 1,
                customer_phone: 1,
                customer_email: 1,
                delivery_method: 1,
                delivery_location_id: 1,
                delivery_address: 1,
                payment_method: 1
            };
            Object.keys(errors).forEach(function (k) {
                var raw = errors[k];
                var msg = Array.isArray(raw) ? raw[0] : String(raw || '');
                if (!msg) return;
                if (k === 'bank_receipt') {
                    self.receiptError = msg;
                    if (!first) first = 'receiptUpload';
                    return;
                }
                if (known[k]) {
                    next[k] = msg;
                    if (!first) first = k;
                    return;
                }
                extra.push(msg);
                if (k === 'notes' && !first) first = 'notes';
            });
            this.fieldErrors = next;
            this.error = extra.join(' ');
            if (first === 'receiptUpload') {
                if (this.$refs.receiptUpload) this.$refs.receiptUpload.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            if (first === 'notes') {
                var notesEl = document.querySelector('[name="notes"]');
                if (notesEl) {
                    var notesBox = notesEl.closest('details');
                    if (notesBox) notesBox.open = true;
                    notesEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    notesEl.focus();
                }
                return;
            }
            if (first) this.focusField(first);
        },

        async submitOrder(e) {
            e.preventDefault();

            if (this.submitting) return;

            this.attempted = true;
            var allErrs = this.allFieldErrors();
            var firstKey = Object.keys(allErrs)[0] || '';
            if (this.needsReceipt && !this.receiptFile) {
                if (!this.receiptError || this.receiptError === ERR.receipt) this.receiptError = ERR.receipt;
            } else if (this.receiptError === ERR.receipt) {
                this.receiptError = '';
            }
            if (firstKey) {
                this.fieldErrors = allErrs;
                this.error = '';
                this.focusField(firstKey);
                return;
            }
            this.fieldErrors = {};

            var notesEl = e.target.querySelector('[name="notes"]');
            if (notesEl && notesEl.value.length > 1000) {
                this.error = ERR.notes;
                var notesBox = notesEl.closest('details');
                if (notesBox) notesBox.open = true;
                notesEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                notesEl.focus();
                return;
            }

            if (this.receiptBlocked) {
                this.receiptError = ERR.receipt;
                if (this.$refs.receiptUpload) {
                    this.$refs.receiptUpload.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                showToast(ERR.receipt, 'error');
                return;
            }
            this.receiptError = '';

            this.submitting = true;
            this.error = '';

            if (window.catalogCache && catalogCache.pendingCount() > 0) {
                try { await catalogCache.flush(); } catch (err) {}
                if (catalogCache.pendingCount() > 0) {
                    this.submitting = false;
                    this.error = @json(__('messages.catalog_checkout_waiting'));
                    return;
                }
            }

            try {
                const form = e.target;
                const fd = new FormData(form);

                // Dropped files may not reach the native input in older browsers.
                if (this.receiptFile && this.$refs.receiptInput && (!this.$refs.receiptInput.files || !this.$refs.receiptInput.files.length)) {
                    fd.append('bank_receipt', this.receiptFile, this.receiptName || 'receipt');
                }

                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: fd,
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    this.showSuccess = true;
                    setTimeout(() => { window.location.href = '{{ route('order.confirm', '__ID__') }}'.replace('__ID__', data.order_id); }, 2500);
                } else if (data.errors && typeof data.errors === 'object' && Object.keys(data.errors).length) {
                    this.submitting = false;
                    this.applyServerErrors(data.errors);
                } else {
                    this.submitting = false;
                    this.error = data.message || '{{ __('messages.order_error') }}';
                }
            } catch (err) {
                this.submitting = false;
                this.error = '{{ __('messages.network_error') }}';
            }
        },
    }
}

function contactPopup() {
    return {
        visible: false,
        type: 'call',
        all: @json($contactPopupData),
        open(type) {
            this.type = type;
            this.visible = true;
        },
        close() {
            this.visible = false;
        },
        get numbers() {
            return this.all[this.type] || [];
        },
        get title() {
            if (this.type === 'whatsapp') return 'Chat on WhatsApp';
            if (this.type === 'sms') return 'Send SMS';
            return 'Call Us';
        },
        link(number) {
            if (this.type === 'whatsapp') return 'https://wa.me/' + number;
            if (this.type === 'sms') return 'sms:' + number;
            return 'tel:' + number;
        },
    }
}
</script>
@endpush
