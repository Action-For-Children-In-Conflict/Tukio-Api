<?php

namespace Database\Factories;

use App\Models\Girl;
use App\Models\Location;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Girl>
 */
class GirlFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unique_code' => strtoupper(fake()->unique()->bothify('GRL-####-??')),
            'first_name' => fake()->firstName('female'),
            'last_name' => fake()->lastName(),
            'location_id' => null,
            'school_id' => null,
            'parent_name' => fake()->name(),
            'parent_phonenumber' => fake()->numerify('07########'),
            'created_by' => User::factory(),
            'champion_id' => null,
            'is_active' => false,
            'assigned_by' => null,
            'assigned_at' => null,
        ];
    }

    /**
     * Assign the girl to a specific location.
     */
    public function forLocation(Location $location): static
    {
        return $this->state(fn (array $attributes): array => [
            'location_id' => $location->id,
        ]);
    }

    /**
     * Assign the girl to a specific school.
     */
    public function forSchool(School $school): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $school->id,
        ]);
    }

    /**
     * Assign the girl to a specific creator.
     */
    public function createdBy(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_by' => $user->id,
        ]);
    }

    /**
     * Assign the girl to a champion, optionally recording who made the assignment.
     */
    public function assignedTo(User $champion, ?User $assignedBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'champion_id' => $champion->id,
            'is_active' => true,
            'assigned_by' => $assignedBy?->id,
            'assigned_at' => now(),
        ]);
    }
}
