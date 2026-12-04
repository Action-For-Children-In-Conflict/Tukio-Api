<?php

namespace App\Enums;

/**
 * Selectable sections for the downloadable dashboard PDF.
 */
enum DashboardReportType: string
{
    case All = 'all';
    case Overview = 'overview';
    case Beneficiaries = 'beneficiaries';
    case Champions = 'champions';
    case Consent = 'consent';

    /**
     * Get all stored report type values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get a human-readable report title.
     */
    public function label(): string
    {
        return match ($this) {
            self::All => 'Complete Dashboard Report',
            self::Overview => 'Programme Overview',
            self::Beneficiaries => 'Beneficiary Distribution',
            self::Champions => 'Community Champion Workload',
            self::Consent => 'Consent Compliance',
        };
    }

    /**
     * Describe what the report contains for API documentation.
     */
    public function description(): string
    {
        return match ($this) {
            self::All => 'Every dashboard section in one PDF.',
            self::Overview => 'Headline programme counts and recent activity.',
            self::Beneficiaries => 'Beneficiaries grouped by location and school.',
            self::Champions => 'Active assignment counts for each community champion.',
            self::Consent => 'Signed, unsigned and missing consent documentation.',
        };
    }
}
