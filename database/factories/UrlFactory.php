<?php

namespace Database\Factories;

use App\Models\Url;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Url>
 */
class UrlFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'original_url' => fake()->url(),
            'short_code' => Str::lower(Str::random(6)),
        ];
    }

    /**
     * Associate the URL with a user.
     */
    public function forUser(User $user): static
    {
        return $this->for($user);
    }
}
