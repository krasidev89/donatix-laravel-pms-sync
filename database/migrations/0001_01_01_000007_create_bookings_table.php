<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('external_id');
            $table->foreignId('room_id')->constrained()
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreignId('room_type_id')->constrained()
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreignId('status_id')->constrained('booking_statuses')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->date('arrival_date');
            $table->date('departure_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
