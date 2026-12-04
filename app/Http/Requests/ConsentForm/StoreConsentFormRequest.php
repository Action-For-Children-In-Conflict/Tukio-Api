<?php

namespace App\Http\Requests\ConsentForm;

use App\Enums\ConsentFormStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates uploads of consent documents.
 *
 * The route restricts the endpoint to Admin/superadmin. uploaded_by and the
 * actual storage path are assigned server-side, so they are not accepted here.
 */
class StoreConsentFormRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the girl, document and signature state.
     *
     * Allowed formats cover common document and spreadsheet files. The 10 MB
     * limit keeps uploads bounded while still accepting scanned PDFs.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'girl_id' => ['required', 'integer', 'exists:girls,id'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
            'status' => ['required', Rule::enum(ConsentFormStatus::class)],
        ];
    }
}
