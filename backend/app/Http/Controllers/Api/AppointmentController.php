<?php

namespace App\Http\Controllers\Api;

use App\Domain\Appointment\Actions\CancelAppointmentAction;
use App\Domain\Appointment\Actions\CompleteAppointmentAction;
use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\MarkNoShowAction;
use App\Domain\Appointment\Actions\RescheduleAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Actions\StartAppointmentAction;
use App\Domain\Appointment\CancellationInitiator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\CancelAppointmentRequest;
use App\Http\Requests\Appointment\RescheduleAppointmentRequest;
use App\Http\Requests\Appointment\ScheduleAppointmentRequest;
use App\Http\Requests\Appointment\TransitionAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Appointment::class);

        // rescheduledTo tambem eager-loaded aqui (nao so em show()) - sem
        // isso, whenLoaded() no AppointmentResource omite rescheduled_to_id
        // sempre que a consulta remarcada aparece numa listagem, quebrando a
        // rastreabilidade entre a consulta antiga e a nova.
        $query = Appointment::query()->with(['patient', 'practitioner', 'rescheduledTo']);

        // Minimizacao de acesso: o profissional so enxerga a propria agenda,
        // nao a de toda a clinica.
        if ($request->user()->isPractitioner()) {
            $query->where('practitioner_id', $request->user()->practitioner_id);
        }

        // Aceita um ou mais status separados por virgula (ex:
        // "scheduled,confirmed,in_progress") - o board ativo e o historico
        // do frontend usam isso para pedir cada um seu proprio recorte de
        // status numa unica requisicao paginada.
        if ($statuses = array_filter(explode(',', (string) $request->query('status')))) {
            $query->whereIn('status', $statuses);
        }

        if ($practitionerId = $request->query('practitioner_id')) {
            $query->where('practitioner_id', $practitionerId);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('scheduled_at', $date);
        }

        // Teto defensivo contra abuso (?per_page=100000) - 100 e generoso o
        // suficiente para o board de consultas ativas (ver AppointmentsStore
        // no frontend), que e o unico consumidor que pede uma pagina grande.
        $perPage = min((int) $request->query('per_page', 20), 100);

        $appointments = $query->orderBy('scheduled_at')->paginate($perPage)->withQueryString();

        return AppointmentResource::collection($appointments);
    }

    public function show(Request $request, Appointment $appointment)
    {
        $this->authorize('view', $appointment);

        $appointment->load(['patient', 'practitioner', 'statusHistories.changedBy', 'rescheduledTo']);

        return new AppointmentResource($appointment);
    }

    public function store(ScheduleAppointmentRequest $request, ScheduleAppointmentAction $action)
    {
        $appointment = $action->execute(
            $request->integer('patient_id'),
            $request->integer('practitioner_id'),
            Carbon::parse($request->input('scheduled_at')),
            $request->integer('duration_minutes') ?: null,
        );

        return new AppointmentResource($appointment->load(['patient', 'practitioner']));
    }

    public function confirm(TransitionAppointmentRequest $request, Appointment $appointment, ConfirmAppointmentAction $action)
    {
        $result = $action->execute($appointment->id, $request->user()->id);

        return new AppointmentResource($result->load(['patient', 'practitioner']));
    }

    public function start(TransitionAppointmentRequest $request, Appointment $appointment, StartAppointmentAction $action)
    {
        $result = $action->execute($appointment->id, $request->user()->id);

        return new AppointmentResource($result->load(['patient', 'practitioner']));
    }

    public function complete(TransitionAppointmentRequest $request, Appointment $appointment, CompleteAppointmentAction $action)
    {
        $result = $action->execute($appointment->id, $request->user()->id);

        return new AppointmentResource($result->load(['patient', 'practitioner']));
    }

    public function noShow(TransitionAppointmentRequest $request, Appointment $appointment, MarkNoShowAction $action)
    {
        $result = $action->execute($appointment->id, $request->user()->id);

        return new AppointmentResource($result->load(['patient', 'practitioner']));
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment, CancelAppointmentAction $action)
    {
        $result = $action->execute(
            $appointment->id,
            CancellationInitiator::from($request->string('initiator')->toString()),
            $request->string('reason')->toString(),
            $request->user()->id,
        );

        return new AppointmentResource($result->load(['patient', 'practitioner']));
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, RescheduleAppointmentAction $action)
    {
        $newAppointment = $action->execute(
            $appointment->id,
            Carbon::parse($request->input('scheduled_at')),
            $request->user()->id,
        );

        return new AppointmentResource($newAppointment->load(['patient', 'practitioner']));
    }
}
