<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\DashboardReportType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the requested dashboard PDF section.
 *
 * The route already restricts this endpoint to the reporting roles. A missing
 * type intentionally falls back to the programme overview in the controller.
 */
class DownloadStatisticsReportRequest extends FormRequest
{
    /**
     * Authorization is handled by auth:sanctum + role middleware on the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the optional report selector.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['sometimes', Rule::enum(DashboardReportType::class)],
        ];
    }
}
