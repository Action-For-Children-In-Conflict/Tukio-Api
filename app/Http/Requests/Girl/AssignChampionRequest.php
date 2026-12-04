<?php

namespace App\Http\Requests\Girl;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an Admin/superadmin request to assign a girl to a champion.
 *
 * The route restricts the role, and authorize() repeats it as defence in depth.
 * A null champion_id means "unassign"; the controller then deactivates the
 * assignment regardless of the submitted is_active value.
 */
class AssignChampionRequest extends FormRequest
{
    /**
     * Only Admin and superadmin users may assign girls to champions.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Validate the champion target and optional active flag.
     *
     * The exists rule is scoped to the stored Community Champion role value so
     * an Admin cannot accidentally assign a girl to a regular user.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'champion_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::CommunityChampion->value),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
