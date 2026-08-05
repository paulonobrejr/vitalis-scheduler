<?php

namespace App\Http\Requests\Appointment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Usada pelas transicoes sem corpo de entrada (confirm, start, complete,
 * no-show) para manter a autorizacao no mesmo lugar das demais transicoes
 * (cancel, reschedule), em vez de $this->authorize() no controller.
 */
class TransitionAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
