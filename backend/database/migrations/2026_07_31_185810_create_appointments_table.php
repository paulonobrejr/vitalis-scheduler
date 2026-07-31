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

        // Arbitro final contra condicao de corrida: uma consulta so "trava" o horario do
        // profissional depois de confirmada (varias "Agendada" concorrentes podem coexistir
        // no mesmo slot ate a confirmacao). Se duas confirmacoes simultaneas passarem pela
        // checagem da aplicacao, esta constraint garante que so uma seja persistida - a outra
        // recebe uma violacao de unicidade, tratada como ScheduleConflictException.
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
