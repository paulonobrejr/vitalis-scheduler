<?php

namespace Database\Seeders;

use App\Domain\Appointment\Actions\CancelAppointmentAction;
use App\Domain\Appointment\Actions\CompleteAppointmentAction;
use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\MarkNoShowAction;
use App\Domain\Appointment\Actions\RescheduleAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Actions\StartAppointmentAction;
use App\Domain\Appointment\CancellationInitiator;
use App\Models\Patient;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Cria consultas em cada status do ciclo de vida passando pelas mesmas
 * Actions usadas pela API, para que o kanban de demonstracao nasca com
 * historico de auditoria real (nao fabricado a mao) e sirva como um
 * teste de fumaca do proprio dominio.
 */
class DemoAppointmentsSeeder extends Seeder
{
    public function run(): void
    {
        $patients = Patient::all();
        $practitioners = Practitioner::all();

        if ($patients->isEmpty() || $practitioners->isEmpty()) {
            return;
        }

        $schedule = app(ScheduleAppointmentAction::class);
        $confirm = app(ConfirmAppointmentAction::class);
        $start = app(StartAppointmentAction::class);
        $complete = app(CompleteAppointmentAction::class);
        $cancel = app(CancelAppointmentAction::class);
        $noShow = app(MarkNoShowAction::class);
        $reschedule = app(RescheduleAppointmentAction::class);

        $baseDay = Carbon::now()->addWeek()->startOfWeek()->addDay(); // proxima terca-feira
        $slot = fn (int $hour) => $baseDay->copy()->setTime($hour, 0);

        $patient = fn (int $i) => $patients->get($i % $patients->count())->id;
        $practitioner = fn (int $i) => $practitioners->get($i % $practitioners->count())->id;

        // 1) Agendada, aguardando confirmacao.
        $schedule->execute($patient(0), $practitioner(0), $slot(9));

        // 2) Confirmada.
        $appointment = $schedule->execute($patient(1), $practitioner(1), $slot(10));
        $confirm->execute($appointment->id);

        // 3) Em atendimento.
        $appointment = $schedule->execute($patient(2), $practitioner(2), $slot(11));
        $confirm->execute($appointment->id);
        $start->execute($appointment->id);

        // 4) Realizada.
        $appointment = $schedule->execute($patient(3), $practitioner(0), $slot(13));
        $confirm->execute($appointment->id);
        $start->execute($appointment->id);
        $complete->execute($appointment->id);

        // 5) Cancelada com antecedencia (a consulta esta bem no futuro).
        $appointment = $schedule->execute($patient(4), $practitioner(1), $slot(14));
        $confirm->execute($appointment->id);
        $cancel->execute($appointment->id, CancellationInitiator::Patient, 'Paciente remarcou por conta própria.');

        // 6) Cancelada em cima da hora: forcamos o horario agendado para
        // poucas horas a frente do cancelamento, so para fins de demonstracao
        // visual da distincao - nao passa pela checagem de disponibilidade de
        // novo porque estamos ajustando o dado apos a Action, nao atraves dela.
        $appointment = $schedule->execute($patient(5), $practitioner(2), $slot(15));
        $confirm->execute($appointment->id);
        $appointment->forceFill(['scheduled_at' => now()->addHours(3)])->saveQuietly();
        $cancel->execute($appointment->id, CancellationInitiator::Clinic, 'Profissional indisponível por imprevisto.');

        // 7) Nao compareceu.
        $appointment = $schedule->execute($patient(6), $practitioner(0), $slot(16));
        $confirm->execute($appointment->id);
        $noShow->execute($appointment->id);

        // 8) Remarcada -> gera uma nova consulta vinculada.
        $appointment = $schedule->execute($patient(7), $practitioner(1), $slot(9));
        $confirm->execute($appointment->id);
        $reschedule->execute($appointment->id, $baseDay->copy()->addWeek()->setTime(9, 0));
    }
}
