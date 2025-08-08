<?php

namespace App\Jobs;

use App\Services\SyncBookingsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncBookingsDataJob implements ShouldQueue
{
    use Queueable;

    protected array $bookingIds = [];

    protected string $updatedAfter;

    /**
     * Create a new job instance.
     *
     * @param int|array|null $bookingIds
     * @param string|null $updatedAfter
     */
    public function __construct(int|array|null $bookingIds = null, ?string $updatedAfter = null)
    {
        $this->bookingIds = is_array($bookingIds) ? $bookingIds : ($bookingIds !== null ? [$bookingIds] : []);

        $this->updatedAfter = $updatedAfter ?? now()->subDay()->toDateTimeString();
    }

    /**
     * Execute the job.
     * 
     * @param SyncBookingsService $syncBookingsService
     */
    public function handle(SyncBookingsService $syncBookingsService): void
    {
        $syncBookingsService->sync($this->bookingIds, $this->updatedAfter);
    }
}
