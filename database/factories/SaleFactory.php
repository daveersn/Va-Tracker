<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sale> */
class SaleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory()->state([
                'start_period' => '2026-02-01',
                'opening_period' => '2026-01-01',
                'opening_quantity' => 10,
                'opening_invested_amount' => 100_000,
                'opening_target_amount' => 75_000,
            ]),
            'sold_on' => '2026-02-05',
            'unit_price' => '120',
            'sold_quantity' => 2,
            'fees' => 0,
            'gross_proceeds' => 24_000,
            'net_proceeds' => 24_000,
            'sold_cost' => 20_000,
            'realized_result' => 4_000,
            'quantity_after' => 8,
            'cost_after' => 80_000,
            'remaining_value' => 96_000,
            'reduce_target' => false,
            'target_before' => 150_000,
            'target_after' => 150_000,
        ];
    }
}
