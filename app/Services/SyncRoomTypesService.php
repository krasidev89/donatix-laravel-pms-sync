<?php

namespace App\Services;

use App\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncRoomTypesService
{
    /**
     * Syncs room type data by given IDs or fetches them based on updatedAfter timestamp.
     *
     * @param array $roomTypeIds
     * @param string|null $updatedAfter
     */
    public function sync(array $roomTypeIds = [], ?string $updatedAfter = null): void
    {
        $baseUrl = config('pms.base_url');
        $timeout = config('pms.timeout', 10);
        $maxRetries = config('pms.max_retries', 3);

        if (empty($roomTypeIds)) {
            try {
                $response = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . '/api/room-types', [
                    'updated_at.gt' => $updatedAfter
                ]);

                $response->throw();

                $roomTypeIds = $response->json()['data'] ?? [];
            } catch (\Throwable $e) {
                Log::error('SyncRoomTypesService: Failed to fetch room type IDs - ' . $e->getMessage());
                return;
            }
        }

        if (empty($roomTypeIds)) {
            Log::info('SyncRoomTypesService: No room type IDs to process.');
            return;
        }

        Log::info("SyncRoomTypesService: Processing " . count($roomTypeIds) . " room types...");

        collect($roomTypeIds)->chunk(100)->each(function ($chunk) use ($baseUrl, $timeout, $maxRetries) {
            foreach ($chunk as $roomTypeId) {
                try {
                    $roomTypeResponse = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . "/api/room-types/{$roomTypeId}");

                    $roomTypeResponse->throw();

                    $data = $roomTypeResponse->json();

                    DB::transaction(function () use ($data) {
                        RoomType::updateOrCreate([
                            'external_id' => $data['id']
                        ], [
                            'name' => $data['name'],
                            'description' => $data['description'],
                        ]);
                    });
                } catch (\Throwable $e) {
                    Log::error("SyncRoomTypesService: Error processing room type ID {$roomTypeId} - " . $e->getMessage());
                }

                usleep(500000); // Pause 0.5s per request
            }

            sleep(1); // Pause between batches
        });

        Log::info("SyncRoomTypesService: Completed processing " . count($roomTypeIds) . " room types.");
    }
}
