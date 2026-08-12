<?php

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Practitioner;
use Illuminate\Support\Facades\Process;

/**
 * Reproduz duas requisicoes de confirmacao realmente simultaneas (dois
 * processos PHP, duas conexoes de banco distintas) tentando confirmar
 * duas consultas "Agendada" diferentes para o mesmo profissional e
 * horario. Exatamente uma deve vencer - a outra deve receber o erro de
 * conflito de agenda. Ver docs/adr/0002-concorrencia-no-conflito-de-agenda.md.
 */
test('apenas uma de duas confirmacoes simultaneas para o mesmo horario vence', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $slot = Carbon\Carbon::now()->next(Carbon\Carbon::TUESDAY)->setTime(10, 0);

    $scheduler = new ScheduleAppointmentAction;
    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot);
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot);

    $command = fn (int $id) => [
        'php', 'artisan', 'appointments:confirm-cli', (string) $id,
    ];

    // Dispara os dois processos antes de esperar por qualquer um deles,
    // para que suas transacoes de banco se sobreponham no tempo de verdade.
    $processes = [
        Process::path(base_path())->timeout(30)->start($command($first->id)),
        Process::path(base_path())->timeout(30)->start($command($second->id)),
    ];

    $results = array_map(fn ($p) => $p->wait(), $processes);

    $outputs = array_map(fn ($result) => trim($result->output()), $results);

    expect($outputs)->toContain('CONFIRMED')
        ->and($outputs)->toContain('CONFLICT');

    $statuses = Appointment::query()
        ->whereKey([$first->id, $second->id])
        ->pluck('status');

    expect($statuses->filter(fn (AppointmentStatus $s) => $s === AppointmentStatus::Confirmed))->toHaveCount(1)
        ->and($statuses->filter(fn (AppointmentStatus $s) => $s === AppointmentStatus::Scheduled))->toHaveCount(1);
});

/**
 * Mesmo cenario, mas para o buraco de duplicidade: duas requisicoes de
 * agendamento realmente simultaneas (dois processos PHP) para o MESMO
 * paciente, MESMO profissional e MESMO horario. Exatamente uma deve vencer -
 * a outra deve receber o erro de duplicidade, nunca as duas com sucesso.
 */
test('apenas um de dois agendamentos simultaneos do mesmo paciente/horario vence', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $patient = Patient::factory()->create();
    $slot = Carbon\Carbon::now()->next(Carbon\Carbon::TUESDAY)->setTime(11, 0);

    $command = fn () => [
        'php', 'artisan', 'appointments:schedule-cli',
        (string) $patient->id, (string) $practitioner->id, $slot->toIso8601String(),
    ];

    $processes = [
        Process::path(base_path())->timeout(30)->start($command()),
        Process::path(base_path())->timeout(30)->start($command()),
    ];

    $results = array_map(fn ($p) => $p->wait(), $processes);

    $outputs = array_map(fn ($result) => trim($result->output()), $results);

    expect($outputs)->toContain('SCHEDULED')
        ->and($outputs)->toContain('CONFLICT');

    $count = Appointment::query()
        ->where('patient_id', $patient->id)
        ->where('practitioner_id', $practitioner->id)
        ->count();

    expect($count)->toBe(1);
});
