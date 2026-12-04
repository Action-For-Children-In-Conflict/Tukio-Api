<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single administrative location in the five-level Laikipia hierarchy.
 *
 * county → sub_county → division → location → sub_locations (JSON array).
 * The four named levels form the unique record key used by LocationSeeder;
 * sub_locations is kept as JSON because one location can contain many villages.
 */
#[Fillable(['county', 'sub_county', 'division', 'location', 'sub_locations'])]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    /**
     * Schools linked to this location through schools.location_id.
     *
     * @return HasMany<School, $this>
     */
    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    /**
     * Beneficiaries whose recorded placement is this location.
     *
     * @return HasMany<Girl, $this>
     */
    public function girls(): HasMany
    {
        return $this->hasMany(Girl::class);
    }

    /**
     * Decode the JSON sub_locations column into an array on the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sub_locations' => 'array',
        ];
    }

    /**
     * Apply exact hierarchy filters and a case-insensitive free-text search.
     *
     * Exact filters use LOWER() so API clients need not match the seeded
     * capitalisation. The search term is grouped in one WHERE block so matching
     * any single level is enough, including the JSON sub_locations column.
     *
     * @param  array<string, string|null>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        foreach (['county', 'sub_county', 'division', 'location'] as $column) {
            $query->when(
                filled($filters[$column] ?? null),
                fn (Builder $query) => $query->whereRaw("LOWER({$column}) = ?", [str()->lower((string) $filters[$column])]),
            );
        }

        return $query->when(
            filled($filters['search'] ?? null),
            function (Builder $query) use ($filters): void {
                $search = '%'.str()->lower((string) $filters['search']).'%';

                $query->where(function (Builder $query) use ($search): void {
                    $query->whereRaw('LOWER(county) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(sub_county) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(division) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(location) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(sub_locations) LIKE ?', [$search]);
                });
            },
        );
    }
}
