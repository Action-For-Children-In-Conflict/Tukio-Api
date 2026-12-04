<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Girl\AssignChampionRequest;
use App\Http\Requests\Girl\StoreGirlRequest;
use App\Http\Requests\Girl\UpdateGirlRequest;
use App\Http\Resources\GirlResource;
use App\Models\Girl;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * CRUD API for girls (programme beneficiaries).
 *
 * Every endpoint sits behind auth:sanctum and role middleware. The role checks
 * are repeated here as defence in depth: they keep the controller safe even if
 * it is called outside these routes, and they let us enforce the assignment
 * rule that a community champion may only touch girls assigned to them.
 *
 * Moderator/Admin/superadmin can manage all records, OMDC and Sub-county DCS can
 * only read, and Community Champion can read and manage only actively assigned
 * girls. Admin/superadmin use assignChampion() to control those assignments.
 */
class GirlController extends Controller
{
    /**
     * Return a paginated list of girls visible to the authenticated user.
     *
     * Supported filters are location_id, school_id, search and per_page (1-100).
     * Champions receive only records where champion_id matches their user ID
     * and is_active is true; other permitted roles receive all records.
     */
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $user = $request->user();

        // Route middleware already filters roles; this check protects direct
        // controller use and produces a consistent JSON 403 response.
        if (! $this->canView($user)) {
            return $this->forbiddenResponse($user);
        }

        $filters = $request->validate([
            'location_id' => ['sometimes', 'integer'],
            'school_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        // Eager load the relations embedded by GirlResource so each row does
        // not trigger separate location, school, creator and champion queries.
        $girls = $this->visibleQuery($user)
            ->with(['location', 'school', 'creator', 'champion', 'assigner'])
            ->filter($filters)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString(); // Keep filters in pagination links.

        return GirlResource::collection($girls);
    }

    /**
     * Create a girl and record who added her.
     *
     * StoreGirlRequest validates the client-supplied fields. created_by is not
     * accepted from the request; it is set here from the token owner so a caller
     * cannot create records on behalf of another user. A champion who creates a
     * girl is also assigned to her so the new record remains visible to them.
     */
    public function store(StoreGirlRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->canManage($user)) {
            return $this->forbiddenResponse($user);
        }

        $data = $request->validated();
        $data['created_by'] = $user->id;

        if ($this->isChampion($user)) {
            $data['champion_id'] = $user->id;
            $data['is_active'] = true;
            $data['assigned_by'] = $user->id;
            $data['assigned_at'] = now();
        }

        $girl = Girl::query()->create($data);
        $girl->load(['location', 'school', 'creator', 'champion', 'assigner']);

        return response()->json([
            'message' => 'Girl created successfully.',
            'data' => new GirlResource($girl),
        ], Response::HTTP_CREATED);
    }

