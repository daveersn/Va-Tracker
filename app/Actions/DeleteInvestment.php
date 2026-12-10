<?php

namespace App\Actions;

use App\Actions\Concerns\PlanState;
use App\Actions\Concerns\ValidatesVaInput;
use App\Models\Investment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteInvestment
{
    use AsAction;
    use PlanState;
    use ValidatesVaInput;

    public function handle(User $user, Investment $investment, string $expectedFingerprint): void
    {
        DB::transaction(function () use ($user, $investment, $expectedFingerprint): void {
            // Lock before any read can establish a stale snapshot on MySQL.
            $plan = $this->ownedPlan($user, (int) $investment->plan_id, lock: true);
            $this->assertActive($plan);
            $currentInvestment = $this->assertLatestInvestment($plan, $investment);

            if (! hash_equals($expectedFingerprint, self::fingerprint($plan, $currentInvestment))) {
                $this->fingerprintMismatch();
            }

            $currentInvestment->delete();
        }, attempts: 5);
    }

    public static function fingerprint(Plan $plan, Investment $investment): string
    {
        $latest = $plan->investments()->orderByDesc('period')->orderByDesc('id')->first();

        return hash('sha256', json_encode([
            'plan' => $plan->stateFingerprint(),
            'latest' => $latest?->getRawOriginal(),
            'investment_id' => $investment->getKey(),
            'investment' => $investment->getRawOriginal(),
        ], JSON_THROW_ON_ERROR));
    }
}
