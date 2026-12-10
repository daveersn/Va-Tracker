<?php

namespace App\Actions\Concerns;

use App\Models\Investment;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

trait PlanState
{
    private function ownedPlan(User $user, Plan|int $plan, bool $lock = false): Plan
    {
        $query = Plan::query();
        if ($lock) {
            $query->lockForUpdate();
        }

        $current = $query->find($plan instanceof Plan ? $plan->getKey() : $plan);

        if (! $current) {
            throw ValidationException::withMessages(['plan' => 'Il PAC non è più disponibile.']);
        }

        if ((int) $current->user_id !== (int) $user->getKey()) {
            throw new AuthorizationException('Non puoi accedere a questo PAC.');
        }

        return $current;
    }

    private function assertActive(Plan $plan): void
    {
        if ($plan->status !== 'active') {
            throw ValidationException::withMessages(['plan' => 'Il PAC è chiuso e non può essere modificato.']);
        }
    }

    private function latestInvestment(Plan $plan): ?Investment
    {
        return $plan->investments()->orderByDesc('period')->orderByDesc('id')->first();
    }

    private function planStateFingerprint(Plan $plan): string
    {
        $latest = $this->latestInvestment($plan);

        return hash('sha256', json_encode([
            'plan' => $plan->stateFingerprint(),
            'latest' => $latest?->getRawOriginal(),
        ], JSON_THROW_ON_ERROR));
    }

    private function assertLatestInvestment(Plan $plan, Investment $investment): Investment
    {
        $current = Investment::query()->find($investment->getKey());

        if (! $current || $current->plan_id !== $plan->getKey()) {
            throw ValidationException::withMessages(['investment' => 'La rilevazione non è più disponibile.']);
        }

        $latest = $plan->latestOperation();

        if (! $latest instanceof Investment || ! $latest->is($current)) {
            throw ValidationException::withMessages(['investment' => 'È possibile modificare o eliminare solo l’ultima operazione del PAC.']);
        }

        return $current;
    }

    private function assertLatestSale(Plan $plan, Sale $sale): Sale
    {
        $latest = $plan->latestOperation();

        if (! $latest instanceof Sale || ! $latest->is($sale)) {
            throw ValidationException::withMessages(['sale' => 'È possibile modificare o eliminare solo l’ultima operazione del PAC.']);
        }

        return $latest;
    }

    /** @return array{int, int, int} */
    private function positionBefore(Plan $plan, ?Investment $editing = null): array
    {
        $previousInvestment = $editing
            ? $plan->investments()->where('period', '<', $editing->period->toDateString())->orderByDesc('period')->first()
            : $plan->latestInvestment;

        return $plan->position($previousInvestment, $plan->latestSale);
    }
}
