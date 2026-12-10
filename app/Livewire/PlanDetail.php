<?php

namespace App\Livewire;

use App\Actions\DeleteInvestment;
use App\Actions\DeletePlan;
use App\Actions\DeleteSale;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\Sale;
use App\Services\PlanHistory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PlanDetail extends Component
{
    public Plan $plan;

    #[Locked]
    public string $planFingerprint;

    #[Locked]
    public ?int $investmentId = null;

    #[Locked]
    public ?string $investmentFingerprint = null;

    #[Locked]
    public ?int $saleId = null;

    public function mount(Plan $plan): void
    {
        abort_unless((int) $plan->user_id === (int) auth()->id(), 404);

        $this->plan = $plan->load(['latestInvestment', 'latestSale']);
        $this->planFingerprint = $plan->stateFingerprint();

        if ($plan->status === 'active') {
            $latest = $plan->latestOperation();
            if ($latest instanceof Investment) {
                $this->investmentId = $latest->getKey();
                $this->investmentFingerprint = DeleteInvestment::fingerprint($plan, $latest);
            } elseif ($latest instanceof Sale) {
                $this->saleId = $latest->getKey();
            }
        }
    }

    public function deletePlan(): void
    {
        DeletePlan::run(auth()->user(), $this->plan, $this->planFingerprint);
        session()->flash('status', 'PAC eliminato.');
        $this->redirectRoute('plans.index');
    }

    public function deleteInvestment(): void
    {
        abort_if($this->investmentId === null || $this->investmentFingerprint === null, 404);
        $investment = $this->plan->investments()->findOrFail($this->investmentId);

        DeleteInvestment::run(auth()->user(), $investment, $this->investmentFingerprint);

        session()->flash('status', 'Registrazione eliminata.');
        $this->redirectRoute('plans.show', ['plan' => $this->plan]);
    }

    public function deleteSale(): void
    {
        abort_if($this->saleId === null, 404);
        $sale = $this->plan->sales()->findOrFail($this->saleId);
        DeleteSale::run(auth()->user(), $this->plan, $sale, $this->planFingerprint);

        session()->flash('status', 'Vendita eliminata.');
        $this->redirectRoute('plans.show', ['plan' => $this->plan]);
    }

    public function render(PlanHistory $history): View
    {
        $data = $history->forUser(auth()->user(), $this->plan->getKey());
        $plan = $data['plan'];
        $period = now()->startOfMonth()->toDateString();
        $active = $plan->status === 'active';
        $canRecord = $active && $period >= $plan->firstRecordablePeriod();
        $latest = $plan->latestOperation();
        $historyRows = array_reverse(array_filter(
            $data['monthlyHistory'],
            fn (array $row): bool => ! $canRecord || $row['period'] !== substr($period, 0, 7),
        ));
        $calendarStart = $data['monthlyHistory'][0]['period'] ?? substr($period, 0, 7);

        foreach ($data['investments'] as $investment) {
            $month = $investment->period->format('Y-m');

            if ($month < $calendarStart) {
                $historyRows[] = [
                    'period' => $month,
                    'target' => (int) $investment->getRawOriginal('target_amount'),
                    'actual' => (int) $investment->getRawOriginal('portfolio_value_before'),
                    'investment' => $investment,
                ];
            }
        }

        return view('livewire.plan-detail', [
            ...$data,
            'active' => $active,
            'manageableSaleId' => $active && $latest instanceof Sale && $latest->getKey() === $this->saleId ? $this->saleId : null,
            'manageableInvestmentId' => $active && $latest instanceof Investment && $latest->getKey() === $this->investmentId ? $this->investmentId : null,
            'period' => $period,
            'canRecord' => $canRecord,
            'historyRows' => $this->withSales($data['operations'], $historyRows),
            'canEdit' => $plan->configurationEditable(),
            'canDelete' => $plan->deletable(),
            'canContinue' => $active && $plan->successor === null
                && $period > max($plan->start_period->toDateString(), $plan->opening_period?->toDateString() ?? '', $plan->latestInvestment?->period->toDateString() ?? '', $plan->latestSale?->period()->toDateString() ?? ''),
        ])->title($plan->instrument->ticker);
    }

    /**
     * @param  list<Investment|Sale>  $operations
     * @param  list<array{period: string, target: int, actual: ?int, investment: ?Investment}>  $historyRows
     * @return list<array{sale: Sale}|array{period: string, target: int, actual: ?int, investment: ?Investment}>
     */
    private function withSales(array $operations, array $historyRows): array
    {
        $months = array_column($historyRows, null, 'period');
        $operationsByMonth = collect($operations)->groupBy(
            fn (Investment|Sale $operation): string => ($operation instanceof Sale ? $operation->sold_on : $operation->period)->format('Y-m'),
        );
        $periods = array_unique([...array_keys($months), ...$operationsByMonth->keys()->all()]);
        rsort($periods);
        $rows = [];

        foreach ($periods as $period) {
            $month = $months[$period] ?? null;

            foreach ($operationsByMonth->get($period, []) as $operation) {
                if ($operation instanceof Sale) {
                    $rows[] = ['sale' => $operation];
                } elseif ($month !== null) {
                    $rows[] = $month;
                }
            }

            if ($month !== null && $month['investment'] === null) {
                $rows[] = $month;
            }
        }

        return $rows;
    }
}
