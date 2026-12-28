<?php

namespace Database\Factories;

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => ChatRole::User,
            'content' => fake()->sentence(),
        ];
    }

    public function fromUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => ChatRole::User,
        ]);
    }

    public function fromAssistant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => ChatRole::Assistant,
        ]);
    }
}
