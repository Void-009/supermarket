<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;

class NormalizeItemNames extends Command
{
    protected $signature = 'items:normalize-names {--dry-run : Show how many names would change without writing}';

    protected $description = 'Collapse repeated spaces in item names so shop search can find them';

    public function handle(): int
    {
        $changed = 0;
        $dryRun = (bool) $this->option('dry-run');

        Item::query()->orderBy('id')->chunkById(500, function ($items) use (&$changed, $dryRun) {
            foreach ($items as $item) {
                $name = Item::collapseWhitespace($item->name);
                $display = $item->display_name !== null
                    ? Item::collapseWhitespace($item->display_name)
                    : null;
                $display = $display === '' ? null : $display;

                $dirty = [];
                if ($name !== '' && $name !== (string) $item->name) {
                    $dirty['name'] = $name;
                }
                if ($display !== $item->display_name) {
                    $dirty['display_name'] = $display;
                }

                if ($dirty === []) {
                    continue;
                }

                $changed++;
                if (! $dryRun) {
                    $item->forceFill($dirty)->save();
                }
            }
        });

        $this->info(($dryRun ? 'Would update ' : 'Updated ').$changed.' item name(s).');

        return self::SUCCESS;
    }
}
