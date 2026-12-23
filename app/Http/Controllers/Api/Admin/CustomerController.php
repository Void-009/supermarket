<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('manage_users'), 403, 'You do not have permission to manage customers.');

        $status = $request->string('status')->toString();

        $customers = User::query()
            ->where('role', 'customer')
            ->withCount('orders')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($status === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(min(max((int) $request->input('per_page', 25), 1), 100));

        return response()->json([
            'success' => true,
            'customers' => collect($customers->items())->map(fn (User $user) => $this->presentCustomer($user)),
            'counts' => [
                'all' => User::where('role', 'customer')->count(),
                'unverified' => User::where('role', 'customer')->whereNull('email_verified_at')->count(),
                'verified' => User::where('role', 'customer')->whereNotNull('email_verified_at')->count(),
                'purgeable' => $this->purgeableQuery()->count(),
            ],
            'pagination' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function destroy(User $customer): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('manage_users'), 403, 'You do not have permission to manage customers.');
        $this->assertCustomer($customer);

        if ($customer->orders()->exists()) {
            $customer->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'This customer has orders, so the account was deactivated instead of deleted.',
            ]);
        }

        $customer->forceDelete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted.',
        ]);
    }

    public function deactivate(User $customer): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('manage_users'), 403, 'You do not have permission to manage customers.');
        $this->assertCustomer($customer);
        $customer->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Customer deactivated.',
        ]);
    }

    public function bulk(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('manage_users'), 403, 'You do not have permission to manage customers.');

        $validated = $request->validate([
            'action' => 'required|in:delete,deactivate',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        $customers = User::where('role', 'customer')
            ->whereIn('id', $validated['ids'])
            ->withCount('orders')
            ->get();

        $count = 0;

        foreach ($customers as $customer) {
            if ($validated['action'] === 'deactivate' || $customer->orders_count > 0) {
                $customer->update(['is_active' => false]);
            } else {
                $customer->forceDelete();
            }
            $count++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} customer account(s) updated.",
        ]);
    }

    public function purgeUnverified(): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('manage_users'), 403, 'You do not have permission to manage customers.');

        $deleted = 0;

        $this->purgeableQuery()->orderBy('id')->chunkById(200, function ($customers) use (&$deleted) {
            foreach ($customers as $customer) {
                $customer->forceDelete();
                $deleted++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Deleted {$deleted} unverified customer account(s) with no orders.",
            'deleted' => $deleted,
        ]);
    }

    private function purgeableQuery()
    {
        return User::query()
            ->where('role', 'customer')
            ->whereNull('email_verified_at')
            ->whereDoesntHave('orders');
    }

    private function assertCustomer(User $customer): void
    {
        abort_unless($customer->role === 'customer', 404);
    }

    private function presentCustomer(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => (bool) $user->is_active,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
            'orders_count' => $user->orders_count ?? 0,
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
