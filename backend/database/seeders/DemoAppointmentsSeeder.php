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
 * Creates appointments in every lifecycle status by going through the same
 * Actions used by the API, so the demo kanban is born with a real audit
 * trail (not hand-crafted) and doubles as a smoke test of the domain itself.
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

        $baseDay = Carbon::now()->addWeek()->startOfWeek()->addDay(); // next Tuesday
        $slot = fn (int $hour) => $baseDay->copy()->setTime($hour, 0);

        $patient = fn (int $i) => $patients->get($i % $patients->count())->id;
        $practitioner = fn (int $i) => $practitioners->get($i % $practitioners->count())->id;

        // 1) Scheduled, awaiting confirmation.
        $schedule->execute($patient(0), $practitioner(0), $slot(9));

        // 2) Confirmed.
        $appointment = $schedule->execute($patient(1), $practitioner(1), $slot(10));
        $confirm->execute($appointment->id);

        // 3) In progress.
        $appointment = $schedule->execute($patient(2), $practitioner(2), $slot(11));
        $confirm->execute($appointment->id);
        $start->execute($appointment->id);

        // 4) Completed.
        $appointment = $schedule->execute($patient(3), $practitioner(0), $slot(13));
        $confirm->execute($appointment->id);
        $start->execute($appointment->id);
        $complete->execute($appointment->id);

        // 5) Cancelled with notice (the appointment is well into the future).
        $appointment = $schedule->execute($patient(4), $practitioner(1), $slot(14));
        $confirm->execute($appointment->id);
        $cancel->execute($appointment->id, CancellationInitiator::Patient, 'Patient rescheduled on their own.');

        // 6) Cancelled last minute: we force the scheduled time to a few
        // hours ahead of the cancellation, purely to visually demonstrate the
        // distinction - it doesn't go through the availability check again
        // because we're adjusting the data after the Action, not through it.
        $appointment = $schedule->execute($patient(5), $practitioner(2), $slot(15));
        $confirm->execute($appointment->id);
        $appointment->forceFill(['scheduled_at' => now()->addHours(3)])->saveQuietly();
        $cancel->execute($appointment->id, CancellationInitiator::Clinic, 'Practitioner unavailable due to an emergency.');

        // 7) No-show.
        $appointment = $schedule->execute($patient(6), $practitioner(0), $slot(16));
        $confirm->execute($appointment->id);
        $noShow->execute($appointment->id);

        // 8) Rescheduled -> generates a new linked appointment.
        $appointment = $schedule->execute($patient(7), $practitioner(1), $slot(9));
        $confirm->execute($appointment->id);
        $reschedule->execute($appointment->id, $baseDay->copy()->addWeek()->setTime(9, 0));
    }
}
