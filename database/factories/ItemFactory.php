<?php

namespace Database\Factories;

use App\Enums\ItemCondition;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_id' => Warehouse::factory(),
            'name' => fake()->words(3, true),
            'code' => strtoupper(fake()->unique()->bothify('BRG-####')),
            'description' => fake()->sentence(),
            'condition' => ItemCondition::Good,
            'entered_at' => fake()->date(),
        ];
    }

    public function minorDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'condition' => ItemCondition::MinorDamage,
        ]);
    }

    public function majorDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'condition' => ItemCondition::MajorDamage,
        ]);
    }

    public function totalDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'condition' => ItemCondition::TotalDamage,
        ]);
    }

    public function withoutDescription(): static
    {
        return $this->state(fn (array $attributes): array => [
            'description' => null,
        ]);
    }
}
