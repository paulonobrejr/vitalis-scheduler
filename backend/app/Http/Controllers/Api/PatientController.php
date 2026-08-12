<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Patient\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        $query = Patient::query()->orderBy('name');

        // Minimizacao de acesso, espelhando AppointmentController::index: o
        // profissional so enxerga pacientes com quem tem (ou teve) consulta,
        // nao o cadastro inteiro da clinica.
        if ($request->user()->isPractitioner()) {
            $query->whereHas(
                'appointments',
                fn ($q) => $q->where('practitioner_id', $request->user()->practitioner_id),
            );
        }

        $patients = $query->paginate(20);

        return PatientResource::collection($patients);
    }

    public function store(StorePatientRequest $request)
    {
        $patient = Patient::create($request->validated());

        return new PatientResource($patient);
    }

    public function show(Patient $patient)
    {
        $this->authorize('view', $patient);

        return new PatientResource($patient);
    }
}
