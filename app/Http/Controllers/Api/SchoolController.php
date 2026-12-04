<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreSchoolRequest;
use App\Http\Requests\School\UpdateSchoolRequest;
use App\Http\Resources\SchoolResource;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * CRUD API for Laikipia schools.
 *
 * Listing and single-record reads are public because the seeded school list is
 * reference data. Create, update and delete routes are protected by
 * auth:sanctum plus the Admin/superadmin role middleware in routes/api.php, so
 * this controller only needs to handle validation results and persistence.
 */
class SchoolController extends Controller
{
    /**
     * Return a paginated, filterable list of schools.
     *
     * Clients can filter by county, sub_county, location_id and is_partner, or
     * search by school name. per_page is capped at 100 to protect the API.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'county' => ['sometimes', 'string', 'max:100'],
            'sub_county' => ['sometimes', 'string', 'max:100'],
            'location_id' => ['sometimes', 'integer'],
            'is_partner' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        // SchoolResource embeds the linked location, so eager loading it here
        // avoids one extra query per school in the paginated response.
        $schools = School::query()
            ->with('location')
            ->filter($filters)
            ->orderBy('county')
            ->orderBy('sub_county')
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString(); // Preserve filters in pagination links.

        return SchoolResource::collection($schools);
    }

    /**
     * Create a school from validated request data.
     *
     * StoreSchoolRequest guarantees the name is unique within the county and
     * sub-county and that any supplied location belongs to that same hierarchy.
     * The fresh location relation is loaded so the 201 response includes it.
     */
    public function store(StoreSchoolRequest $request): JsonResponse
    {
        $school = School::query()->create($request->validated());
        $school->load('location');

        return response()->json([
            'message' => 'School created successfully.',
            'data' => new SchoolResource($school),
        ], Response::HTTP_CREATED);
    }

    /**
     * Return one school resolved from the {school} route parameter.
     *
     * Route model binding handles missing IDs with a 404; the location is
     * loaded because the resource serializes it as a nested object.
     */
    public function show(School $school): SchoolResource
    {
        return new SchoolResource($school->load('location'));
    }

    /**
     * Apply a partial update to an existing school.
     *
     * UpdateSchoolRequest allows omitted fields to keep their current values,
     * but still checks that the resulting county/sub-county and location are
     * consistent. The reloaded relation keeps the response identical in shape
     * to store() and show().
     */
    public function update(UpdateSchoolRequest $request, School $school): JsonResponse
    {
        $school->update($request->validated());
        $school->load('location');

        return response()->json([
            'message' => 'School updated successfully.',
            'data' => new SchoolResource($school),
        ]);
    }

    /**
     * Delete the route-bound school.
     *
     * No request body is needed; the ID comes from the URL and authorization
     * was already enforced by the route middleware.
     */
    public function destroy(School $school): JsonResponse
    {
        $school->delete();

        return response()->json([
            'message' => 'School deleted successfully.',
        ]);
    }
}
