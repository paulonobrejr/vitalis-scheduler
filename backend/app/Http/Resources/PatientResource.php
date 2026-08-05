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
     * Minimizacao de dados exigida pela LGPD (art. 5o, II): o CPF completo
     * so e exposto para a recepcao, que administra o cadastro. Qualquer
     * outro papel autenticado (ex: profissional) recebe o CPF mascarado -
     * suficiente para conferencia visual, sem expor o dado por completo.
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
