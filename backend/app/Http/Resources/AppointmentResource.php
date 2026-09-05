<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient' => new PatientSummaryResource($this->whenLoaded('patient')),
            'practitioner' => new PractitionerResource($this->whenLoaded('practitioner')),
            'scheduled_at' => $this->scheduled_at->toIso8601String(),
            'ends_at' => $this->endsAt()->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_description' => $this->status->description(),
            // The frontend only renders the buttons the API says are allowed.
            'available_transitions' => array_map(
                fn ($s) => ['value' => $s->value, 'label' => $s->label()],
                $this->status->transitionsTo(),
            ),
            'is_final' => $this->status->isFinal(),
            'cancellation_initiator' => $this->cancellation_initiator?->value,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'is_late_cancellation' => $this->cancelled_at ? $this->isLateCancellation() : null,
            'rescheduled_from_id' => $this->rescheduled_from_id,
            'rescheduled_to_id' => $this->whenLoaded('rescheduledTo', fn () => $this->rescheduledTo?->id),
            'status_history' => AppointmentStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
