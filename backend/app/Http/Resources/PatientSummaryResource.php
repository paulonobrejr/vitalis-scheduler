<?php

namespace App\Http\Resources;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representacao minima do paciente para contextos que so precisam
 * identifica-lo visualmente (board/lista/agenda de consultas). Minimizacao
 * de dados exigida pela LGPD (art. 5o, II e art. 6o, III): CPF, telefone,
 * e-mail e data de nascimento nao sao usados em nenhuma tela que consome
 * consultas, entao nao ha motivo para trafega-los aqui - quem precisa do
 * cadastro completo do paciente usa PatientResource via GET /patients(/{id}).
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
