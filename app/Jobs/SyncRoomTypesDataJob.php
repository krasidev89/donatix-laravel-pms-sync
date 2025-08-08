<?php

namespace App\Jobs;

use App\Services\SyncRoomTypesService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncRoomTypesDataJob implements ShouldQueue
{
    use Queueable;

    protected array $roomTypeIds = [];

    protected string $updatedAfter;

    /**
     * Create a new job instance.
     *
     * @param int|array|null $roomTypeIds
     * @param string|null $updatedAfter
     */
    public function __construct(int|array|null $roomTypeIds = null, ?string $updatedAfter = null)
    {
        $this->roomTypeIds = is_array($roomTypeIds) ? $roomTypeIds : ($roomTypeIds !== null ? [$roomTypeIds] : []);

        $this->updatedAfter = $updatedAfter ?? now()->subDay()->toDateTimeString();
    }

    /**
     * Execute the job.
     * 
     * @param SyncRoomTypesService $syncRoomTypesService
     */
    public function handle(SyncRoomTypesService $syncRoomTypesService): void
    {
        $syncRoomTypesService->sync($this->roomTypeIds, $this->updatedAfter);
    }
}