    /**
     * Assign or unassign a girl for an Admin/superadmin caller.
     *
     * A non-null champion_id assigns or reassigns the girl; is_active defaults
     * to true in that case. A null champion_id unassigns her and forces the
     * assignment inactive. assigned_by and assigned_at always record who made
     * the change and when, even when the assignment is being cleared.
     */
    public function assignChampion(AssignChampionRequest $request, Girl $girl): JsonResponse
    {
        $user = $request->user();

        if (! $user?->isAdmin()) {
            return $this->forbiddenResponse($user);
        }

        $data = $request->validated();
        $championId = $data['champion_id'] ?? null;

        $girl->update([
            'champion_id' => $championId,
            'is_active' => $championId !== null ? ($data['is_active'] ?? true) : false,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        $girl->load(['location', 'school', 'creator', 'champion', 'assigner']);

        return response()->json([
            'message' => $championId === null
                ? 'Girl unassigned from champion successfully.'
                : 'Champion assigned successfully.',
            'data' => new GirlResource($girl),
        ]);
    }

    /**
     * Return one girl, enforcing champion assignment after the role check.
     *
     * Route model binding resolves the ID from {girl}; a missing ID is a 404.
     * A champion without an active assignment to this record gets the same 403
     * as any other forbidden role.
     */
    public function show(Request $request, Girl $girl): GirlResource|JsonResponse
    {
        $user = $request->user();

        if (! $this->canView($user)) {
            return $this->forbiddenResponse($user);
        }

        if ($this->isChampion($user) && ! $this->isAssignedToChampion($user, $girl)) {
            return $this->forbiddenResponse($user);
        }

        return new GirlResource($girl->load(['location', 'school', 'creator', 'champion', 'assigner']));
    }

    /**
     * Apply a partial update to a girl, enforcing champion assignment.
     *
     * UpdateGirlRequest allows omitted fields to keep their current values.
     * Here the controller also confirms the caller is allowed to modify this
     * specific record before writing anything.
     */
    public function update(UpdateGirlRequest $request, Girl $girl): JsonResponse
    {
        $user = $request->user();

        if (! $this->canManage($user)) {
            return $this->forbiddenResponse($user);
        }

        if ($this->isChampion($user) && ! $this->isAssignedToChampion($user, $girl)) {
            return $this->forbiddenResponse($user);
        }

        $girl->update($request->validated());
        $girl->load(['location', 'school', 'creator', 'champion', 'assigner']);

        return response()->json([
            'message' => 'Girl updated successfully.',
            'data' => new GirlResource($girl),
        ]);
    }

    /**
     * Delete a girl, enforcing champion assignment before the write.
     *
     * As with show() and update(), the assignment is checked after the role
     * check so a champion cannot delete a beneficiary not assigned to them.
     */
    public function destroy(Request $request, Girl $girl): JsonResponse
    {
        $user = $request->user();

        if (! $this->canManage($user)) {
            return $this->forbiddenResponse($user);
        }

        if ($this->isChampion($user) && ! $this->isAssignedToChampion($user, $girl)) {
            return $this->forbiddenResponse($user);
        }

        $girl->delete();

        return response()->json([
            'message' => 'Girl deleted successfully.',
        ]);
    }

    /**
     * Start the base query that applies row-level visibility rules.
     *
     * Non-champion roles allowed by the routes see every girl. Champions are
     * restricted to their active assignments here, so every list/filter
     * combination inherits the assignment rule automatically.
     *
     * @return Builder<Girl>
     */
    private function visibleQuery(User $user): Builder
    {
        $query = Girl::query();

        if ($this->isChampion($user)) {
            $query->where('champion_id', $user->id)
                ->where('is_active', true);
        }

        return $query;
    }

    /**
     * Determine whether a champion has an active assignment to this girl.
     */
    private function isAssignedToChampion(User $user, Girl $girl): bool
    {
        return $girl->is_active && $girl->champion_id === $user->id;
    }

    /**
     * Check whether the user may read girl records at all.
     *
     * This mirrors the read-route roles and includes OMDC and Sub-county DCS,
     * which are intentionally read-only.
     */
    private function canView(?User $user): bool
    {
        return $user !== null && $user->hasRole([
            UserRole::Moderator,
            UserRole::Admin,
            UserRole::Superadmin,
            UserRole::CommunityChampion,
            UserRole::Omdc,
            UserRole::SubCountyDcs,
        ]);
    }

    /**
     * Check whether the user may create, update or delete girl records.
     *
     * OMDC and Sub-county DCS are deliberately absent: they can view but never
     * mutate beneficiaries.
     */
    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasRole([
            UserRole::Moderator,
            UserRole::Admin,
            UserRole::Superadmin,
            UserRole::CommunityChampion,
        ]);
    }

    /**
     * Check the community-champion role, which is the only assignment-scoped role.
     */
    private function isChampion(?User $user): bool
    {
        return $user !== null && $user->hasRole(UserRole::CommunityChampion);
    }

    /**
     * Build a consistent 403 body listing allowed roles and the caller's role.
     *
     * The extra role metadata makes access failures easier to debug from an API
     * client without exposing any beneficiary data.
     */
    private function forbiddenResponse(?User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Forbidden. You do not have permission to access this resource.',
            'required_roles' => [
                UserRole::Moderator->value,
                UserRole::Admin->value,
                UserRole::Superadmin->value,
                UserRole::CommunityChampion->value,
                UserRole::Omdc->value,
                UserRole::SubCountyDcs->value,
            ],
            'current_role' => $user?->role?->value,
        ], Response::HTTP_FORBIDDEN);
    }
}
