<?php

namespace App\Models;

use App\Casts\UnitPriceCast;
use App\Support\Decimal;
use Carbon\CarbonInterface;
use Cknow\Money\Casts\MoneyIntegerCast;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'after_investment_id', 'sold_on', 'unit_price', 'sold_quantity', 'fees', 'gross_proceeds',
    'net_proceeds', 'sold_cost', 'realized_result', 'quantity_after', 'cost_after', 'remaining_value',
    'reduce_target', 'target_before', 'target_after', 'target_effective_period',
])]
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function period(): CarbonInterface
    {
        return $this->sold_on->copy()->startOfMonth();
    }

    public function follows(?Investment $investment): bool
    {
        return $investment === null || (int) $this->after_investment_id === $investment->getKey();
    }

    public function targetAtEffectivePeriod(int $increment): ?int
    {
        if ($this->target_effective_period === null) {
            return null;
        }

        return Decimal::add(
            (int) $this->getRawOriginal('target_after'),
            $this->target_effective_period->equalTo($this->period()) ? 0 : $increment,
        );
    }

    protected function casts(): array
    {
        return [
            'sold_on' => 'date:Y-m-d',
            'unit_price' => UnitPriceCast::class,
            'sold_quantity' => 'integer',
            'fees' => MoneyIntegerCast::class.':EUR',
            'gross_proceeds' => MoneyIntegerCast::class.':EUR',
            'net_proceeds' => MoneyIntegerCast::class.':EUR',
            'sold_cost' => MoneyIntegerCast::class.':EUR',
            'realized_result' => MoneyIntegerCast::class.':EUR',
            'quantity_after' => 'integer',
            'cost_after' => MoneyIntegerCast::class.':EUR',
            'remaining_value' => MoneyIntegerCast::class.':EUR',
            'reduce_target' => 'boolean',
            'target_before' => MoneyIntegerCast::class.':EUR',
            'target_after' => MoneyIntegerCast::class.':EUR',
            'target_effective_period' => 'date:Y-m-d',
        ];
    }
}
