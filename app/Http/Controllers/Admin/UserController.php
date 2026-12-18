<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SuperadminStepUp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::whereIn('role', ['superadmin', 'admin', 'agent'])
            ->withCount(['processedOrders'])
            ->withSum(['processedOrders as total_revenue' => function ($q) {
                $q->whereHas('payment', fn ($q) => $q->where('status', 'success'));
            }], 'total_amount')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->input('search'));
                $q->where(function ($b) use ($search) {
                    $b->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', PasswordRule::defaults()],
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:superadmin,admin,agent',
            'is_active' => 'boolean',
            'permissions' => 'nullable|array',
            'permissions.process_orders' => 'boolean',
            'permissions.modify_items' => 'boolean',
            'permissions.manage_categories' => 'boolean',
            'permissions.manage_delivery_locations' => 'boolean',
            'permissions.manage_bank_accounts' => 'boolean',
            'permissions.manage_payment_settings' => 'boolean',
            'permissions.view_sync' => 'boolean',
            'permissions.view_revenue' => 'boolean',
            'permissions.manage_complaints' => 'boolean',
            'permissions.manage_discounts' => 'boolean',
            'permissions.manage_chat' => 'boolean',
            'permissions.share_whatsapp' => 'boolean',
            'permissions.manage_users' => 'boolean',
            'permissions.reverse_orders' => 'boolean',
            'permissions.restore_cancelled_orders' => 'boolean',
        ]);

        if ($data['role'] === 'superadmin' && ! auth()->user()->isSuperadmin()) {
            return redirect()->route('admin.users.index')->with('error', 'Only a superadmin can create another superadmin.');
        }

        if ($data['role'] === 'superadmin') {
            SuperadminStepUp::requirePassword($request);
        }

        $data['email'] = Str::lower($data['email']);
        $data['password'] = bcrypt($data['password']);
        $data['is_active'] = $request->boolean('is_active');

        if ($data['role'] === 'superadmin') {
            $data['permissions'] = (new User(['role' => 'superadmin']))->getDefaultPermissions();
        } else {
            $data['permissions'] = User::permissionsFromInput($request->input('permissions', []));

            if (! auth()->user()->isSuperadmin()) {
                $data['permissions']['manage_users'] = false;
            }
        }

        $user = User::create($data);
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        if (! $this->actorCanManage($user)) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot edit this user.');
        }

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        if (! $this->actorCanManage($user) && $user->id !== auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot edit this user.');
        }

        if ($user->isSuperadmin() && ! auth()->user()->isSuperadmin()) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot edit superadmin.');
        }

        $roles = auth()->user()->isSuperadmin()
            ? 'required|in:superadmin,admin,agent'
            : 'required|in:admin,agent';

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'password' => ['nullable', PasswordRule::defaults()],
            'phone' => 'nullable|string|max:20',
            'role' => $roles,
            'is_active' => 'boolean',
            'permissions' => 'nullable|array',
            'permissions.process_orders' => 'boolean',
            'permissions.modify_items' => 'boolean',
            'permissions.manage_categories' => 'boolean',
            'permissions.manage_delivery_locations' => 'boolean',
            'permissions.manage_bank_accounts' => 'boolean',
            'permissions.manage_payment_settings' => 'boolean',
            'permissions.view_sync' => 'boolean',
            'permissions.view_revenue' => 'boolean',
            'permissions.manage_complaints' => 'boolean',
            'permissions.manage_discounts' => 'boolean',
            'permissions.manage_chat' => 'boolean',
            'permissions.share_whatsapp' => 'boolean',
            'permissions.manage_users' => 'boolean',
            'permissions.reverse_orders' => 'boolean',
            'permissions.restore_cancelled_orders' => 'boolean',
        ]);

        if (($data['role'] ?? '') === 'superadmin' && ! auth()->user()->isSuperadmin()) {
            return redirect()->route('admin.users.index')->with('error', 'Only a superadmin can assign that role.');
        }

        $data['email'] = Str::lower($data['email']);
        $data['is_active'] = $request->boolean('is_active');

        if ($user->id === auth()->id() && ! $data['is_active']) {
            return redirect()->back()->with('error', 'You cannot deactivate your own account.');
        }

        $becomesSuperadmin = $data['role'] === 'superadmin' && ! $user->isSuperadmin();
        $staysOrWasSuperadmin = $user->isSuperadmin() || $becomesSuperadmin;
        $deactivatingSuperadmin = $user->isSuperadmin() && ! $data['is_active'];
        $demotingSuperadmin = $user->isSuperadmin() && $data['role'] !== 'superadmin';

        if ($staysOrWasSuperadmin) {
            if ($deactivatingSuperadmin || $demotingSuperadmin) {
                SuperadminStepUp::requirePasswordAndTargetEmail($request, $user);
            } else {
                SuperadminStepUp::requirePassword($request);
            }
        }

        if ($deactivatingSuperadmin) {
            SuperadminStepUp::guardLastActive($user, 'deactivate');
        }

        if ($demotingSuperadmin) {
            SuperadminStepUp::guardLastActive($user, 'demote');
        }

        if ($request->filled('password')) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        if ($data['role'] === 'superadmin') {
            $data['permissions'] = (new User(['role' => 'superadmin']))->getDefaultPermissions();
        } elseif ($request->has('permissions')) {
            $data['permissions'] = User::permissionsFromInput($request->input('permissions', []));

            if (! auth()->user()->isSuperadmin()) {
                $data['permissions']['manage_users'] = filter_var($user->permissions['manage_users'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        if (! $this->actorCanManage($user)) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot delete this user.');
        }

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account.');
        }

        if ($user->isSuperadmin()) {
            SuperadminStepUp::requirePasswordAndTargetEmail($request, $user);
            SuperadminStepUp::guardLastActive($user, 'delete');
            SuperadminStepUp::requireDeleteOtp($request, auth()->user());
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    public function sendPasswordReset(Request $request, User $user)
    {
        if (! $this->actorCanManage($user)) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot send reset link for this user.');
        }

        if ($user->isSuperadmin()) {
            SuperadminStepUp::requirePassword($request);
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        $message = $status === Password::RESET_LINK_SENT
            ? 'Password reset link sent to '.$user->email
            : 'Failed to send reset link. Please try again.';

        return redirect()->route('admin.users.index')
            ->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', $message);
    }

    public function recover(Request $request, $userId)
    {
        $user = User::withTrashed()->findOrFail($userId);

        if ($user->isSuperadmin() && ! auth()->user()->isSuperadmin()) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot recover superadmin.');
        }

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'Cannot recover your own account this way.');
        }

        if ($user->isSuperadmin()) {
            SuperadminStepUp::requirePassword($request);
        }

        $user->update(['is_active' => true]);

        if ($user->trashed()) {
            $user->restore();
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User account recovered successfully.');
    }

    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,activate,deactivate',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        $users = User::whereIn('id', $validated['ids'])->get();
        $touchesSuperadmin = $users->contains(fn (User $user) => $user->isSuperadmin())
            && in_array($validated['action'], ['delete', 'deactivate'], true);

        if ($touchesSuperadmin) {
            SuperadminStepUp::requirePasswordAndBulkPhrase($request);
        }

        $deletesSuperadmin = $validated['action'] === 'delete'
            && $users->contains(fn (User $user) => $user->isSuperadmin());

        if ($deletesSuperadmin) {
            SuperadminStepUp::requireDeleteOtp($request, auth()->user());
        }

        $count = 0;

        foreach ($users as $user) {
            if ($user->id === auth()->id()) {
                continue;
            }

            if ($user->isSuperadmin() && ! auth()->user()->isSuperadmin()) {
                continue;
            }

            if (in_array($validated['action'], ['delete', 'deactivate'], true) && ! $this->actorCanManage($user)) {
                continue;
            }

            if ($validated['action'] === 'delete') {
                if ($user->isSuperadmin() && SuperadminStepUp::isLastActive($user)) {
                    continue;
                }
                $user->delete();
                $count++;
            } elseif ($validated['action'] === 'activate') {
                $user->update(['is_active' => true]);
                $count++;
            } elseif ($validated['action'] === 'deactivate') {
                if ($user->isSuperadmin() && SuperadminStepUp::isLastActive($user)) {
                    continue;
                }
                $user->update(['is_active' => false]);
                $count++;
            }
        }

        $labels = ['delete' => 'deleted', 'activate' => 'activated', 'deactivate' => 'deactivated'];

        return response()->json([
            'success' => true,
            'message' => "{$count} user(s) {$labels[$validated['action']]} successfully.",
        ]);
    }

    private function actorCanManage(User $user): bool
    {
        return $user->canBeManagedBy(auth()->user());
    }
}
