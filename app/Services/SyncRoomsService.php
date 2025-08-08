<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncRoomsService
{
    /**
     * Syncs room data by given IDs or fetches them based on updatedAfter timestamp.
     *
     * @param array $roomIds.
     * @param string|null $updatedAfter
     */
    public function sync(array $roomIds = [], ?string $updatedAfter = null): void
    {
        $baseUrl = config('pms.base_url');
        $timeout = config('pms.timeout', 10);
        $maxRetries = config('pms.max_retries', 3);

        if (empty($roomIds)) {
            try {
                $response = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . '/api/rooms', [
                    'updated_at.gt' => $updatedAfter
                ]);

                $response->throw();

                $roomIds = $response->json()['data'] ?? [];
            } catch (\Throwable $e) {
                Log::error('SyncRoomsService: Failed to fetch room IDs - ' . $e->getMessage());
                return;
            }
        }

        if (empty($roomIds)) {
            Log::info('SyncRoomsService: No room IDs to process.');
            return;
        }

        Log::info("SyncRoomsService: Processing " . count($roomIds) . " rooms...");

        collect($roomIds)->chunk(100)->each(function ($chunk) use ($baseUrl, $timeout, $maxRetries) {
            foreach ($chunk as $roomId) {
                try {
                    $roomResponse = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . "/api/rooms/{$roomId}");

                    $roomResponse->throw();

                    $data = $roomResponse->json();

                    DB::transaction(function () use ($data) {
                        Room::updateOrCreate([
                            'external_id' => $data['id']
                        ], [
                            'number' => $data['number'],
                            'floor' => $data['floor'],
                        ]);
                    });
                } catch (\Throwable $e) {
                    Log::error("SyncRoomsService: Error processing room ID {$roomId} - " . $e->getMessage());
                }

                usleep(500000); // 0.5s pause
            }

            sleep(1); // 1s between chunks
        });

        Log::info("SyncRoomsService: Completed processing of " . count($roomIds) . " rooms.");
    }
}
