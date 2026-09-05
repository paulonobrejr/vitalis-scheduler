<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('practitioner_id')->constrained()->restrictOnDelete();
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('status');
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->string('cancellation_initiator')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['practitioner_id', 'scheduled_at']);
            $table->index('status');
        });

        // Final arbiter against race conditions: an appointment only "locks" the
        // practitioner's time slot once confirmed (multiple concurrent "Scheduled"
        // appointments can coexist in the same slot until confirmation). If two
        // simultaneous confirmations pass the application-level check, this
        // constraint guarantees only one is persisted - the other receives a
        // uniqueness violation, handled as a ScheduleConflictException.
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX appointments_practitioner_active_slot_unique
            ON appointments (practitioner_id, scheduled_at)
            WHERE status IN ('confirmed', 'in_progress')
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
