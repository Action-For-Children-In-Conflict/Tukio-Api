<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Read-only API for the Laikipia location hierarchy.
 *
 * Locations are a reference catalog seeded by LocationSeeder. This controller
 * never creates, updates or deletes records; it exposes filtered lists,
 * cascading-dropdown options and a single-record lookup for public clients.
 */
class LocationController extends Controller
{
    /**
     * Return a paginated list of locations.
     *
     * Supported query parameters are county, sub_county, division, location,
     * search and per_page (1-100). Filtering lives in the model scope so the
     * options endpoint can reuse the exact same hierarchy rules.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $this->validateFilters($request);

        // Sorting by the full hierarchy gives clients a stable, human-friendly
        // order for tables and dropdowns instead of database insertion order.
        $locations = Location::query()
            ->filter($filters)
            ->orderBy('county')
            ->orderBy('sub_county')
            ->orderBy('division')
            ->orderBy('location')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString(); // Keep active filters in pagination links.

        return LocationResource::collection($locations);
    }

    /**
     * Return one location resolved from the {location} route parameter.
     *
     * Implicit route model binding finds the record by ID and automatically
     * returns a 404 when it does not exist, so no manual lookup is needed.
     */
    public function show(Location $location): LocationResource
    {
        return new LocationResource($location);
    }

    /**
     * Return the distinct values needed to build cascading location dropdowns.
     *
     * Each level is filtered by the levels selected before it: sub-counties are
     * limited to the chosen county, divisions to the chosen county/sub-county,
     * and locations to the chosen county/sub-county/division.
     */
    public function options(Request $request): JsonResponse
    {
        $filters = $this->validateFilters($request);

        $county = $filters['county'] ?? null;
        $subCounty = $filters['sub_county'] ?? null;
        $division = $filters['division'] ?? null;

        return response()->json([
            'data' => [
                'counties' => $this->distinctValues(Location::query(), 'county'),
                'sub_counties' => $this->distinctValues(Location::query()->filter(['county' => $county]), 'sub_county'),
                'divisions' => $this->distinctValues(Location::query()->filter(['county' => $county, 'sub_county' => $subCounty]), 'division'),
                'locations' => $this->distinctValues(Location::query()->filter(['county' => $county, 'sub_county' => $subCounty, 'division' => $division]), 'location'),
            ],
        ]);
    }

    /**
     * Collect the sorted, de-duplicated values of one hierarchy column.
     *
     * @return array<int, string>
     */
    private function distinctValues(Builder $query, string $column): array
    {
        return $query->distinct()->orderBy($column)->pluck($column)->all();
    }

    /**
     * Validate the read endpoint's query parameters.
     *
     * Keeping this in one place ensures index() and options() accept identical
     * filters, so dropdown results always match the list results.
     *
     * @return array<string, mixed>
     */
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'county' => ['sometimes', 'string', 'max:255'],
            'sub_county' => ['sometimes', 'string', 'max:255'],
            'division' => ['sometimes', 'string', 'max:255'],
            'location' => ['sometimes', 'string', 'max:255'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
    }
}
