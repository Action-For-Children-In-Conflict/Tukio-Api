<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Girl;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds twenty champion users and distributes the demo girls among them.
 *
 * An Admin (or Superadmin fallback) is recorded as the assigner so the seed
 * data demonstrates the intended Admin-driven assignment workflow.
 */
class ChampionAssignmentSeeder extends Seeder
{
    private const CHAMPION_COUNT = 20;

    /**
     * Create the champion accounts, then assign each girl to one champion.
     *
     * Girls are shuffled before being distributed round-robin, so champion
     * assignment is random while every champion receives a similar number of
     * girls. Re-running the seeder keeps the same accounts and refreshes the
     * assignments.
     */
    public function run(): void
    {
        $admin = User::query()
            ->where('role', UserRole::Admin->value)
            ->first()
            ?? User::query()
                ->where('role', UserRole::Superadmin->value)
                ->first();

        if ($admin === null) {
            return;
        }

        // Keep the original demo champion in the rotation so existing demo
        // credentials continue to see girls after access moves to assignments.
        $champions = collect([
            User::query()->firstOrCreate(
                ['email' => 'champion@tukio.test'],
                [
                    'name' => 'Community Champion',
                    'password' => Hash::make('password'),
                    'role' => UserRole::CommunityChampion,
                    'email_verified_at' => now(),
                ],
            ),
        ]);

        for ($number = 1; $number < self::CHAMPION_COUNT; $number++) {
            $champions->push(User::query()->firstOrCreate(
                ['email' => "champion{$number}@tukio.test"],
                [
                    'name' => "Community Champion {$number}",
                    'password' => Hash::make('password'),
                    'role' => UserRole::CommunityChampion,
                    'email_verified_at' => now(),
                ],
            ));
        }

        $girls = Girl::query()->get();

        if ($girls->isEmpty()) {
            return;
        }

        // Group the shuffled girls by their round-robin slot so each champion
        // is updated once with a single bulk query instead of one query per girl.
        $girls->shuffle()->values()
            ->groupBy(fn (Girl $girl, int $index): int => $index % $champions->count())
            ->each(function ($girlsForChampion, int $index) use ($champions, $admin): void {
                $girlsForChampion->toQuery()->update([
                    'champion_id' => $champions[$index]->id,
                    'is_active' => true,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                ]);
            });
    }
}
