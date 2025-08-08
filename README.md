# Donatix Booking Sync Task

This repository contains my solution to the Donatix technical task.

The goal is to synchronize booking data from a remote Property Management System (PMS) API into a local Laravel application.

## Features

- Artisan command to sync bookings from the [PMS API](https://api.pms.donatix.info)
- Fetches and stores related rooms, room types, and guests
- **Idempotent**: safe to run multiple times using `updateOrCreate`
- **API rate limiting** handled (2 requests per second)
- **Retry logic** added on failed API calls
- Each booking sync is **wrapped in a database transaction**
- Clear console output for progress and errors
- Basic **unit test** included using Laravel's built-in testing tools

## Setup

Clone the repository and follow the steps below:

```
composer install
cp .env.example .env
php artisan key:generate
```

Edit your `.env` file and set valid database credentials:

```
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Then run the following:

```
php artisan migrate           # Run database migrations
php artisan booking-sync      # Start Booking Sync Command
php artisan test              # Run Unit Tests
```

## Queue Configuration

By default, the application expects a queue connection to dispatch jobs synchronously.

Make sure to set the following in your `.env` file for local or testing environments:

```
QUEUE_CONNECTION=sync
```

This ensures that jobs are executed immediately without needing a separate queue worker.

## Running the Sync Command

Run the following Artisan command to start syncing data from the PMS API. This command dispatches jobs to sync rooms, room types, guests, and bookings. You can optionally filter by the last updated date.

```
php artisan booking-sync {--updatedAfter="YYYY-MM-DD HH:MM:SS"}
```

The `--updatedAfter` option is optional and specifies the cutoff date/time for syncing updated records.

If omitted, the command uses the default date set in the configuration.

## PMS API Reference

API Base: [https://api.pms.donatix.info](https://api.pms.donatix.info)

**Endpoints used**:

```
GET /api/bookings
GET /api/bookings/{id}
GET /api/rooms/{id}
GET /api/room-types/{id}
GET /api/guests/{id}
```

## Technical Highlights

- **Rate Limiting**: Simple client-side throttling using a 0.5-second delay (usleep(500000)) between API requests, limiting the rate to about 2 requests per second to prevent overloading the PMS API.
- **Retry Logic**: Failed API requests are retried up to 3 times with 1-second pauses.
- **Transactions**: Each booking sync is wrapped in a DB transaction for atomicity.
- **Idempotency**: Uses updateOrCreate() for safe re-execution.
- **Error Handling**: Logs errors and continues with the next record.
- **Progress Feedback**: Console output during execution.

## Testing

A unit test (`BookingSyncTest`) is provided in `tests/Unit/`.

It validates:

- That a booking is synced and stored correctly
- That related guests, rooms, and room types are also saved
- That the sync can run repeatedly without duplicates

## License

The project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
