<?php

namespace App\Jobs;

use App\Services\SyncRoomsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncRoomsDataJob implements ShouldQueue
{
    use Queueable;

    protected array $roomIds = [];

    protected string $updatedAfter;

    /**
     * Create a new job instance.
     *
     * @param int|array|null $roomIds
     * @param string|null $updatedAfter
     */
    public function __construct(int|array|null $roomIds = null, ?string $updatedAfter = null)
    {
        $this->roomIds = is_array($roomIds) ? $roomIds : ($roomIds !== null ? [$roomIds] : []);

        $this->updatedAfter = $updatedAfter ?? now()->subDay()->toDateTimeString();
    }

    /**
     * Execute the job.
     * 
     * @param SyncRoomsService $syncRoomsService
     */
    public function handle(SyncRoomsService $syncRoomsService): void
    {
        $syncRoomsService->sync($this->roomIds, $this->updatedAfter);
    }
}
