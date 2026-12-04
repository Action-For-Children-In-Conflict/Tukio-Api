<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Girl;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds one hundred demo beneficiaries for the girls API.
 *
 * Placement is copied from a randomly chosen school, keeping each girl's
 * location consistent with that school's linked location. Admin is recorded as
 * the creator so the records reflect an Admin-added dataset; champion access is
 * applied separately by ChampionAssignmentSeeder.
 */
class GirlSeeder extends Seeder
{
    private const GIRL_COUNT = 100;

    /**
     * Create the demo girls, skipping gracefully when prerequisites are absent.
     *
     * Codes are stable and predictable (GRL-DEMO-0001...GRL-DEMO-0100) so the
     * seeder is idempotent across re-runs. Without an Admin (or Superadmin
     * fallback) creator or any schools the seeder exits early.
     */
    public function run(): void
    {
        $creator = User::query()
            ->where('role', UserRole::Admin->value)
            ->first()
            ?? User::query()
                ->where('role', UserRole::Superadmin->value)
                ->first()
            ?? User::query()->first();

        if ($creator === null) {
            return;
        }

        $schools = School::query()
            ->with('location')
            ->inRandomOrder()
            ->limit(self::GIRL_COUNT)
            ->get();

        if ($schools->isEmpty()) {
            return;
        }

        for ($index = 0; $index < self::GIRL_COUNT; $index++) {
            $school = $schools[$index % $schools->count()];
            $number = str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

            Girl::query()->updateOrCreate(
                ['unique_code' => "GRL-DEMO-{$number}"],
                [
                    'first_name' => fake()->firstName('female'),
                    'last_name' => fake()->lastName(),
                    'location_id' => $school->location_id,
                    'school_id' => $school->id,
                    'parent_name' => fake()->name(),
                    'parent_phonenumber' => fake()->numerify('07########'),
                    'created_by' => $creator->id,
                ],
            );
        }
    }
}
