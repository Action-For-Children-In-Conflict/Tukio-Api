<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * Shapes a consent form for API responses.
 *
 * The private storage path is deliberately omitted. Clients download the file
 * through a short-lived signed URL generated for each response.
 */
class ConsentFormResource extends JsonResource
{
    /**
     * Serialize consent metadata, compact relations and a signed download URL.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'girl_id' => $this->girl_id,
            'girl' => $this->girl ? [
                'id' => $this->girl->id,
                'unique_code' => $this->girl->unique_code,
                'first_name' => $this->girl->first_name,
                'last_name' => $this->girl->last_name,
            ] : null,
            'uploaded_by' => $this->uploaded_by,
            'uploader' => $this->uploader ? [
                'id' => $this->uploader->id,
                'name' => $this->uploader->name,
                'role' => $this->uploader->role?->value,
            ] : null,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'download_url' => URL::temporarySignedRoute(
                'api.consent-forms.download',
                now()->addMinutes(10),
                ['consentForm' => $this->id],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
