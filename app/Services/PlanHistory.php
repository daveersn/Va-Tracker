<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\User;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class PlanHistory
{
    private const int MONTH_LIMIT = 180;

    /**
     * @return array{
     *     plan: Plan,
     *     investments: Collection<int, Investment>,
     *     monthlyHistory: list<array{period: string, target: int, actual: ?int, investment: ?Investment}>,
     *     latestInvestment: ?Investment,
     *     operations: list<Investment|Sale>,
     *     quote: ?string,
     *     usesSalePrice: bool,
     *     quoteDate: ?CarbonInterface,
     *     marketValue: ?int,
     *     target: ?int
     * }
     */
    public function forUser(User $user, int $planId): array
    {
        $plan = Plan::query()->whereBelongsTo($user)
            ->with(['instrument', 'investments', 'latestInvestment', 'latestSale', 'sales', 'previousPlan', 'successor.instrument'])
            ->findOrFail($planId);

        $currentPeriod = now()->startOfMonth()->toDateString();
        $closed = $plan->status === 'closed';
        $latestInvestment = $plan->latestInvestment;
        $latestSale = $plan->latestSale;
        $usesSalePrice = $closed && $latestSale !== null && (
            $latestInvestment === null
            || $latestSale->sold_on->gt($latestInvestment->price_date)
            || ($latestSale->sold_on->eq($latestInvestment->price_date) && $latestSale->follows($latestInvestment))
        );
        $quote = match (true) {
            $usesSalePrice => $latestSale->unit_price,
            $closed => $latestInvestment?->unit_price,
            default => $plan->instrument->latest_price,
        };
        $quoteDate = match (true) {
            $usesSalePrice => $latestSale->sold_on,
            $closed => $latestInvestment?->price_date,
            default => $plan->instrument->latest_price_date,
        };
        $quantity = $plan->quantity();
        $marketValue = $quantity === 0 ? 0 : ($quote === null ? null : Decimal::value($quantity, Decimal::price($quote)));
        $targetPeriod = $closed ? $plan->closed_period->toDateString() : $currentPeriod;
        $hasStarted = $targetPeriod >= $plan->start_period->toDateString()
            && ($plan->opening_period === null || $targetPeriod >= $plan->opening_period->toDateString());

        $investments = $plan->investments->sortByDesc(fn (Investment $investment): string => $investment->period->toDateString())->values();
        $salesByInvestment = $plan->sales->groupBy('after_investment_id');
        $operations = [];

        foreach ($investments as $investment) {
            array_push($operations, ...($salesByInvestment->get($investment->getKey()) ?? []));
            $operations[] = $investment;
        }

        array_push($operations, ...($salesByInvestment->get('') ?? []));

        return [
            'plan' => $plan,
            'operations' => $operations,
            'investments' => $investments,
            'monthlyHistory' => $this->monthlyHistory($plan, substr($currentPeriod, 0, 7)),
            'latestInvestment' => $latestInvestment,
            'quote' => $quote,
            'usesSalePrice' => $usesSalePrice,
            'quoteDate' => $quoteDate,
            'marketValue' => $marketValue,
            'target' => $hasStarted ? $plan->targetFor($targetPeriod) : null,
        ];
    }

    /** @return list<array{period: string, target: int, actual: ?int, investment: ?Investment}> */
    private function monthlyHistory(Plan $plan, string $currentMonth): array
    {
        $investmentsByMonth = $plan->investments->keyBy(fn (Investment $investment): string => $investment->period->format('Y-m'));
        $firstMonth = $plan->opening_period?->format('Y-m') ?? $plan->start_period->format('Y-m');

        if ($plan->status === 'active' && $firstMonth > $currentMonth) {
            return [];
        }

        $lastRecordedMonth = $investmentsByMonth->keys()->max() ?? $firstMonth;
        $lastMonth = $plan->status === 'closed'
            ? $plan->closed_period?->format('Y-m') ?? $lastRecordedMonth
            : max($currentMonth, $lastRecordedMonth);

        $end = CarbonImmutable::parse(max($firstMonth, $lastMonth).'-01');
        $start = max(CarbonImmutable::parse($firstMonth.'-01'), $end->subMonths(self::MONTH_LIMIT - 1));
        $history = [];

        for ($month = $start; $month <= $end; $month = $month->addMonth()) {
            $period = $month->format('Y-m');
            $investment = $investmentsByMonth->get($period);
            $valueBeforePurchase = $investment?->getRawOriginal('portfolio_value_before');

            $history[] = [
                'period' => $period,
                'target' => $investment === null ? $plan->targetFor($month->toDateString()) : (int) $investment->getRawOriginal('target_amount'),
                'actual' => $valueBeforePurchase === null ? null : (int) $valueBeforePurchase,
                'investment' => $investment,
            ];
        }

        return $history;
    }
}
