<?php

namespace App\Models;

use Database\Factories\GirlFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A girl enrolled as a Tukio beneficiary.
 *
 * unique_code is the stable external identifier. location_id and school_id are
 * optional placement references. created_by records the user who added her and
 * is the key used to restrict Community Champion access to their own records.
 */
#[Fillable([
    'unique_code',
    'first_name',
    'last_name',
    'location_id',
    'school_id',
    'parent_name',
    'parent_phonenumber',
    'created_by',
    'champion_id',
    'is_active',
    'assigned_by',
    'assigned_at',
])]
class Girl extends Model
{
    /** @use HasFactory<GirlFactory> */
    use HasFactory;

    /**
     * Cast assignment flags and timestamps to native PHP types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'assigned_at' => 'datetime',
        ];
    }

    /**
     * The recorded administrative location for this beneficiary.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * The school this beneficiary attends, when known.
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * The user who created this record; kept as an audit field.
     *
     * Champion access now uses champion_id, not created_by, so this relation is
     * only for showing who originally added the beneficiary. The explicit
     * foreign key is needed because the column is not the conventional user_id.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The champion currently assigned to this girl.
     *
     * A girl belongs to at most one champion; is_active determines whether the
     * assignment currently grants access.
     *
     * @return BelongsTo<User, $this>
     */
    public function champion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'champion_id');
    }

    /**
     * The Admin/superadmin who created or changed the assignment.
     *
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Consent documents uploaded for this girl.
     *
     * A girl may have several forms with different signature states.
     *
     * @return HasMany<ConsentForm, $this>
     */
    public function consentForms(): HasMany
    {
        return $this->hasMany(ConsentForm::class);
    }

    /**
     * Apply optional placement filters and a case-insensitive name/code search.
     *
     * Search matches unique_code, first_name or last_name. This scope is
     * applied on top of the controller's visibility query so filtered results
     * keep the same role/ownership restrictions.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                filled($filters['location_id'] ?? null),
                fn (Builder $query) => $query->where('location_id', $filters['location_id']),
            )
            ->when(
                filled($filters['school_id'] ?? null),
                fn (Builder $query) => $query->where('school_id', $filters['school_id']),
            )
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $query) use ($filters): void {
                    $search = '%'.str()->lower((string) $filters['search']).'%';

                    $query->where(function (Builder $query) use ($search): void {
                        $query->whereRaw('LOWER(unique_code) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(first_name) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$search]);
                    });
                },
            );
    }
}
