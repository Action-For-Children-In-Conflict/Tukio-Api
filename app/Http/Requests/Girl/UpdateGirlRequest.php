<?php

namespace App\Http\Requests\Girl;

use App\Models\Girl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for partially updating a girl (beneficiary).
 *
 * The route supplies the Girl instance; this request only validates fields the
 * client actually sends. Ownership and role checks stay in GirlController, and
 * created_by is not updatable so ownership cannot be reassigned via the API.
 */
class UpdateGirlRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define partial-update rules for the route-bound girl.
     *
     * "sometimes" means an omitted field keeps its stored value, while fields
     * that are present may not be blank. The unique code rule ignores the
     * current girl so submitting her existing code is still valid.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Girl $girl */
        $girl = $this->route('girl');

        return [
            'unique_code' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('girls', 'unique_code')->ignore($girl->id),
            ],
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'location_id' => ['sometimes', 'nullable', 'integer', 'exists:locations,id'],
            'school_id' => ['sometimes', 'nullable', 'integer', 'exists:schools,id'],
            'parent_name' => ['sometimes', 'required', 'string', 'max:255'],
            'parent_phonenumber' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
