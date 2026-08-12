<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Confirma uma consulta - o ponto do ciclo de vida onde o conflito de
 * agenda e de fato arbitrado. Ver docs/adr/0002-concorrencia-no-conflito-de-agenda.md
 * e docs/adr/0005-exclusion-constraint-sobreposicao-de-horarios.md para a
 * explicacao completa da estrategia de dupla camada usada aqui: checagem
 * otimista (lockForUpdate) + exclusion constraint no banco como arbitro
 * final para o caso de "phantom read" entre duas consultas que ainda nao
 * existiam como confirmadas quando cada transacao leu o estado.
 */
class ConfirmAppointmentAction extends TransitionAction
{
    /**
     * SQLSTATE do Postgres para exclusion_violation (constraint EXCLUDE) e
     * unique_violation - ambos significam "outra consulta ja ocupa esse
     * intervalo", so mudam pelo tipo de constraint que os detectou.
     */
    private const CONFLICT_SQLSTATES = ['23P01', '23505'];

    public function __construct(private readonly AppointmentNotifier $notifier)
    {
    }

    public function execute(int $appointmentId, ?int $changedByUserId = null): Appointment
    {
        // 3 tentativas: uma exclusion constraint via GiST (ao contrario de um
        // unique index simples) pode fazer duas transacoes concorrentes se
        // travarem mutuamente ao checar sobreposicao (SQLSTATE 40P01,
        // "deadlock detected") - o Postgres aborta uma das duas para destravar.
        // O Laravel detecta esse SQLSTATE e reexecuta a closure automaticamente;
        // no reexecução, a checagem otimista abaixo ja ve a consulta vencedora
        // como confirmada e retorna o conflito corretamente pela via normal.
        $appointment = DB::transaction(function () use ($appointmentId, $changedByUserId) {
            $appointment = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($appointment, AppointmentStatus::Confirmed);

            $endsAt = $appointment->endsAt();

            // Sobreposicao de intervalos classica: [inicio1, fim1) e
            // [inicio2, fim2) se cruzam se inicio1 < fim2 E inicio2 < fim1.
            $conflict = Appointment::query()
                ->where('practitioner_id', $appointment->practitioner_id)
                ->where('id', '!=', $appointment->id)
                ->whereIn('status', array_map(fn (AppointmentStatus $s) => $s->value, AppointmentStatus::conflictingStates()))
                ->where('scheduled_at', '<', $endsAt)
                ->whereRaw("scheduled_at + (duration_minutes * interval '1 minute') > ?", [$appointment->scheduled_at])
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new ScheduleConflictException();
            }

            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Confirmed;

            try {
                $appointment->save();
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? $e->getCode();

                if (! in_array($sqlState, self::CONFLICT_SQLSTATES, true)) {
                    throw $e;
                }

                // Nenhuma das duas consultas concorrentes tinha status "confirmed"
                // no momento da checagem acima (ambas ainda "scheduled"), entao a
                // consulta de conflito nao encontrou nada para travar. A exclusion
                // constraint do banco e quem realmente arbitra esse caso.
                throw new ScheduleConflictException();
            }

            return $appointment->fresh();
        }, 3);

        // Disparada apos o commit: uma falha no envio nunca deve reverter a
        // confirmacao, e o job so entra na fila se a transacao realmente vingou.
        $this->notifier->notifyStatusChanged($appointment);

        return $appointment;
    }
}
