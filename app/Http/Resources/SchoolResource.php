<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a school record for list, detail and create/update responses.
 *
 * Keeping one resource for all school endpoints means clients always receive
 * the same fields, including the partner flag and the nested location.
 */
class SchoolResource extends JsonResource
{
    /**
     * Serialize school identity, hierarchy, partner status and linked location.
     *
     * The controller eager loads the location relation before using this
     * resource. location is null when a school has not been linked yet, and the
     * explicit boolean cast keeps is_partner consistent across database drivers.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'county' => $this->county,
            'sub_county' => $this->sub_county,
            'location_id' => $this->location_id,
            'is_partner' => (bool) $this->is_partner,
            'location' => $this->location ? new LocationResource($this->location) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
