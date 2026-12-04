<?php

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A school in Laikipia, optionally linked to a seeded location.
 *
 * location_id is nullable because the source school list did not include a
 * location for every school. is_partner marks schools Tukio actively visits,
 * which the public list can filter with ?is_partner=1 or ?is_partner=0.
 */
#[Fillable(['name', 'county', 'sub_county', 'location_id', 'is_partner'])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /**
     * Cast the partner flag to a native boolean for resources and filters.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_partner' => 'boolean',
        ];
    }

    /**
     * The location this school belongs to, when a match is known.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Beneficiaries registered under this school.
     *
     * @return HasMany<Girl, $this>
     */
    public function girls(): HasMany
    {
        return $this->hasMany(Girl::class);
    }

    /**
     * Apply optional hierarchy, partner, location and name-search filters.
     *
     * County and sub-county matching is case-insensitive. The partner filter
     * uses filter_var because query-string values arrive as strings ("1"/"0"),
     * while location_id and search map directly to columns on this table.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        foreach (['county', 'sub_county'] as $column) {
            $query->when(
                filled($filters[$column] ?? null),
                fn (Builder $query) => $query->whereRaw("LOWER({$column}) = ?", [str()->lower((string) $filters[$column])]),
            );
        }

        return $query
            ->when(
                filled($filters['location_id'] ?? null),
                fn (Builder $query) => $query->where('location_id', $filters['location_id']),
            )
            ->when(
                filled($filters['is_partner'] ?? null),
                fn (Builder $query) => $query->where('is_partner', filter_var($filters['is_partner'], FILTER_VALIDATE_BOOLEAN)),
            )
            ->when(
                filled($filters['search'] ?? null),
                fn (Builder $query) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.str()->lower((string) $filters['search']).'%']),
            );
    }
}
