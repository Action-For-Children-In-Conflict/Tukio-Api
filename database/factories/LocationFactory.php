<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'county' => fake()->randomElement(['Laikipia', 'Nyeri', 'Meru', 'Nakuru']),
            'sub_county' => fake()->randomElement(['Central', 'North', 'South', 'West']),
            'division' => fake()->city(),
            'location' => fake()->unique()->lexify('Location ????'),
            'sub_locations' => [fake()->streetName(), fake()->streetName()],
        ];
    }
}
