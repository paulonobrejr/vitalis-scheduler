<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practitioner\StorePractitionerRequest;
use App\Http\Resources\PractitionerResource;
use App\Models\Practitioner;
use Illuminate\Http\Request;

class PractitionerController extends Controller
{
    public function index(Request $request)
    {
        $practitioners = Practitioner::query()->with('availabilities')->orderBy('name')->get();

        return PractitionerResource::collection($practitioners);
    }

    public function store(StorePractitionerRequest $request)
    {
        $practitioner = Practitioner::create($request->validated());

        foreach ($request->input('availabilities', []) as $availability) {
            $practitioner->availabilities()->create($availability);
        }

        return new PractitionerResource($practitioner->load('availabilities'));
    }

    public function show(Practitioner $practitioner)
    {
        return new PractitionerResource($practitioner->load('availabilities'));
    }
}
