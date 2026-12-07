<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(2),
            'personal_team' => false,
            'logo_path' => null,
            'trial_ends_at' => null,
        ];
    }

    public function personal(): static
    {
        return $this->state(fn () => ['personal_team' => true]);
    }
}
