<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true).' Primary School',
            'county' => 'Laikipia',
            'sub_county' => fake()->randomElement(['Laikipia Central', 'Laikipia East', 'Laikipia North', 'Laikipia West', 'Nyahururu']),
            'location_id' => null,
            'is_partner' => false,
        ];
    }

    /**
     * Mark the school as a partner school visited by Tukio.
     */
    public function partner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_partner' => true,
        ]);
    }

    /**
     * Place the school in the given location's county and sub-county.
     */
    public function forLocation(Location $location): static
    {
        return $this->state(fn (array $attributes): array => [
            'county' => $location->county,
            'sub_county' => $location->sub_county,
            'location_id' => $location->id,
        ]);
    }
}
