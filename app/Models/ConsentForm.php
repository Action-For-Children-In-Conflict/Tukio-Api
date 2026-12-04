<?php

namespace App\Models;

use App\Enums\ConsentFormStatus;
use Database\Factories\ConsentFormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An uploaded consent document belonging to a girl (beneficiary).
 *
 * The file itself is stored on a private disk; this model only records its
 * location and metadata. uploaded_by is an audit field set by the controller
 * from the authenticated Admin, never from client input.
 */
#[Fillable([
    'girl_id',
    'uploaded_by',
    'original_name',
    'storage_path',
    'mime_type',
    'size',
    'status',
])]
class ConsentForm extends Model
{
    /** @use HasFactory<ConsentFormFactory> */
    use HasFactory;

    /**
     * Cast the signature state to its enum.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConsentFormStatus::class,
        ];
    }

    /**
     * The girl this consent form belongs to.
     *
     * @return BelongsTo<Girl, $this>
     */
    public function girl(): BelongsTo
    {
        return $this->belongsTo(Girl::class);
    }

    /**
     * The Admin/superadmin who uploaded this file.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
