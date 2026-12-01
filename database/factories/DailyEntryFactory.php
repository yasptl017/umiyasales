<?php

namespace Database\Factories;

use App\Models\DailyEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyEntry>
 */
class DailyEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'attendance' => collect(DailyEntry::STAFF)
                ->mapWithKeys(fn (string $name) => [$name => fake()->randomElement(['full', 'half', null])])
                ->filter()
                ->all(),
            'open_time' => DailyEntry::DEFAULT_OPEN,
            'close_time' => DailyEntry::DEFAULT_CLOSE,
            'sales_online' => fake()->numberBetween(0, 20000),
            'sales_offline' => fake()->numberBetween(0, 20000),
            'purchase_online' => fake()->numberBetween(0, 10000),
            'purchase_offline' => fake()->numberBetween(0, 10000),
            'expense_online' => fake()->numberBetween(0, 2000),
            'expense_offline' => fake()->numberBetween(0, 2000),
            'udhar' => fake()->numberBetween(0, 5000),
            'remark' => fake()->optional()->sentence(),
        ];
    }
}
