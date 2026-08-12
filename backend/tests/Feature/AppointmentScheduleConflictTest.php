<?php

use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Models\Patient;

/**
 * Prova que a exclusion constraint (docs/adr/0005) cobre sobreposicao real
 * de horario, nao so o mesmo scheduled_at exato - a limitacao que a ADR
 * 0002 documentava como conhecida.
 */
test('confirmar uma consulta que sobrepoe parcialmente outra ja confirmada gera conflito', function () {
    $practitioner = aPractitionerWithAvailability();
    $scheduler = new ScheduleAppointmentAction();
    $confirmer = new ConfirmAppointmentAction(app(\App\Domain\Notification\Contracts\AppointmentNotifier::class));

    $slot = aWeekdaySlot(10);

    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot, 30);
    $confirmer->execute($first->id);

    // Comeca 15 minutos depois da primeira (10:15), mas ainda dentro do
    // intervalo 10:00-10:30 ja confirmado.
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot->copy()->addMinutes(15), 30);

    expect(fn () => $confirmer->execute($second->id))
        ->toThrow(ScheduleConflictException::class);
});

test('confirmar duas consultas consecutivas sem sobreposicao funciona normalmente', function () {
    $practitioner = aPractitionerWithAvailability();
    $scheduler = new ScheduleAppointmentAction();
    $confirmer = new ConfirmAppointmentAction(app(\App\Domain\Notification\Contracts\AppointmentNotifier::class));

    $slot = aWeekdaySlot(10);

    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot, 30);
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot->copy()->addMinutes(30), 30);

    $confirmer->execute($first->id);
    $confirmedSecond = $confirmer->execute($second->id);

    expect($confirmedSecond->status)->toBe(\App\Domain\Appointment\AppointmentStatus::Confirmed);
});
