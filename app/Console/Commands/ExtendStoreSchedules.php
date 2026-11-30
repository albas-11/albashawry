<?php

namespace App\Console\Commands;

use App\Services\StoreScheduleBuilder;
use Illuminate\Console\Command;

class ExtendStoreSchedules extends Command
{
    protected $signature = 'stores:extend-schedules';

    protected $description = 'Fill the booking calendar of every configured branch (config/store_schedules.php)';

    public function handle(StoreScheduleBuilder $builder): int
    {
        $changed = $builder->extendAll();

        $this->info("Done: {$changed} branch(es) updated.");

        return self::SUCCESS;
    }
}