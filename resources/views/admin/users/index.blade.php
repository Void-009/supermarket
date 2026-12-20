@extends('layouts.admin')

@section('title', 'Users')
@section('header', 'Users')

@section('content')
<div x-data="bulkManager()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">Users & Agents</h2>
            <p class="text-sm text-gray-500 mt-1">Manage users, agents, and their permissions.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-500 text-white text-sm font-semibold rounded-xl hover:bg-emerald-600 transition-colors shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i> Add User
        </a>
    </div>

    @include('components.admin-search-filter')

    {{-- Bulk Actions Bar --}}
    <div x-show="selectedIds.length > 0" x-cloak x-transition
         class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-sm font-semibold text-emerald-700" x-text="selectedIds.length + ' user(s) selected'"></span>
            <button @click="selectedIds = []; allSelected = false" class="text-xs text-emerald-600 hover:text-emerald-800 underline font-medium">Deselect All</button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button @click="bulkAction('activate')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 rounded-lg transition-colors">
                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Activate
            </button>
            <button @click="bulkAction('deactivate')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-700 bg-amber-100 hover:bg-amber-200 rounded-lg transition-colors">
                <i data-lucide="pause-circle" class="w-3.5 h-3.5"></i> Deactivate
            </button>
            <button @click="bulkAction('delete')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-red-700 bg-red-100 hover:bg-red-200 rounded-lg transition-colors">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="md:hidden divide-y divide-gray-100">
            @forelse($users as $u)
                @php
                    $roleColors = [
                        'superadmin' => 'bg-purple-50 text-purple-700 border-purple-200',
                        'admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'agent' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                    ];
                @endphp
                <x-admin-mobile-row>
                    <x-slot:leading>
                        <input type="checkbox" :value="{{ $u->id }}" x-model="selectedIds" @change="allSelected = selectedIds.length === {{ $users->total() }}" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                    </x-slot:leading>
                    <x-slot:summary>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $u->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $u->email }}</p>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border shrink-0 {{ $roleColors[$u->role] ?? 'bg-gray-50 text-gray-700 border-gray-200' }}">{{ ucfirst($u->role) }}</span>
                        </div>
                    </x-slot:summary>
                    <x-slot:details>
                        <p>Orders processed: <span class="text-gray-900">{{ number_format($u->processed_orders_count) }}</span></p>
                        @if(Auth::user()->hasPermission('view_revenue'))
                            <p>Revenue: <span class="text-gray-900">₦{{ number_format($u->total_revenue ?? 0, 2) }}</span></p>
                        @endif
                        <p>
                            @if($u->is_active)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">Inactive</span>
                            @endif
                        </p>
                        @if($u->canBeManagedBy(Auth::user()))
                        <div class="flex flex-col gap-2 pt-1">
                            <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex items-center min-h-[2.5rem] px-3 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-lg">Edit</a>
                            <button type="button" @click="openStepUp('reset', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full text-left min-h-[2.5rem] px-3 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-lg">Send reset link</button>
                            @if($u->is_active)
                            <button type="button" @click="openStepUp('deactivate', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full text-left min-h-[2.5rem] px-3 py-2 text-xs font-medium text-amber-700 bg-amber-50 rounded-lg">Deactivate</button>
                            @else
                            <button type="button" @click="openStepUp('recover', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full text-left min-h-[2.5rem] px-3 py-2 text-xs font-medium text-emerald-700 bg-emerald-50 rounded-lg">Recover account</button>
                            @endif
                            <button type="button" @click="openStepUp('delete', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full text-left min-h-[2.5rem] px-3 py-2 text-xs font-medium text-red-700 bg-red-50 rounded-lg">Delete</button>
                        </div>
                        @endif
                    </x-slot:details>
                </x-admin-mobile-row>
            @empty
                <div class="px-4 py-12 text-center">
                    <i data-lucide="users" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                    <p class="text-sm text-gray-500">No users found.</p>
                </div>
            @endforelse
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event)" :checked="allSelected" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                        </th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">User</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 hidden md:table-cell">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Role</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 hidden lg:table-cell">Orders</th>
                        @if(Auth::user()->hasPermission('view_revenue'))
                        <th class="px-4 py-3 text-right font-medium text-gray-500 hidden lg:table-cell">Revenue</th>
                        @endif
                        <th class="px-4 py-3 text-center font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($users as $u)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-4 py-3 w-10">
                            <input type="checkbox" :value="{{ $u->id }}" x-model="selectedIds" @change="allSelected = selectedIds.length === {{ $users->total() }}" class="w-4 h-4 text-emerald-500 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer">
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-emerald-500 flex items-center justify-center text-white text-xs font-bold uppercase flex-shrink-0">
                                    {{ substr($u->name, 0, 1) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-medium text-gray-900 truncate">{{ $u->name }}</div>
                                    <div class="text-xs text-gray-500 truncate md:hidden">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-600 hidden md:table-cell break-all">{{ $u->email }}</td>
                        <td class="px-4 py-3">
                            @php
                                $roleColors = [
                                    'superadmin' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'agent' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                                ];
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border {{ $roleColors[$u->role] ?? 'bg-gray-50 text-gray-700 border-gray-200' }}">
                                {{ ucfirst($u->role) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-medium text-gray-900 hidden lg:table-cell whitespace-nowrap">{{ number_format($u->processed_orders_count) }}</td>
                        @if(Auth::user()->hasPermission('view_revenue'))
                        <td class="px-4 py-3 text-right font-medium text-gray-900 hidden lg:table-cell whitespace-nowrap">₦{{ number_format($u->total_revenue ?? 0, 2) }}</td>
                        @endif
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($u->is_active)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($u->canBeManagedBy(Auth::user()))
                            <div class="relative" x-data="{ open: false }">
                                <button @click="open = !open" @click.outside="open = false" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                                    Actions <i data-lucide="chevron-down" class="w-3 h-3" :class="open && 'rotate-180'"></i>
                                </button>
                                <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                    class="absolute right-0 mt-1 w-52 bg-white rounded-xl shadow-xl border border-gray-100 py-1.5 z-50">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors">
                                        <i data-lucide="pencil" class="w-4 h-4 text-gray-400"></i> Edit
                                    </a>
                                    <button type="button" @click="open = false; openStepUp('reset', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors text-left">
                                        <i data-lucide="key" class="w-4 h-4 text-gray-400"></i> Send Reset Link
                                    </button>
                                    @if($u->is_active)
                                    <button type="button" @click="open = false; openStepUp('deactivate', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-amber-700 hover:bg-amber-50 transition-colors text-left">
                                        <i data-lucide="pause-circle" class="w-4 h-4 text-amber-500"></i> Deactivate
                                    </button>
                                    @else
                                    <button type="button" @click="open = false; openStepUp('recover', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-emerald-700 hover:bg-emerald-50 transition-colors text-left">
                                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i> Recover Account
                                    </button>
                                    @endif
                                    <hr class="my-1 border-gray-100">
                                    <button type="button" @click="open = false; openStepUp('delete', {{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_superadmin' => $u->isSuperadmin()]) }})" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-red-700 hover:bg-red-50 transition-colors text-left">
                                        <i data-lucide="trash-2" class="w-4 h-4 text-red-400"></i> Delete
                                    </button>
                                </div>
                            </div>
                            @else
                            <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Auth::user()->hasPermission('view_revenue') ? 8 : 7 }}" class="px-6 py-12 text-center">
                            <i data-lucide="users" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                            <p class="text-sm text-gray-500">No users found.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="border-t border-gray-100 px-6 py-4">
            {{ $users->links('components.pagination') }}
        </div>
        @endif
    </div>

    <div x-show="stepUp.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @keydown.escape.window="stepUp.open = false">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-5 space-y-4" @click.outside="stepUp.open = false">
            <div>
                <h3 class="text-lg font-semibold text-gray-900" style="font-family:'Poppins',sans-serif;" x-text="stepUpTitle()"></h3>
                <p class="text-sm text-gray-500 mt-1" x-text="stepUp.user ? (stepUp.user.name + ' · ' + stepUp.user.email) : ''"></p>
            </div>
            <template x-if="stepUp.needsPassword">
                <div class="space-y-3">
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                        This is a superadmin. Enter the login password for <strong>{{ auth()->user()->email }}</strong>. For delete or deactivate, also type their email. Delete also needs an authenticator or email OTP.
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password for {{ auth()->user()->email }}</label>
                        <input type="password" x-model="stepUp.password" autocomplete="off" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div x-show="stepUp.needsEmail">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type their email</label>
                        <input type="text" x-model="stepUp.confirm" autocomplete="off" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none" :placeholder="stepUp.user ? stepUp.user.email : ''">
                    </div>
                    <div x-show="stepUp.needsOtp" class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">One-time code</label>
                        <input type="text" x-model="stepUp.otp" inputmode="numeric" autocomplete="one-time-code" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none" :placeholder="hasTotp ? 'Authenticator or email code' : 'Email code'">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-gray-500" x-text="hasTotp ? 'Use your authenticator app, or send an email code.' : 'Send an email code to yourself first.'"></p>
                            <button type="button" @click="sendDeleteOtp()" :disabled="stepUp.otpSending" class="shrink-0 text-xs font-semibold text-emerald-600 hover:text-emerald-700 disabled:opacity-50" x-text="stepUp.otpSending ? 'Sending…' : (stepUp.otpSent ? 'Resend email code' : 'Send email code')"></button>
                        </div>
                        <p x-show="stepUp.otpInfo" class="text-xs text-emerald-700" x-text="stepUp.otpInfo"></p>
                    </div>
                </div>
            </template>
            <p x-show="stepUp.error" class="text-xs text-red-600" x-text="stepUp.error"></p>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" @click="stepUp.open = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl">Cancel</button>
                <button type="button" @click="submitStepUp()" class="px-4 py-2 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl" x-text="stepUpSubmitLabel()"></button>
            </div>
        </div>
    </div>
</div>

<script>
function bulkManager() {
    const superadminIds = @json($users->where('role', 'superadmin')->pluck('id')->values());
    const hasTotp = @json(auth()->user()->hasTwoFactorEnabled());

    return {
        selectedIds: [],
        allSelected: false,
        hasTotp,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,
        stepUp: { open: false, action: null, user: null, password: '', confirm: '', otp: '', error: '', otpInfo: '', otpSending: false, otpSent: false, needsPassword: false, needsEmail: false, needsOtp: false },

        toggleAll(e) {
            if (e.target.checked) {
                this.selectedIds = @js($users->pluck('id')->toArray());
                this.allSelected = true;
            } else {
                this.selectedIds = [];
                this.allSelected = false;
            }
        },

        openStepUp(action, user) {
            const needsPassword = !!user.is_superadmin;
            const needsEmail = needsPassword && (action === 'delete' || action === 'deactivate');
            const needsOtp = needsPassword && action === 'delete';
            if (!needsPassword && !confirm(this.plainConfirmMessage(action, user))) {
                return;
            }
            this.stepUp = {
                open: needsPassword,
                action,
                user,
                password: '',
                confirm: '',
                otp: '',
                error: '',
                otpInfo: '',
                otpSending: false,
                otpSent: false,
                needsPassword,
                needsEmail,
                needsOtp,
            };
            if (!needsPassword) {
                this.submitStepUp();
            }
        },

        plainConfirmMessage(action, user) {
            if (action === 'delete') return 'Delete ' + user.name + '? This cannot be undone.';
            if (action === 'deactivate') return 'Deactivate ' + user.name + '?';
            if (action === 'recover') return 'Recover ' + user.name + '?';
            return 'Send a password reset link to ' + user.email + '?';
        },

        stepUpTitle() {
            const labels = { delete: 'Delete user', deactivate: 'Deactivate user', recover: 'Recover account', reset: 'Send reset link' };
            return labels[this.stepUp.action] || 'Confirm';
        },

        stepUpSubmitLabel() {
            const labels = { delete: 'Delete', deactivate: 'Deactivate', recover: 'Recover', reset: 'Send link' };
            return labels[this.stepUp.action] || 'Confirm';
        },

        async sendDeleteOtp() {
            this.stepUp.error = '';
            this.stepUp.otpSending = true;
            try {
                const res = await fetch('{{ route("admin.two-factor.send-delete-otp") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.stepUp.error = (data.errors && Object.values(data.errors).flat()[0]) || data.message || 'Could not send email code.';
                    return;
                }
                this.stepUp.otpSent = true;
                this.stepUp.otpInfo = data.message || 'Email code sent.';
            } catch (e) {
                this.stepUp.error = 'Could not send email code.';
            } finally {
                this.stepUp.otpSending = false;
            }
        },

        submitStepUp() {
            const action = this.stepUp.action;
            const user = this.stepUp.user;
            if (!action || !user) return;

            if (this.stepUp.needsPassword && !this.stepUp.password) {
                this.stepUp.error = 'Enter the login password for {{ auth()->user()->email }}.';
                return;
            }
            if (this.stepUp.needsEmail && this.stepUp.confirm.trim().toLowerCase() !== String(user.email).toLowerCase()) {
                this.stepUp.error = 'Type the exact email to confirm.';
                return;
            }
            if (this.stepUp.needsOtp && !String(this.stepUp.otp || '').trim()) {
                this.stepUp.error = this.hasTotp ? 'Enter an authenticator or email code.' : 'Send and enter an email code.';
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const add = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };

            add('_token', this.csrfToken);
            if (this.stepUp.needsPassword) add('current_password', this.stepUp.password);
            if (this.stepUp.needsEmail) add('superadmin_confirm', this.stepUp.confirm.trim());
            if (this.stepUp.needsOtp) add('otp', String(this.stepUp.otp).trim());

            if (action === 'delete') {
                form.action = '{{ url('admin/users') }}/' + user.id;
                add('_method', 'DELETE');
            } else if (action === 'deactivate') {
                form.action = '{{ url('admin/users') }}/' + user.id;
                add('_method', 'PUT');
                add('name', user.name);
                add('email', user.email);
                add('role', user.role);
                add('is_active', '0');
            } else if (action === 'recover') {
                form.action = '{{ url('admin/users') }}/' + user.id + '/recover';
                add('_method', 'PUT');
            } else if (action === 'reset') {
                form.action = '{{ url('admin/users') }}/' + user.id + '/send-reset-link';
            }

            document.body.appendChild(form);
            form.submit();
        },

        async bulkAction(action) {
            const labels = { delete: 'Delete', activate: 'Activate', deactivate: 'Deactivate' };
            const touchesSuperadmin = this.selectedIds.some(id => superadminIds.map(String).includes(String(id)));
            let currentPassword = '';
            let superadminConfirm = '';
            let otp = '';

            if (touchesSuperadmin && (action === 'delete' || action === 'deactivate')) {
                currentPassword = prompt('A superadmin is selected. Enter the login password for {{ auth()->user()->email }}:') || '';
                if (!currentPassword) return;
                superadminConfirm = prompt('Type MODIFY SUPERADMINS to confirm:') || '';
                if (superadminConfirm.trim().toUpperCase() !== 'MODIFY SUPERADMINS') {
                    alert('Confirmation phrase did not match.');
                    return;
                }
                if (action === 'delete') {
                    if (!this.hasTotp) {
                        try {
                            const sendRes = await fetch('{{ route("admin.two-factor.send-delete-otp") }}', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' },
                            });
                            const sendData = await sendRes.json().catch(() => ({}));
                            if (!sendRes.ok) {
                                alert((sendData.errors && Object.values(sendData.errors).flat()[0]) || sendData.message || 'Could not send email code.');
                                return;
                            }
                        } catch (e) {
                            alert('Could not send email code.');
                            return;
                        }
                    }
                    otp = prompt(this.hasTotp
                        ? 'Enter your authenticator code (or an email code if you requested one):'
                        : 'Enter the email confirmation code that was just sent:') || '';
                    if (!otp.trim()) return;
                }
            } else {
                const msg = action === 'delete'
                    ? 'Delete selected users? Your own account will be skipped. This cannot be undone.'
                    : labels[action] + ' selected users?';
                if (!confirm(msg)) return;
            }

            try {
                const res = await fetch('{{ route("admin.users.bulk") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        action,
                        ids: this.selectedIds,
                        current_password: currentPassword || undefined,
                        superadmin_confirm: superadminConfirm || undefined,
                        otp: otp || undefined,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || (data.errors ? Object.values(data.errors).flat().join('\\n') : 'An error occurred.'));
                }
            } catch (e) {
                alert('An error occurred. Please try again.');
            }
        },
    };
}
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>
@endsection
