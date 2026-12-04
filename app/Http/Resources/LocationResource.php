<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a location record for the public location API.
 *
 * The same resource is used for list, options-driven detail and dropdown data,
 * so clients can rely on one consistent JSON structure.
 */
class LocationResource extends JsonResource
{
    /**
     * Serialize the four-level hierarchy plus a ready-made display label.
     *
     * sub_locations is stored as JSON and may be null for older records, hence
     * the empty-array fallback. The label joins non-empty hierarchy levels so a
     * dropdown can show one readable string. Timestamps use ISO-8601 for API
     * consumers instead of Laravel's default database format.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'county' => $this->county,
            'sub_county' => $this->sub_county,
            'division' => $this->division,
            'location' => $this->location,
            'sub_locations' => $this->sub_locations ?? [],
            'label' => collect([$this->county, $this->sub_county, $this->division, $this->location])
                ->filter()
                ->implode(' › '),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
