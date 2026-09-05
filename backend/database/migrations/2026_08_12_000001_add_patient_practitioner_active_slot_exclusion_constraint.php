<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The existing overlap constraint (2026_08_11_000001) only protects the
 * practitioner starting from "confirmed"/"in_progress" - multiple concurrent
 * "Scheduled" appointments from DIFFERENT PATIENTS can coexist on purpose
 * (two people competing for the same popular time slot). The real gap is the
 * SAME patient getting two identical "Scheduled" requests with the same
 * practitioner at the same time - that's not legitimate concurrency, it's
 * duplication. This constraint covers exactly that case, including
 * "scheduled" in the status filter.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE appointments
            ADD CONSTRAINT appointments_patient_practitioner_active_slot_excl
            EXCLUDE USING gist (
                patient_id WITH =,
                practitioner_id WITH =,
                tsrange(scheduled_at, scheduled_at + (duration_minutes * interval '1 minute'), '[)') WITH &&
            )
            WHERE (status IN ('scheduled', 'confirmed', 'in_progress'))
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_patient_practitioner_active_slot_excl');
    }
};
