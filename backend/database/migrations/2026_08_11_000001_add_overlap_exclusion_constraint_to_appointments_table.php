<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the partial unique index (which only caught an exactly equal
 * scheduled_at) with a Postgres exclusion constraint that compares each
 * appointment's actual time range - covers partial overlap between
 * appointments of different durations. See
 * docs/adr/0005-exclusion-constraint-time-overlap.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement('DROP INDEX IF EXISTS appointments_practitioner_active_slot_unique');

        // Half-open interval ([)) so consecutive appointments (e.g.
        // 10:00-10:30 and 10:30-11:00) aren't considered overlapping.
        DB::statement(<<<'SQL'
            ALTER TABLE appointments
            ADD CONSTRAINT appointments_practitioner_active_slot_excl
            EXCLUDE USING gist (
                practitioner_id WITH =,
                tsrange(scheduled_at, scheduled_at + (duration_minutes * interval '1 minute'), '[)') WITH &&
            )
            WHERE (status IN ('confirmed', 'in_progress'))
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_practitioner_active_slot_excl');

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX appointments_practitioner_active_slot_unique
            ON appointments (practitioner_id, scheduled_at)
            WHERE status IN ('confirmed', 'in_progress')
        SQL);
    }
};
