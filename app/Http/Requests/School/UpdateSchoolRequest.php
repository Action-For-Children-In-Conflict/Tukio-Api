<?php

namespace App\Http\Requests\School;

use App\Models\Location;
use App\Models\School;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the payload for partially updating a school.
 *
 * Fields may be omitted, but any field that is sent must still be valid. The
 * request also checks the *effective* record after the update, because changing
 * only the sub-county can make an existing location invalid.
 */
class UpdateSchoolRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define partial-update rules for a route-bound school.
     *
     * The unique name rule checks against the effective county/sub-county and
     * ignores the school being updated, so saving unchanged data never fails.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var School $school */
        $school = $this->route('school');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('schools', 'name')
                    ->where('county', $this->input('county', $school->county))
                    ->where('sub_county', $this->input('sub_county', $school->sub_county))
                    ->ignore($school->id),
            ],
            'county' => ['sometimes', 'required', 'string', 'max:100'],
            'sub_county' => ['sometimes', 'required', 'string', 'max:100'],
            'location_id' => ['sometimes', 'nullable', 'integer', 'exists:locations,id'],
            'is_partner' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Validate the combined result of the request and the stored school.
     *
     * When location_id is omitted, the school's current location is checked.
     * When county or sub-county is omitted, the current value is used instead.
     * This catches, for example, moving a school to a different sub-county while
     * leaving it linked to a location in the old one.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var School $school */
                $school = $this->route('school');

                // has() distinguishes "not sent" from an explicit null that
                // intentionally clears the location.
                $locationId = $this->has('location_id') ? $this->input('location_id') : $school->location_id;

                if ($locationId === null) {
                    return;
                }

                $location = Location::query()->find($locationId);

                if ($location === null) {
                    return;
                }

                $county = (string) $this->input('county', $school->county);
                $subCounty = (string) $this->input('sub_county', $school->sub_county);

                if (! $this->locationMatchesHierarchy($location, $county, $subCounty)) {
                    $validator->errors()->add('location_id', 'The selected location does not belong to the given county and sub-county.');
                }
            },
        ];
    }

    /**
     * Compare a location's county/sub-county with the effective school values.
     */
    protected function locationMatchesHierarchy(Location $location, string $county, string $subCounty): bool
    {
        return strcasecmp($location->county, $county) === 0
            && strcasecmp($location->sub_county, $subCounty) === 0;
    }
}
