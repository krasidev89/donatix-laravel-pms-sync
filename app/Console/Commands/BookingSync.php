<?php

namespace App\Console\Commands;

use App\Jobs\SyncBookingsDataJob;
use App\Jobs\SyncGuestsDataJob;
use App\Jobs\SyncRoomsDataJob;
use App\Jobs\SyncRoomTypesDataJob;
use Illuminate\Console\Command;

class BookingSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * --updatedAfter: опционален параметър за дата (формат 'Y-m-d H:i:s')
     *
     * @var string
     */
    protected $signature = 'booking-sync {--updatedAfter=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronizes bookings from an external API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting full PMS data sync...');

        $updatedAfter = $this->option('updatedAfter') ?? config('pms.updated_after');

        $this->info("Syncing rooms updated after {$updatedAfter}...");
        dispatch(new SyncRoomsDataJob(null, $updatedAfter));

        $this->info("Syncing room types updated after {$updatedAfter}...");
        dispatch(new SyncRoomTypesDataJob(null, $updatedAfter));

        $this->info("Syncing guests updated after {$updatedAfter}...");
        dispatch(new SyncGuestsDataJob(null, $updatedAfter));

        $this->info("Syncing bookings updated after {$updatedAfter}...");
        dispatch(new SyncBookingsDataJob(null, $updatedAfter));

        $this->info('PMS data synchronization completed!');
    }
}
