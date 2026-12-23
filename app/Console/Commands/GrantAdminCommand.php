<?php

namespace App\Console\Commands;

use App\Actions\Admin\GrantAdminAccess;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:grant {email : E-mail do usuário} {--revoke : Remove o acesso de admin}')]
#[Description('Concede ou remove o acesso ao painel /admin')]
class GrantAdminCommand extends Command
{
    public function handle(GrantAdminAccess $grant): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($user === null) {
            $this->error("Usuário não encontrado: {$email}");

            return self::FAILURE;
        }

        $revoke = (bool) $this->option('revoke');
        $grant($user, granted: ! $revoke);

        $this->info($revoke ? "{$user->email} não é mais admin." : "{$user->email} agora é admin.");

        return self::SUCCESS;
    }
}
