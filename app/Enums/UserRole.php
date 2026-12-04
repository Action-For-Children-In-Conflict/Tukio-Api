<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'Admin';
    case Moderator = 'moderator';
    case Superadmin = 'superadmin';
    case User = 'user';
    case CommunityChampion = 'comunity-champion';
    case MeOfficer = 'm&e officer';
    case SubCountyDcs = 'subcountydcs';
    case Omdc = 'omdc';

    /**
     * Get an array of all enum backed values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get a human-readable display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Moderator => 'Moderator',
            self::Superadmin => 'Super Admin',
            self::User => 'Standard User',
            self::CommunityChampion => 'Community Champion',
            self::MeOfficer => 'M&E Officer',
            self::SubCountyDcs => 'Sub-County DCS',
            self::Omdc => 'OMDC',
        };
    }

    /**
     * Attempt to match a role flexibly against aliases, casing, or hyphens.
     */
    public static function tryFromFlexible(?string $value): ?self
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        $direct = self::tryFrom($trimmed);
        if ($direct !== null) {
            return $direct;
        }

        $normalized = strtolower(preg_replace('/[^a-z0-9]/i', '', $trimmed));

        return match ($normalized) {
            'admin' => self::Admin,
            'moderator' => self::Moderator,
            'superadmin' => self::Superadmin,
            'user' => self::User,
            'comunitychampion', 'communitychampion' => self::CommunityChampion,
            'meofficer', 'mandeofficer' => self::MeOfficer,
            'subcountydcs' => self::SubCountyDcs,
            'omdc' => self::Omdc,
            default => null,
        };
    }
}
