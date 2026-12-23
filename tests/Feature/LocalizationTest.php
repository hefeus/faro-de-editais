<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Inertia\Testing\AssertableInertia as Assert;

it('returns validation errors in Portuguese', function () {
    $this->post(route('login.store'), ['email' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'email' => 'O campo e-mail é obrigatório.',
            'password' => 'O campo senha é obrigatório.',
        ]);
});

it('returns failed login message in Portuguese', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'Estas credenciais não correspondem aos nossos registros.']);
});

it('returns domain validation errors in Portuguese', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('alertas.store'), ['palavra_chave' => '', 'somente_abertas' => false])
        ->assertSessionHasErrors(['palavra_chave' => 'Informe uma palavra-chave ou um estado.']);
});

it('shares the active translations with Inertia pages', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="pt-BR"', escape: false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('translations.Log in', 'Acessar')
            ->where('translations.Remember me', 'Manter conectado')
        );
});

it('renders the reset password notification in Portuguese', function () {
    $user = User::factory()->create();

    $mail = (new ResetPassword('token'))->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Redefina sua senha')
        ->and($mail->actionText)->toBe('Redefinir senha')
        ->and($html)->toContain('Você está recebendo este e-mail porque recebemos uma solicitação de redefinição de senha para a sua conta.')
        ->and($html)->toContain('Atenciosamente,')
        ->and($html)->toContain('Olá!');
});
