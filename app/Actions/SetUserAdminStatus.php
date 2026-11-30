<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

class SetUserAdminStatus
{
    use AsAction;

    public function handle(User $actor, User $account, bool $isAdmin): void
    {
        DB::transaction(function () use ($actor, $account, $isAdmin): void {
            $lockedUsers = User::query()->whereKey([$actor->getKey(), $account->getKey()])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currentActor = $lockedUsers->get($actor->getKey());
            $currentAccount = $lockedUsers->get($account->getKey());

            abort_if($currentActor === null || $currentAccount === null, 404);
            Gate::forUser($currentActor)->authorize('manageAdminAccess', $currentAccount);

            $currentAccount->is_admin = $isAdmin;
            $currentAccount->save();
        }, attempts: 5);
    }
}
