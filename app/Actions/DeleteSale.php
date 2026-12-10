<?php

namespace App\Actions;

use App\Actions\Concerns\PlanState;
use App\Actions\Concerns\ValidatesVaInput;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteSale
{
    use AsAction;
    use PlanState;
    use ValidatesVaInput;

    public function handle(User $user, Plan $plan, Sale $sale, string $expectedFingerprint): void
    {
        DB::transaction(function () use ($user, $plan, $sale, $expectedFingerprint): void {
            $plan = $this->ownedPlan($user, $plan, lock: true);
            $this->assertActive($plan);
            $sale = $this->assertLatestSale($plan, $sale);

            if (! hash_equals($expectedFingerprint, $plan->stateFingerprint())) {
                $this->fingerprintMismatch();
            }

            $sale->delete();
        }, attempts: 5);
    }
}
