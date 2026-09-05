<?php

namespace App\Http\Resources;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Minimal patient representation for contexts that only need to identify
 * them visually (appointments board/list/agenda). Data minimization required
 * by LGPD (Brazil's data protection law, art. 5, II and art. 6, III): CPF,
 * phone, email and birth date are not used on any screen that consumes
 * appointments, so there's no reason to send them here - anyone who needs
 * the patient's full record uses PatientResource via GET /patients(/{id}).
 *
 * @mixin Patient
 */
class PatientSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
