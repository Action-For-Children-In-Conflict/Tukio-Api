<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes a girl (beneficiary) record for every girls API response.
 *
 * The payload combines identity and parent contact details with placement,
 * creator audit data and the champion assignment used for access control.
 */
class GirlResource extends JsonResource
{
    /**
     * Serialize beneficiary fields plus optional placement and user relations.
     *
     * location_id and school_id are returned alongside the nested objects so a
     * client can either display the full hierarchy or use the IDs in filters.
     * creator and champion are intentionally compact (id, name, role) instead
     * of full UserResources, avoiding exposure of unnecessary user data.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unique_code' => $this->unique_code,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'location_id' => $this->location_id,
            'school_id' => $this->school_id,
            'parent_name' => $this->parent_name,
            'parent_phonenumber' => $this->parent_phonenumber,
            'created_by' => $this->created_by,
            'champion_id' => $this->champion_id,
            'is_active' => (bool) $this->is_active,
            'assigned_by' => $this->assigned_by,
            'assigned_at' => $this->assigned_at?->toIso8601String(),
            'location' => $this->location ? new LocationResource($this->location) : null,
            'school' => $this->school ? new SchoolResource($this->school) : null,
            'creator' => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'role' => $this->creator->role?->value,
            ] : null,
            'assigner' => $this->assigner ? ['id' => $this->assigner->id,                 'name' => $this->assigner->name,                 'role' => $this->assigner->role?->value] : null,
            'champion' => $this->champion ? [
                'id' => $this->champion->id,
                'name' => $this->champion->name,
                'role' => $this->champion->role?->value,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
