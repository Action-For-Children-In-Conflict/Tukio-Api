<?php

namespace App\Http\Requests\ConsentForm;

use App\Enums\ConsentFormStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates partial updates to a consent form record.
 *
 * A file is optional: when supplied it replaces the stored document, and the
 * controller then records the current Admin as the new uploader.
 */
class UpdateConsentFormRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate only the fields the client wants to change.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'girl_id' => ['sometimes', 'integer', 'exists:girls,id'],
            'file' => ['sometimes', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
            'status' => ['sometimes', Rule::enum(ConsentFormStatus::class)],
        ];
    }
}
