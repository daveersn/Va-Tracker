<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:grant-admin-access {email}')]
#[Description('Concede l’accesso al pannello amministrativo a un account esistente')]
class GrantAdminAccess extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Nessun account trovato con questo indirizzo email.');

            return self::FAILURE;
        }

        $user->is_admin = true;
        $user->save();

        $this->info('Accesso amministrativo attivo per '.$user->email.'.');

        return self::SUCCESS;
    }
}
