<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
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
            ->paginate(50)
            ->withQueryString();

        $counts = [
            'all' => User::where('role', 'customer')->count(),
            'unverified' => User::where('role', 'customer')->whereNull('email_verified_at')->count(),
            'verified' => User::where('role', 'customer')->whereNotNull('email_verified_at')->count(),
            'purgeable' => $this->purgeableQuery()->count(),
        ];

        return view('admin.customers.index', compact('customers', 'counts', 'status'));
    }

    public function destroy(User $customer)
    {
        $this->assertCustomer($customer);

        if ($customer->orders()->exists()) {
            $customer->update(['is_active' => false]);

            return redirect()->route('admin.customers.index')
                ->with('success', 'This customer has orders, so the account was deactivated instead of deleted.');
        }

        $customer->forceDelete();

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer deleted.');
    }

    public function deactivate(User $customer)
    {
        $this->assertCustomer($customer);
        $customer->update(['is_active' => false]);

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer deactivated.');
    }

    public function bulk(Request $request)
    {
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

    public function purgeUnverified(Request $request)
    {
        $deleted = 0;

        $this->purgeableQuery()->orderBy('id')->chunkById(200, function ($customers) use (&$deleted) {
            foreach ($customers as $customer) {
                $customer->forceDelete();
                $deleted++;
            }
        });

        return redirect()->route('admin.customers.index', ['status' => 'unverified'])
            ->with('success', "Deleted {$deleted} unverified customer account(s) with no orders.");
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
}
