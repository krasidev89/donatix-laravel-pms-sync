<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingSyncTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic unit test for fetching and syncing bookings successfully.
     */
    public function test_it_fetches_and_syncs_bookings_successfully(): void
    {
        $baseUrl = config('pms.base_url');

        Http::fake([
            "{$baseUrl}/api/rooms?updated_at.gt=*" => Http::response(['data' => [101]], 200),

            "{$baseUrl}/api/rooms/101" => Http::response([
                'id' => 101,
                'number' => '101',
                'floor' => 2,
            ], 200),

            "{$baseUrl}/api/room-types?updated_at.gt=*" => Http::response(['data' => [201]], 200),

            "{$baseUrl}/api/room-types/201" => Http::response([
                'id' => 201,
                'name' => 'Deluxe King',
                'description' => 'Spacious room with king-size bed and city view',
            ], 200),

            "{$baseUrl}/api/guests?updated_at.gt=*" => Http::response(['data' => [301, 302]], 200),

            "{$baseUrl}/api/guests/301" => Http::response([
                'id' => 301,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john@example.com',
            ], 200),

            "{$baseUrl}/api/guests/302" => Http::response([
                'id' => 302,
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane@example.com',
            ], 200),

            "{$baseUrl}/api/bookings?updated_at.gt=*" => Http::response(['data' => [401]], 200),

            "{$baseUrl}/api/bookings/401" => Http::response([
                'external_id' => 'EXT-BKG-401',
                'room_id' => 101,
                'room_type_id' => 201,
                'guest_ids' => [
                    301,
                    302
                ],
                'status' => 'confirmed',
                'notes' => 'VIP guest',
                'arrival_date' => '2025-08-01',
                'departure_date' => '2025-08-05',
            ], 200),
        ]);

        $this->artisan('booking-sync')->assertExitCode(0);

        $this->assertDatabaseHas('rooms', [
            'external_id' => 101,
            'number' => '101',
            'floor' => 2,
        ]);

        $this->assertDatabaseHas('room_types', [
            'external_id' => 201,
            'name' => 'Deluxe King',
        ]);

        $this->assertDatabaseHas('guests', [
            'external_id' => 301,
            'first_name' => 'John',
        ]);

        $this->assertDatabaseHas('guests', [
            'external_id' => 302,
            'first_name' => 'Jane',
        ]);

        $this->assertDatabaseHas('bookings', [
            'external_id' => 'EXT-BKG-401',
        ]);
    }
}
