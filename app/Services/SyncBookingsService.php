<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatus;
use App\Models\Guest;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncBookingsService
{
    /**
     * Sync booking data by given IDs or fetch them based on updatedAfter timestamp.
     *
     * @param array $bookingIds
     * @param string|null $updatedAfter
     */
    public function sync(array $bookingIds = [], ?string $updatedAfter = null): void
    {
        $baseUrl = config('pms.base_url');
        $timeout = config('pms.timeout', 10);
        $maxRetries = config('pms.max_retries', 3);

        if (empty($bookingIds)) {
            try {
                $response = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . '/api/bookings', [
                    'updated_at.gt' => $updatedAfter
                ]);

                $response->throw();

                $bookingIds = $response->json()['data'] ?? [];
            } catch (\Throwable $e) {
                Log::error('SyncBookingsService: Failed to fetch booking IDs - ' . $e->getMessage());
                return;
            }
        }

        if (empty($bookingIds)) {
            Log::info('SyncBookingsService: No booking IDs to process.');
            return;
        }

        Log::info("SyncBookingsService: Processing " . count($bookingIds) . " bookings...");

        collect($bookingIds)->chunk(100)->each(function ($chunk) use ($baseUrl, $timeout, $maxRetries) {
            foreach ($chunk as $bookingId) {
                try {
                    $bookingResponse = Http::timeout($timeout)->retry($maxRetries, 1000)->get($baseUrl . "/api/bookings/{$bookingId}");

                    $bookingResponse->throw();

                    $data = $bookingResponse->json();

                    DB::transaction(function () use ($data) {
                        $room = $this->getOrSyncRoom($data['room_id'] ?? 0);
                        $roomType = $this->getOrSyncRoomType($data['room_type_id'] ?? 0);

                        if (!$room || !$roomType) {
                            Log::warning("SyncBookingsService: Missing room or room type for booking external_id {$data['external_id']}");
                            throw new \Exception("Missing room or room type");
                        }

                        $status = BookingStatus::updateOrCreate([
                            'name' => $data['status']
                        ]);

                        $guestIds = [];

                        foreach ($data['guest_ids'] ?? [] as $externalGuestId) {
                            if ($guest = $this->getOrSyncGuest($externalGuestId)) {
                                $guestIds[] = $guest->id;
                            }
                        }

                        Booking::updateOrCreate([
                            'external_id' => $data['external_id']
                        ], [
                            'room_id' => $room->id,
                            'room_type_id' => $roomType->id,
                            'status_id' => $status->id,
                            'notes' => $data['notes'] ?? null,
                            'arrival_date' => Carbon::parse($data['arrival_date']),
                            'departure_date' => Carbon::parse($data['departure_date']),
                        ])->guests()->sync($guestIds);
                    });
                } catch (\Throwable $e) {
                    Log::error("SyncBookingsService: Error processing booking ID {$bookingId} - " . $e->getMessage());
                }

                usleep(500000); // Pause 0.5s between requests
            }

            sleep(1); // Pause 1s between batches
        });

        Log::info("SyncBookingsService: Completed processing " . count($bookingIds) . " bookings.");
    }

    /**
     * Retrieve or sync Room by external_id.
     */
    protected function getOrSyncRoom(int $externalId): ?Room
    {
        if ($externalId <= 0) {
            return null;
        }

        if (!$room = Room::where('external_id', $externalId)->first()) {
            try {
                app(SyncRoomsService::class)->sync([$externalId]);

                $room = Room::where('external_id', $externalId)->first();
            } catch (\Throwable $e) {
                Log::error("SyncBookingsService: Failed to sync room with external_id {$externalId} - " . $e->getMessage());
                return null;
            }
        }

        return $room;
    }

    /**
     * Retrieve or sync RoomType by external_id.
     */
    protected function getOrSyncRoomType(int $externalId): ?RoomType
    {
        if ($externalId <= 0) {
            return null;
        }

        if (!$roomType = RoomType::where('external_id', $externalId)->first()) {
            try {
                app(SyncRoomTypesService::class)->sync([$externalId]);

                $roomType = RoomType::where('external_id', $externalId)->first();
            } catch (\Throwable $e) {
                Log::error("SyncBookingsService: Failed to sync room type with external_id {$externalId} - " . $e->getMessage());
                return null;
            }
        }

        return $roomType;
    }

    /**
     * Retrieve or sync Guest by external_id.
     */
    protected function getOrSyncGuest(int $externalId): ?Guest
    {
        if ($externalId <= 0) {
            return null;
        }

        if (!$guest = Guest::where('external_id', $externalId)->first()) {
            try {
                app(SyncGuestsService::class)->sync([$externalId]);

                $guest = Guest::where('external_id', $externalId)->first();
            } catch (\Throwable $e) {
                Log::error("SyncBookingsService: Failed to sync guest with external_id {$externalId} - " . $e->getMessage());
                return null;
            }
        }

        return $guest;
    }
}
