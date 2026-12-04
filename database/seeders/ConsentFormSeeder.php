<?php

namespace Database\Seeders;

use App\Enums\ConsentFormStatus;
use App\Enums\UserRole;
use App\Models\ConsentForm;
use App\Models\Girl;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeds one private, downloadable consent form for every beneficiary.
 *
 * The demo file is a minimal PDF stored on the private disk; it is only
 * reachable through the signed Admin download route. Admin is recorded as the
 * uploader to match the rest of the Admin-driven demo data.
 */
class ConsentFormSeeder extends Seeder
{
    /**
     * A minimal valid PDF used only for local demonstration downloads.
     */
    private const DEMO_CONSENT_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length 52 >>\nstream\nBT /F1 12 Tf 72 720 Td (Tukio demo consent form) Tj ET\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

    /**
     * Add a demo consent form to each girl who does not already have one.
     */
    public function run(): void
    {
        $uploader = User::query()
            ->where('role', UserRole::Admin->value)
            ->first()
            ?? User::query()
                ->where('role', UserRole::Superadmin->value)
                ->first();

        if ($uploader === null) {
            return;
        }

        $girls = Girl::query()
            ->withCount('consentForms')
            ->get();

        foreach ($girls as $girl) {
            if ($girl->consent_forms_count > 0) {
                continue;
            }

            $slug = Str::slug($girl->unique_code ?: "girl-{$girl->id}");
            $path = "consent-forms/demo/{$slug}.pdf";

            if (Storage::disk('private')->missing($path)) {
                Storage::disk('private')->put($path, self::DEMO_CONSENT_PDF);
            }

            ConsentForm::query()->firstOrCreate(
                ['girl_id' => $girl->id, 'storage_path' => $path],
                [
                    'uploaded_by' => $uploader->id,
                    'original_name' => "consent-{$slug}.pdf",
                    'mime_type' => 'application/pdf',
                    'size' => strlen(self::DEMO_CONSENT_PDF),
                    'status' => fake()->boolean(75)
                        ? ConsentFormStatus::Signed
                        : ConsentFormStatus::Unsigned,
                ],
            );
        }
    }
}
