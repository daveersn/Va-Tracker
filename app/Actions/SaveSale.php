<?php

namespace App\Actions;

use App\Actions\Concerns\PlanState;
use App\Actions\Concerns\ValidatesVaInput;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class SaveSale
{
    use AsAction;
    use PlanState;
    use ValidatesVaInput;

    /** @param array<string, mixed> $input */
    public function handle(User $user, Plan $plan, array $input, string $expectedFingerprint, ?Sale $editing = null): Sale
    {
        return DB::transaction(function () use ($user, $plan, $input, $expectedFingerprint, $editing): Sale {
            $plan = $this->ownedPlan($user, $plan, lock: true);
            $preview = PreviewSale::run($user, $plan, $input, $editing);

            if (! hash_equals($expectedFingerprint, $preview['fingerprint'])) {
                $this->fingerprintMismatch();
            }

            $sale = $editing === null ? new Sale : $this->assertLatestSale($plan, $editing);
            $sale->fill($preview['snapshot']);
            $plan->sales()->save($sale);

            if ($plan->configuration_locked_at === null) {
                $plan->configuration_locked_at = now();
                $plan->save();
            }

            return $sale->refresh();
        }, attempts: 5);
    }
}
