<?php

namespace App\Http\Requests\School;

use App\Models\Location;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the payload for creating a school.
 *
 * Authentication and the Admin/superadmin role are enforced by route middleware.
 * This request focuses on data integrity: a school name must be unique inside
 * its county/sub-county, and an optional location must sit in that same area.
 */
class StoreSchoolRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define the required create fields and their database constraints.
     *
     * The unique rule is scoped to county and sub-county so two different
     * sub-counties may legitimately have a school with the same name.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('schools', 'name')
                    ->where('county', $this->input('county'))
                    ->where('sub_county', $this->input('sub_county')),
            ],
            'county' => ['required', 'string', 'max:100'],
            'sub_county' => ['required', 'string', 'max:100'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'is_partner' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Check hierarchy consistency after the base rules have passed.
     *
     * An after callback is used because the comparison depends on several
     * fields together. It skips work when other validation already failed or
     * when no location was supplied, then compares case-insensitively so
     * "Nyahururu" and "nyahururu" are treated as the same area.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('location_id')) {
                    return;
                }

                $location = Location::query()->find($this->integer('location_id'));

                if ($location === null) {
                    return;
                }

                if (! $this->locationMatchesHierarchy($location, (string) $this->input('county'), (string) $this->input('sub_county'))) {
                    $validator->errors()->add('location_id', 'The selected location does not belong to the given county and sub-county.');
                }
            },
        ];
    }

    /**
     * Compare a location's county/sub-county with the submitted values.
     */
    protected function locationMatchesHierarchy(Location $location, string $county, string $subCounty): bool
    {
        return strcasecmp($location->county, $county) === 0
            && strcasecmp($location->sub_county, $subCounty) === 0;
    }
}
