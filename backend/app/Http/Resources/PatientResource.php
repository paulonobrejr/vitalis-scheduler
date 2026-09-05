<?php

namespace App\Http\Resources;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Patient
 */
class PatientResource extends JsonResource
{
    /**
     * Data minimization required by LGPD (Brazil's data protection law,
     * art. 5, II): the full CPF is only exposed to reception, which manages
     * the registry. Any other authenticated role (e.g. practitioner) gets
     * the masked CPF - enough for visual verification, without exposing the
     * full value.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canViewFullCpf = $request->user()?->isReception() ?? false;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'cpf' => $canViewFullCpf ? $this->cpf : $this->maskedCpf(),
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_date' => $this->birth_date->toDateString(),
        ];
    }
}
