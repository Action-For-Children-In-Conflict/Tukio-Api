<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConsentFormStatus;
use App\Enums\DashboardReportType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DownloadStatisticsReportRequest;
use App\Models\ConsentForm;
use App\Models\Girl;
use App\Models\Location;
use App\Models\School;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only programme dashboard for monitoring and reporting roles.
 *
 * Counts are computed with aggregate queries rather than loading beneficiary
 * records into memory. The same statistics array feeds both the JSON endpoint
 * and the Blade-backed PDF export so the two views cannot drift apart.
 */
class DashboardController extends Controller
{
    /**
     * Return every dashboard section as JSON.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->canView($user)) {
            return $this->forbiddenResponse($user);
        }

        return response()->json([
            'data' => $this->statistics(),
        ]);
    }

    /**
     * Download one dashboard section, or all sections, as a PDF.
     */
    public function download(DownloadStatisticsReportRequest $request): Response
    {
        $user = $request->user();

        if (! $this->canView($user)) {
            return $this->forbiddenResponse($user);
        }

        $type = DashboardReportType::from(
            (string) ($request->validated('type') ?? DashboardReportType::Overview->value),
        );

        $pdf = Pdf::loadView('pdf.dashboard', [
            'statistics' => $this->statistics(),
            'reportType' => $type,
            'sections' => $this->sectionsFor($type),
            'generatedBy' => $user?->name ?? 'Unknown user',
        ])
            ->setPaper('a4', 'portrait')
            ->setWarnings(false);

        $filename = 'tukio-dashboard-'.$type->value.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Build all dashboard statistics using bounded aggregate queries.
     *
     * @return array<string, mixed>
     */
    private function statistics(): array
    {
        $recentCutoff = now()->subDays(30);

        $girlCounts = Girl::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) as inactive')
            ->selectRaw('COALESCE(SUM(CASE WHEN champion_id IS NOT NULL THEN 1 ELSE 0 END), 0) as assigned')
            ->selectRaw('COALESCE(SUM(CASE WHEN champion_id IS NOT NULL AND is_active = 1 THEN 1 ELSE 0 END), 0) as active_assigned')
            ->selectRaw('COALESCE(SUM(CASE WHEN champion_id IS NULL THEN 1 ELSE 0 END), 0) as unassigned')
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as recent_registrations', [$recentCutoff])
            ->first();

        $schoolCounts = School::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_partner = 1 THEN 1 ELSE 0 END), 0) as partner')
            ->first();

        $consentCounts = ConsentForm::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as signed_count', [ConsentFormStatus::Signed->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as unsigned_count', [ConsentFormStatus::Unsigned->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as recent_uploads', [$recentCutoff])
            ->first();

        $totalGirls = (int) $girlCounts->total;
        $totalConsentForms = (int) $consentCounts->total;
        $girlsWithConsent = Girl::query()->whereHas('consentForms')->count();
        $girlsWithoutConsent = $totalGirls - $girlsWithConsent;

        $championTotal = User::query()
            ->where('role', UserRole::CommunityChampion)
            ->count();

        $recentAssignments = Girl::query()
            ->whereNotNull('assigned_at')
            ->where('assigned_at', '>=', $recentCutoff)
            ->count();

        $locationBreakdown = Location::query()
            ->withCount('girls')
            ->orderByDesc('girls_count')
            ->orderBy('location')
            ->limit(10)
            ->get(['id', 'sub_county', 'location'])
            ->map(fn (Location $location): array => [
                'id' => $location->id,
                'name' => $location->location,
                'sub_county' => $location->sub_county,
                'girls_count' => $location->girls_count,
            ])
            ->all();

        $schoolBreakdown = School::query()
            ->withCount('girls')
            ->orderByDesc('girls_count')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'is_partner'])
            ->map(fn (School $school): array => [
                'id' => $school->id,
                'name' => $school->name,
                'is_partner' => $school->is_partner,
                'girls_count' => $school->girls_count,
            ])
            ->all();

        $championWorkload = User::query()
            ->where('role', UserRole::CommunityChampion)
            ->withCount([
                'assignedGirls',
                'assignedGirls as active_assigned_girls_count' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderByDesc('assigned_girls_count')
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name'])
            ->map(fn (User $champion): array => [
                'id' => $champion->id,
                'name' => $champion->name,
                'assigned_girls_count' => $champion->assigned_girls_count,
                'active_assigned_girls_count' => $champion->active_assigned_girls_count,
            ])
            ->all();

        $consentCountsByStatus = [
            ConsentFormStatus::Signed->value => (int) $consentCounts->signed_count,
            ConsentFormStatus::Unsigned->value => (int) $consentCounts->unsigned_count,
        ];

        $consentByStatus = collect(ConsentFormStatus::cases())
            ->map(fn (ConsentFormStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => $consentCountsByStatus[$status->value],
                'percentage' => $this->percentage($consentCountsByStatus[$status->value], $totalConsentForms),
            ])
            ->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'overview' => [
                'girls' => [
                    'total' => $totalGirls,
                    'active' => (int) $girlCounts->active,
                    'inactive' => (int) $girlCounts->inactive,
                    'assigned' => (int) $girlCounts->assigned,
                    'active_assigned' => (int) $girlCounts->active_assigned,
                    'unassigned' => (int) $girlCounts->unassigned,
                    'recent_registrations' => (int) $girlCounts->recent_registrations,
                ],
                'champions' => [
                    'total' => $championTotal,
                    'recent_assignments' => $recentAssignments,
                ],
                'schools' => [
                    'total' => (int) $schoolCounts->total,
                    'partner' => (int) $schoolCounts->partner,
                ],
                'locations' => [
                    'total' => Location::query()->count(),
                ],
                'consent' => [
                    'total' => $totalConsentForms,
                    'signed' => $consentCountsByStatus[ConsentFormStatus::Signed->value],
                    'unsigned' => $consentCountsByStatus[ConsentFormStatus::Unsigned->value],
                    'girls_with_consent' => $girlsWithConsent,
                    'girls_without_consent' => $girlsWithoutConsent,
                    'coverage_percentage' => $this->percentage($girlsWithConsent, $totalGirls),
                    'recent_uploads' => (int) $consentCounts->recent_uploads,
                ],
            ],
            'beneficiaries' => [
                'by_location' => $locationBreakdown,
                'by_school' => $schoolBreakdown,
            ],
            'champions' => [
                'workload' => $championWorkload,
                'unassigned_girls' => (int) $girlCounts->unassigned,
            ],
            'consent' => [
                'by_status' => $consentByStatus,
                'girls_without_consent' => $girlsWithoutConsent,
                'coverage_percentage' => $this->percentage($girlsWithConsent, $totalGirls),
            ],
        ];
    }

    /**
     * Return the report section keys that should appear in the PDF.
     *
     * @return array<int, string>
     */
    private function sectionsFor(DashboardReportType $type): array
    {
        if ($type === DashboardReportType::All) {
            return collect(DashboardReportType::cases())
                ->reject(fn (DashboardReportType $case): bool => $case === DashboardReportType::All)
                ->map(fn (DashboardReportType $case): string => $case->value)
                ->all();
        }

        return [$type->value];
    }

    /**
     * Calculate a rounded percentage without dividing by zero.
     */
    private function percentage(int $part, int $total): float
    {
        return $total === 0 ? 0.0 : round($part * 100 / $total, 1);
    }

    /**
     * Check the reporting roles again outside the route middleware.
     */
    private function canView(?User $user): bool
    {
        return $user?->hasRole([
            UserRole::Admin,
            UserRole::Superadmin,
            UserRole::MeOfficer,
            UserRole::Omdc,
            UserRole::SubCountyDcs,
        ]) ?? false;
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
                UserRole::MeOfficer->value,
                UserRole::Omdc->value,
                UserRole::SubCountyDcs->value,
            ],
            'current_role' => $user?->role?->value,
        ], Response::HTTP_FORBIDDEN);
    }
}
