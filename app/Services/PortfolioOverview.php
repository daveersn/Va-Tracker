<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;
use App\Support\Decimal;
use Carbon\CarbonInterface;

class PortfolioOverview
{
    /**
     * @return array{
     *     period: string,
     *     positions: list<array{
     *         plan: Plan,
     *         quantity: int,
     *         investedAmount: int,
     *         marketValue: ?int,
     *         target: ?int,
     *         lastRecordedPeriod: ?CarbonInterface,
     *         canRecord: bool,
     *         monthStatus: 'recorded'|'pending'|'not_started'|'covered'
     *     }>,
     *     totalInvested: int,
     *     totalValue: int,
     *     totalVirtualLiquidity: int,
     *     missingPrices: int,
     *     hasClosedPlans: bool
     * }
     */
    public function forUser(User $user): array
    {
        $period = now()->startOfMonth()->toDateString();
        $userPlans = Plan::query()->whereBelongsTo($user);
        $activePlans = (clone $userPlans)->where('status', 'active')
            ->with(['instrument', 'latestInvestment', 'latestSale', 'currentTargetRevision'])
            ->orderBy('instrument_id')
            ->orderBy('start_period')
            ->orderBy('id')
            ->get();

        $totalInvested = 0;
        $totalValue = 0;
        $totalVirtualLiquidity = 0;
        $missingPrices = 0;
        $positions = [];

        foreach ($activePlans as $plan) {
            $quantity = $plan->quantity();
            $investedAmount = $plan->investedAmount();
            $price = $plan->instrument->getRawOriginal('latest_price');
            $marketValue = $quantity === 0 ? 0 : ($price === null ? null : Decimal::value($quantity, (int) $price));
            $lastRecordedPeriod = $plan->latestInvestment?->period;
            $lastRecordedDate = $lastRecordedPeriod?->toDateString();
            $canRecord = $period >= $plan->firstRecordablePeriod() && ($lastRecordedDate === null || $period > $lastRecordedDate);
            $hasStarted = $plan->start_period->toDateString() <= $period;
            $hasOpeningBalance = $plan->opening_period === null || $plan->opening_period->toDateString() <= $period;

            $positions[] = [
                'plan' => $plan,
                'quantity' => $quantity,
                'investedAmount' => $investedAmount,
                'marketValue' => $marketValue,
                'target' => $hasStarted && $hasOpeningBalance ? $plan->targetFor($period) : null,
                'lastRecordedPeriod' => $lastRecordedPeriod,
                'canRecord' => $canRecord,
                'monthStatus' => match (true) {
                    $lastRecordedDate === $period => 'recorded',
                    $canRecord => 'pending',
                    ! $hasStarted => 'not_started',
                    default => 'covered',
                },
            ];

            $totalInvested = Decimal::add($totalInvested, $investedAmount);
            $totalVirtualLiquidity = Decimal::add($totalVirtualLiquidity, $plan->virtualLiquidity());

            if ($marketValue === null) {
                $missingPrices++;
            } else {
                $totalValue = Decimal::add($totalValue, $marketValue);
            }
        }

        usort($positions, fn (array $first, array $second): int => $second['canRecord'] <=> $first['canRecord']);

        return [
            'period' => $period,
            'positions' => $positions,
            'totalInvested' => $totalInvested,
            'totalValue' => $totalValue,
            'totalVirtualLiquidity' => $totalVirtualLiquidity,
            'missingPrices' => $missingPrices,
            'hasClosedPlans' => $userPlans->where('status', 'closed')->exists(),
        ];
    }
}
