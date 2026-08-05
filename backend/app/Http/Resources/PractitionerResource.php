<?php

namespace App\Http\Resources;

use App\Models\Practitioner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Practitioner
 */
class PractitionerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'specialty' => $this->specialty,
            'availabilities' => $this->whenLoaded('availabilities', fn () => $this->availabilities->map(fn ($a) => [
                'weekday' => $a->weekday,
                'starts_at' => substr($a->starts_at, 0, 5),
                'ends_at' => substr($a->ends_at, 0, 5),
            ])),
        ];
    }
}
