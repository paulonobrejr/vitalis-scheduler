<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A constraint de sobreposicao existente (2026_08_11_000001) so protege o
 * profissional a partir de "confirmed"/"in_progress" - varias "Scheduled"
 * concorrentes de PACIENTES DIFERENTES podem coexistir de proposito (duas
 * pessoas concorrendo pelo mesmo horario popular). O buraco real e o MESMO
 * paciente conseguir duas solicitacoes "Agendada" identicas com o mesmo
 * profissional no mesmo horario - isso nao e concorrencia legitima, e
 * duplicidade. Esta constraint cobre exatamente esse caso, incluindo
 * "scheduled" no filtro de status.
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
