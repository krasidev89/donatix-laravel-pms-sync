<?php

namespace App\Services;

use App\Models\Guest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncGuestsService
{
    /**
     * Syncs guest data by given IDs or fetches them based on updatedAfter timestamp.
     *
     * @param array $guestIds
     * @param string|null $updatedAfter
     */
    public function sync(array $guestIds = [], ?string $updatedAfter = null): void
    {
        $baseUrl = config('pms.base_url');
        $timeout = config('pms.timeout', 10);
        $maxRetries = config('pms.max_retries', 3);

        if (empty($guestIds)) {
            try {
                $response = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . '/api/guests', [
                    'updated_at.gt' => $updatedAfter
                ]);

                $response->throw();

                $guestIds = $response->json()['data'] ?? [];
            } catch (\Throwable $e) {
                Log::error('SyncGuestsService: Failed to fetch guest IDs - ' . $e->getMessage());
                return;
            }
        }

        if (empty($guestIds)) {
            Log::info('SyncGuestsService: No guest IDs to process.');
            return;
        }

        Log::info("SyncGuestsService: Processing " . count($guestIds) . " guests...");

        collect($guestIds)->chunk(100)->each(function ($chunk) use ($baseUrl, $timeout, $maxRetries) {
            foreach ($chunk as $guestId) {
                try {
                    $guestResponse = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . "/api/guests/{$guestId}");

                    $guestResponse->throw();

                    $data = $guestResponse->json();

                    DB::transaction(function () use ($data) {
                        Guest::updateOrCreate([
                            'external_id' => $data['id']
                        ], [
                            'first_name' => $data['first_name'],
                            'last_name' => $data['last_name'],
                            'email' => $data['email'],
                        ]);
                    });
                } catch (\Throwable $e) {
                    Log::error("SyncGuestsService: Error processing guest ID {$guestId} - " . $e->getMessage());
                }

                usleep(500000); // Pause 0.5 seconds between requests to respect rate limit
            }

            sleep(1); // Pause 1 second between batches
        });

        Log::info("SyncGuestsService: Completed processing " . count($guestIds) . " guests.");
    }
}
