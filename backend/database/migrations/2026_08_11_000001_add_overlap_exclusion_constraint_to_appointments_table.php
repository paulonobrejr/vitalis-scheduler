<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Substitui o unique index parcial (que so pegava scheduled_at exatamente
 * igual) por uma exclusion constraint do Postgres que compara o range de
 * tempo real de cada consulta - cobre sobreposicao parcial entre consultas
 * de duracoes diferentes. Ver docs/adr/0005-exclusion-constraint-sobreposicao-de-horarios.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement('DROP INDEX IF EXISTS appointments_practitioner_active_slot_unique');

        // Intervalo semiaberto ([)) para que consultas consecutivas (ex:
        // 10:00-10:30 e 10:30-11:00) nao sejam consideradas sobrepostas.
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
