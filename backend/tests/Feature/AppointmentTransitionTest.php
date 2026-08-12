<?php

use App\Domain\Appointment\Actions\CancelAppointmentAction;
use App\Domain\Appointment\Actions\CompleteAppointmentAction;
use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\MarkNoShowAction;
use App\Domain\Appointment\Actions\RescheduleAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Actions\StartAppointmentAction;
use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\CancellationInitiator;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\InvalidTransitionException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Carbon\Carbon;

function aWeekdaySlot(int $hour = 10): Carbon
{
    return Carbon::now()->next(Carbon::TUESDAY)->setTime($hour, 0);
}

function aPractitionerWithAvailability(): Practitioner
{
    return Practitioner::factory()->withWeekdayAvailability()->create();
}

test('agendar uma consulta dentro da janela de disponibilidade tem sucesso e comeca como agendada', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    $appointment = (new ScheduleAppointmentAction)->execute(
        $patient->id,
        $practitioner->id,
        aWeekdaySlot(),
    );

    expect($appointment->status)->toBe(AppointmentStatus::Scheduled)
        ->and($appointment->statusHistories()->count())->toBe(1)
        ->and($appointment->statusHistories()->first()->to_status)->toBe(AppointmentStatus::Scheduled);
});

test('agendar fora da janela de disponibilidade do profissional falha', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    (new ScheduleAppointmentAction)->execute(
        $patient->id,
        $practitioner->id,
        aWeekdaySlot(hour: 22), // fora do expediente 08h-18h
    );
})->throws(OutsideAvailabilityException::class);

test('confirmar uma consulta agendada tem sucesso e registra o historico', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();
    $appointment = (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    $confirmed = app(ConfirmAppointmentAction::class)->execute($appointment->id);

    expect($confirmed->status)->toBe(AppointmentStatus::Confirmed);

    $lastHistory = $confirmed->statusHistories()->first();
    expect($lastHistory->from_status)->toBe(AppointmentStatus::Scheduled)
        ->and($lastHistory->to_status)->toBe(AppointmentStatus::Confirmed);
});

test('ciclo completo: agendada -> confirmada -> em atendimento -> realizada', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();
    $appointment = (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    app(ConfirmAppointmentAction::class)->execute($appointment->id);
    (new StartAppointmentAction)->execute($appointment->id);
    $completed = (new CompleteAppointmentAction)->execute($appointment->id);

    expect($completed->status)->toBe(AppointmentStatus::Completed)
        ->and($completed->statusHistories()->count())->toBe(4);
});

test('nao e possivel pular direto de agendada para em atendimento', function () {
    $appointment = Appointment::factory()->create(['status' => AppointmentStatus::Scheduled]);

    (new StartAppointmentAction)->execute($appointment->id);
})->throws(InvalidTransitionException::class);

test('estados finais nao aceitam nenhuma nova transicao', function () {
    $appointment = Appointment::factory()->completed()->create();

    app(ConfirmAppointmentAction::class)->execute($appointment->id);
})->throws(InvalidTransitionException::class);

test('cancelar registra iniciador e motivo', function () {
    $appointment = Appointment::factory()->confirmed()->create();

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Patient,
        'Imprevisto pessoal.',
    );

    expect($cancelled->status)->toBe(AppointmentStatus::Cancelled)
        ->and($cancelled->cancellation_initiator)->toBe(CancellationInitiator::Patient)
        ->and($cancelled->cancellation_reason)->toBe('Imprevisto pessoal.')
        ->and($cancelled->cancelled_at)->not->toBeNull();
});

test('cancelamento com menos de 24h de antecedencia e marcado como em cima da hora', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'scheduled_at' => now()->addHours(3),
    ]);

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Clinic,
        'Profissional indisponível.',
    );

    expect($cancelled->isLateCancellation())->toBeTrue();
});

test('cancelamento com mais de 24h de antecedencia nao e em cima da hora', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'scheduled_at' => now()->addDays(5),
    ]);

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Clinic,
        'Reorganização de agenda.',
    );

    expect($cancelled->isLateCancellation())->toBeFalse();
});

test('marcar nao compareceu so e permitido a partir de confirmada', function () {
    $appointment = Appointment::factory()->confirmed()->create();

    $result = (new MarkNoShowAction)->execute($appointment->id);

    expect($result->status)->toBe(AppointmentStatus::NoShow);
});

test('remarcar preserva o registro original e vincula a nova consulta', function () {
    $practitioner = aPractitionerWithAvailability();
    $original = Appointment::factory()->confirmed()->create([
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    $newAppointment = app(RescheduleAppointmentAction::class)->execute(
        $original->id,
        aWeekdaySlot(15),
    );

    $original->refresh();

    expect($original->status)->toBe(AppointmentStatus::Rescheduled)
        ->and($newAppointment->status)->toBe(AppointmentStatus::Scheduled)
        ->and($newAppointment->rescheduled_from_id)->toBe($original->id)
        ->and($original->rescheduledTo->id)->toBe($newAppointment->id);
});

test('rescheduled_to_id aparece na listagem da consulta remarcada, nao so ao busca-la por id', function () {
    $user = User::factory()->create();
    $practitioner = aPractitionerWithAvailability();
    $original = Appointment::factory()->confirmed()->create([
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    $newAppointment = app(RescheduleAppointmentAction::class)->execute($original->id, aWeekdaySlot(15));

    $response = $this->actingAs($user)->getJson('/api/appointments?status=rescheduled');

    $response->assertOk();
    expect($response->json('data.0.rescheduled_to_id'))->toBe($newAppointment->id);
});

test('o mesmo paciente nao pode agendar duas vezes o mesmo profissional/horario', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());
})->throws(DuplicatePatientAppointmentException::class);

test('pacientes diferentes ainda podem agendar o mesmo profissional/horario (concorrencia legitima)', function () {
    $practitioner = aPractitionerWithAvailability();
    $slot = aWeekdaySlot();

    $first = (new ScheduleAppointmentAction)->execute(Patient::factory()->create()->id, $practitioner->id, $slot);
    $second = (new ScheduleAppointmentAction)->execute(Patient::factory()->create()->id, $practitioner->id, $slot);

    expect($first->status)->toBe(AppointmentStatus::Scheduled)
        ->and($second->status)->toBe(AppointmentStatus::Scheduled)
        ->and($first->id)->not->toBe($second->id);
});

test('remarcar para um horario que colide com outra consulta ativa do mesmo paciente e bloqueado', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    $toReschedule = Appointment::factory()->confirmed()->create([
        'patient_id' => $patient->id,
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(15),
    ]);

    app(RescheduleAppointmentAction::class)->execute($toReschedule->id, aWeekdaySlot(15));
})->throws(DuplicatePatientAppointmentException::class);
