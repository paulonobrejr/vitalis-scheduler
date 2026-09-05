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

        // rescheduledTo is also eager-loaded here (not just in show()) -
        // without this, whenLoaded() in AppointmentResource omits
        // rescheduled_to_id whenever the rescheduled appointment shows up in
        // a listing, breaking traceability between the old and new
        // appointment.
        $query = Appointment::query()->with(['patient', 'practitioner', 'rescheduledTo']);

        // Access minimization: a practitioner only sees their own schedule,
        // not the whole clinic's.
        if ($request->user()->isPractitioner()) {
            $query->where('practitioner_id', $request->user()->practitioner_id);
        }

        // Accepts one or more comma-separated statuses (e.g.
        // "scheduled,confirmed,in_progress") - the frontend's active board and
        // history each use this to request their own status slice in a
        // single paginated request.
        if ($statuses = array_filter(explode(',', (string) $request->query('status')))) {
            $query->whereIn('status', $statuses);
        }

        if ($practitionerId = $request->query('practitioner_id')) {
            $query->where('practitioner_id', $practitionerId);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('scheduled_at', $date);
        }

        // Defensive cap against abuse (?per_page=100000) - 100 is generous
        // enough for the active appointments board (see AppointmentsStore in
        // the frontend), the only consumer that requests a large page.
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
