<?php

namespace Database\Factories;

use App\Enums\ConsentFormStatus;
use App\Models\ConsentForm;
use App\Models\Girl;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentForm>
 */
class ConsentFormFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * storage_path is a realistic-looking private key but no physical file is
     * created; tests that need a real file should use Storage::fake().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'girl_id' => Girl::factory(),
            'uploaded_by' => User::factory(),
            'original_name' => fake()->word().'.pdf',
            'storage_path' => 'consent-forms/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1024, 512000),
            'status' => ConsentFormStatus::Unsigned,
        ];
    }

    /**
     * Mark the form as signed.
     */
    public function signed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ConsentFormStatus::Signed,
        ]);
    }
}
