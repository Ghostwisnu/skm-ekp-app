<?php

namespace Database\Factories;

use App\Models\DailyCost;
use App\Models\DailyCostExtra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyCostExtra>
 */
class DailyCostExtraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'daily_cost_id' => DailyCost::factory(),
            'nama_biaya' => fake()->randomElement(['Bensin', 'Minyak', 'Obongan', 'Uang Makan', 'Uang Surat', 'Komponen Lain 1', 'Komponen Lain 2']),
            'nominal' => fake()->numberBetween(10000, 500000),
        ];
    }
}
