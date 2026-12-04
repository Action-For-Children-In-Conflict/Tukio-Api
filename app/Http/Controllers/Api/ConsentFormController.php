<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConsentFormStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConsentForm\StoreConsentFormRequest;
use App\Http\Requests\ConsentForm\UpdateConsentFormRequest;
use App\Http\Resources\ConsentFormResource;
use App\Models\ConsentForm;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only CRUD API for consent documents.
 *
 * Files are stored on the private disk and exposed only through short-lived
 * signed download URLs. The role check is repeated here as defence in depth,
 * matching the convention used by the other API controllers.
 */
class ConsentFormController extends Controller
{
    /**
     * Return a paginated list of consent forms with optional filters.
     *
     * Supported filters are girl_id, status, search and per_page (1-100).
     */
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        $filters = $request->validate([
            'girl_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'string', 'in:'.implode(',', ConsentFormStatus::values())],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $consentForms = ConsentForm::query()
            ->with(['girl', 'uploader'])
            ->when(
                filled($filters['girl_id'] ?? null),
                fn ($query) => $query->where('girl_id', $filters['girl_id']),
            )
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status']),
            )
            ->when(
                filled($filters['search'] ?? null),
                function ($query) use ($filters): void {
                    $search = '%'.str()->lower((string) $filters['search']).'%';

                    $query->whereRaw('LOWER(original_name) LIKE ?', [$search]);
                },
            )
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        return ConsentFormResource::collection($consentForms);
    }

    /**
     * Store a newly uploaded consent document on the private disk.
     */
    public function store(StoreConsentFormRequest $request): JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        $data = $request->validated();
        $uploadedFile = $data['file'];
        unset($data['file']);

        $data['storage_path'] = $uploadedFile->store('consent-forms', 'private');
        $data['original_name'] = $uploadedFile->getClientOriginalName();
        $data['mime_type'] = $uploadedFile->getMimeType();
        $data['size'] = $uploadedFile->getSize();
        $data['uploaded_by'] = $request->user()->id;

        $consentForm = ConsentForm::query()->create($data);
        $consentForm->load(['girl', 'uploader']);

        return response()->json([
            'message' => 'Consent form uploaded successfully.',
            'data' => new ConsentFormResource($consentForm),
        ], Response::HTTP_CREATED);
    }

    /**
     * Return metadata and a signed download URL for one consent form.
     */
    public function show(Request $request, ConsentForm $consentForm): ConsentFormResource|JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        return new ConsentFormResource($consentForm->load(['girl', 'uploader']));
    }

    /**
     * Update status, girl, or the stored file.
     *
     * Replacing the file records the current Admin as uploader and removes the
     * previous private file so replaced documents do not linger on disk.
     */
    public function update(UpdateConsentFormRequest $request, ConsentForm $consentForm): JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        $data = $request->validated();
        $previousPath = null;

        if (isset($data['file'])) {
            $uploadedFile = $data['file'];
            unset($data['file']);

            $previousPath = $consentForm->storage_path;
            $data['storage_path'] = $uploadedFile->store('consent-forms', 'private');
            $data['original_name'] = $uploadedFile->getClientOriginalName();
            $data['mime_type'] = $uploadedFile->getMimeType();
            $data['size'] = $uploadedFile->getSize();
            $data['uploaded_by'] = $request->user()->id;
        }

        $consentForm->update($data);

        if ($previousPath !== null) {
            Storage::disk('private')->delete($previousPath);
        }

        $consentForm->load(['girl', 'uploader']);

        return response()->json([
            'message' => 'Consent form updated successfully.',
            'data' => new ConsentFormResource($consentForm),
        ]);
    }

    /**
     * Delete the record and its private file.
     */
    public function destroy(Request $request, ConsentForm $consentForm): JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        $consentForm->delete();
        Storage::disk('private')->delete($consentForm->storage_path);

        return response()->json([
            'message' => 'Consent form deleted successfully.',
        ]);
    }

    /**
     * Stream the private file for a valid signed URL.
     */
    public function download(Request $request, ConsentForm $consentForm): StreamedResponse|JsonResponse
    {
        if (! $this->isAdmin($request)) {
            return $this->forbiddenResponse($request->user());
        }

        return Storage::disk('private')->download(
            $consentForm->storage_path,
            $consentForm->original_name,
            ['Content-Type' => $consentForm->mime_type],
        );
    }

    /**
     * Check the Admin/superadmin role again inside the controller.
     */
    private function isAdmin(Request $request): bool
    {
        return $request->user()?->isAdmin() ?? false;
    }

    /**
     * Build a consistent 403 response listing the allowed roles.
     */
    private function forbiddenResponse(?User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Forbidden. You do not have permission to access this resource.',
            'required_roles' => [
                UserRole::Admin->value,
                UserRole::Superadmin->value,
            ],
            'current_role' => $user?->role?->value,
        ], Response::HTTP_FORBIDDEN);
    }
}
