<?php

namespace App\Actions;

use App\Actions\Concerns\PlanState;
use App\Actions\Concerns\ValidatesVaInput;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\User;
use App\Support\Decimal;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use OverflowException;

class PreviewSale
{
    use AsAction;
    use PlanState;
    use ValidatesVaInput;

    /**
     * @param  array<string, mixed>  $input
     * @return array{fingerprint: string, suggested_target: int, effective_target: ?int, snapshot: array<string, bool|int|string|null>}
     */
    public function handle(User $user, Plan $plan, array $input, ?Sale $editing = null): array
    {
        $plan = $this->ownedPlan($user, $plan);
        $this->assertActive($plan);
        $editing = $editing === null ? null : $this->assertLatestSale($plan, $editing);
        $data = $this->validate($input, [
            'sold_on' => [$editing === null ? 'required' : 'exclude', 'date_format:Y-m-d'],
            'unit_price' => ['required', 'string'],
            'sold_quantity' => ['required'],
            'fees' => ['nullable', 'string'],
            'reduce_target' => ['required', 'boolean'],
        ]);

        $soldOn = $editing?->sold_on->toDateString() ?? $this->date($data['sold_on'], 'sold_on');
        $month = CarbonImmutable::parse($soldOn)->startOfMonth();
        $monthStart = $month->toDateString();
        $investment = $plan->latestInvestment;
        $previousSale = $editing === null ? $plan->latestSale : $plan->sales()->whereKeyNot($editing->getKey())->first();

        if ($editing === null && ($soldOn < $plan->firstSaleDate() || $soldOn > today()->toDateString())) {
            throw ValidationException::withMessages(['sold_on' => 'Scegli una data tra l’ultima operazione del PAC e oggi, dopo il saldo di apertura.']);
        }

        $soldQuantity = $this->quantity($data['sold_quantity'], 'sold_quantity');
        [$quantity, $cost] = $plan->position($investment, $previousSale);

        if ($soldQuantity === 0 || $soldQuantity > $quantity) {
            throw ValidationException::withMessages(['sold_quantity' => 'Inserisci almeno una quota, fino al numero di quote possedute.']);
        }

        $price = $this->price($data['unit_price'], 'unit_price');
        $fees = $this->money(($data['fees'] ?? '') === '' ? '0' : $data['fees'], 'fees');
        $quantityAfter = $quantity - $soldQuantity;
        $increment = (int) $plan->getRawOriginal('monthly_increment');
        $monthRecorded = $investment?->period->toDateString() === $monthStart;
        $effectivePeriod = $monthRecorded ? $month->addMonth()->toDateString() : $monthStart;
        $reduceTarget = (bool) $data['reduce_target'];

        try {
            $soldCost = BigInteger::of($cost)->multipliedBy($soldQuantity)->dividedBy($quantity, RoundingMode::HalfUp)->toInt();
            $grossProceeds = Decimal::value($soldQuantity, $price);
            $netProceeds = $grossProceeds - $fees;
            $remainingMicros = Decimal::multiply($quantityAfter, $price);
            $targetBefore = $monthRecorded ? $plan->targetBeforeIncrementFor($effectivePeriod, $editing) : $plan->targetFor($monthStart, $editing);
            $suggestedTarget = $this->suggestedTarget($targetBefore, $increment, $remainingMicros);
            $changesTarget = $reduceTarget && $suggestedTarget < $targetBefore;
            $effectiveTarget = $changesTarget ? Decimal::add($suggestedTarget, $monthRecorded ? $increment : 0) : null;
        } catch (OverflowException) {
            throw ValidationException::withMessages(['unit_price' => 'Il calcolo supera i limiti numerici supportati.']);
        }

        try {
            $result = Decimal::add($netProceeds, -$soldCost);
        } catch (OverflowException) {
            throw ValidationException::withMessages(['fees' => 'Il risultato supera i limiti numerici supportati.']);
        }

        if ($result === PHP_INT_MIN) {
            throw ValidationException::withMessages(['fees' => 'Il risultato supera i limiti numerici supportati.']);
        }

        $snapshot = [
            'after_investment_id' => $investment?->getKey(),
            'sold_on' => $soldOn,
            'unit_price' => Decimal::formatPrice($price),
            'sold_quantity' => $soldQuantity,
            'fees' => $fees,
            'gross_proceeds' => $grossProceeds,
            'net_proceeds' => $netProceeds,
            'sold_cost' => $soldCost,
            'realized_result' => $result,
            'quantity_after' => $quantityAfter,
            'cost_after' => $cost - $soldCost,
            'remaining_value' => Decimal::roundMoney($remainingMicros),
            'reduce_target' => $reduceTarget,
            'target_before' => $targetBefore,
            'target_after' => $reduceTarget ? $suggestedTarget : $targetBefore,
            'target_effective_period' => $changesTarget ? $effectivePeriod : null,
        ];

        return [
            'fingerprint' => hash('sha256', json_encode([$plan->stateFingerprint(), $editing?->getKey(), $snapshot], JSON_THROW_ON_ERROR)),
            'suggested_target' => $suggestedTarget,
            'effective_target' => $effectiveTarget,
            'snapshot' => $snapshot,
        ];
    }

    private function suggestedTarget(int $target, int $increment, int $remainingMicros): int
    {
        if ($remainingMicros === 0) {
            return 0;
        }

        $difference = BigInteger::of($target)->multipliedBy(10_000)->minus($remainingMicros);
        if ($difference->isNegative()) {
            return $target;
        }

        $steps = $difference->dividedBy(BigInteger::of($increment)->multipliedBy(10_000), RoundingMode::HalfDown)->toInt();

        return $target - min($steps, intdiv($target, $increment)) * $increment;
    }
}
