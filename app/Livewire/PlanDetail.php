<?php

namespace App\Livewire;

use App\Actions\DeleteInvestment;
use App\Actions\DeletePlan;
use App\Models\Plan;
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

    public function mount(Plan $plan): void
    {
        abort_unless((int) $plan->user_id === (int) auth()->id(), 404);

        $this->plan = $plan->load('latestInvestment');
        $this->planFingerprint = $plan->stateFingerprint();
        $this->captureLatestInvestment($plan);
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

    public function render(PlanHistory $history): View
    {
        $data = $history->forUser(auth()->user(), $this->plan->getKey());
        $plan = $data['plan'];
        $period = now()->startOfMonth()->toDateString();
        $active = $plan->status === 'active';
        $canRecord = $active && $period >= $plan->firstRecordablePeriod();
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
            'period' => $period,
            'canRecord' => $canRecord,
            'historyRows' => $historyRows,
            'canEdit' => $plan->configurationEditable(),
            'canDelete' => $plan->deletable(),
            'canContinue' => $active && $plan->successor === null
                && $period > max($plan->start_period->toDateString(), $plan->opening_period?->toDateString() ?? '', $plan->latestInvestment?->period->toDateString() ?? ''),
        ])->title($plan->instrument->ticker);
    }

    private function captureLatestInvestment(Plan $plan): void
    {
        if ($plan->status === 'active' && $plan->latestInvestment !== null) {
            $this->investmentId = $plan->latestInvestment->getKey();
            $this->investmentFingerprint = DeleteInvestment::fingerprint($plan, $plan->latestInvestment);
        }
    }
}
