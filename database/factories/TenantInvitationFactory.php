<?php

namespace Database\Factories;

use App\Models\Inquiry;
use App\Models\TenantInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantInvitation>
 */
class TenantInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inquiry_id' => Inquiry::factory(),
            'email' => fake()->safeEmail(),
            'code_hash' => bcrypt('12345678'),
            'expires_at' => now()->addDay(),
        ];
    }
}
