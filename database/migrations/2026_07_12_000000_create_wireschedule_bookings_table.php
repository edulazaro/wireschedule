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

            // Quién reserva.
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('notes')->nullable();

            // El hueco reservado (guardado en UTC) y la zona del visitante.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone', 64);
            $table->unsignedSmallInteger('duration_minutes');

            $table->string('status', 20)->default('confirmed')->index();

            // Quién reserva, si está autenticado (respeta el morph map). null = invitado.
            $table->nullableMorphs('booker');

            // Id del evento en el calendario externo (Google, etc.), cuando se sincronice.
            $table->string('remote_event_id', 191)->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();

            // Evita doble reserva del mismo hueco para el mismo tipo de reunión.
            $table->unique(['event_type', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('wireschedule.table', 'wireschedule_bookings'));
    }
};
