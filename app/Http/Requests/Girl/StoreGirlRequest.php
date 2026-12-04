<?php

namespace App\Http\Requests\Girl;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a girl (beneficiary).
 *
 * Authentication and role checks happen in middleware and GirlController.
 * This request only guarantees that client-supplied fields are well formed and
 * reference existing records; ownership (created_by) is assigned server-side.
 */
class StoreGirlRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define create rules for beneficiary identity, placement and parent data.
     *
     * unique_code must be globally unique because it is the external identifier
     * used to find a beneficiary. location_id and school_id are optional so a
     * girl can be registered before her placement is confirmed.
     *
     * created_by is intentionally absent here: GirlController sets it from the
     * authenticated token owner to prevent forged ownership.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unique_code' => ['required', 'string', 'max:100', 'unique:girls,unique_code'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'parent_name' => ['required', 'string', 'max:255'],
            'parent_phonenumber' => ['required', 'string', 'max:50'],
        ];
    }
}
