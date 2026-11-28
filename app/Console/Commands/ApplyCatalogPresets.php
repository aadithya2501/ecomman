<?php

namespace App\Console\Commands;

use App\Actions\Catalogue\ApplyCatalogPreset;
use App\Models\Business;
use Illuminate\Console\Command;

final class ApplyCatalogPresets extends Command
{
    protected $signature = 'kada:apply-catalog-presets';

    protected $description = 'Give every shop the default units and categories for its type (adds only what is missing)';

    public function handle(ApplyCatalogPreset $apply): int
    {
        $count = 0;
        Business::query()->orderBy('id')->each(function (Business $business) use ($apply, &$count) {
            $apply->handle($business);
            $count++;
        });

        $this->info("Checked {$count} shops.");

        return self::SUCCESS;
    }
}
