<?php

namespace App\Jobs;

use App\Services\SyncGuestsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncGuestsDataJob implements ShouldQueue
{
    use Queueable;

    protected array $guestIds = [];

    protected string $updatedAfter;

    /**
     * Create a new job instance.
     *
     * @param int|array|null $guestIds
     * @param string|null $updatedAfter
     */
    public function __construct(int|array|null $guestIds = null, ?string $updatedAfter = null)
    {
        $this->guestIds = is_array($guestIds) ? $guestIds : ($guestIds !== null ? [$guestIds] : []);

        $this->updatedAfter = $updatedAfter ?? now()->subDay()->toDateTimeString();
    }

    /**
     * Execute the job.
     * 
     * @param SyncGuestsService $syncGuestsService
     */
    public function handle(SyncGuestsService $syncGuestsService): void
    {
        $syncGuestsService->sync($this->guestIds, $this->updatedAfter);
    }
}
