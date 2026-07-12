<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('wireschedule.table', 'wireschedule_bookings'), function (Blueprint $table) {
            $table->id();

            $table->string('event_type', 64)->index();

            // Who booked.
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('notes')->nullable();

            // The booked slot (stored in UTC) and the visitor timezone.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone', 64);
            $table->unsignedSmallInteger('duration_minutes');

            $table->string('status', 20)->default('confirmed')->index();

            // Who booked, if authenticated (respects the morph map). null = guest.
            $table->nullableMorphs('booker');

            // Event id in an external calendar, when synced.
            $table->string('remote_event_id', 191)->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();

            // Prevents double-booking the same slot for the same meeting type.
            $table->unique(['event_type', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('wireschedule.table', 'wireschedule_bookings'));
    }
};
