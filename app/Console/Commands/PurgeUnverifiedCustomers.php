<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PurgeUnverifiedCustomers extends Command
{
    protected $signature = 'customers:purge-unverified
                            {--hours=24 : Only delete unverified accounts older than this many hours}
                            {--force : Delete matching accounts immediately}';

    protected $description = 'Delete unverified customer accounts that never placed an order';

    public function handle(): int
    {
        $hours = max(0, (int) $this->option('hours'));

        $query = User::query()
            ->where('role', 'customer')
            ->whereNull('email_verified_at')
            ->whereDoesntHave('orders')
            ->when(! $this->option('force'), function ($query) use ($hours) {
                $query->where('created_at', '<=', now()->subHours($hours));
            });

        $count = (clone $query)->count();

        if ($count === 0) {
            $this->info('No unverified customer accounts to delete.');

            return Command::SUCCESS;
        }

        $query->orderBy('id')->chunkById(200, function ($customers) {
            foreach ($customers as $customer) {
                $customer->forceDelete();
            }
        });

        $this->info("Deleted {$count} unverified customer account(s).");

        return Command::SUCCESS;
    }
}
