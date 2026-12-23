<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['admin.dashboard', 'admin.users.index']);

it('forbids users who are not admins', function (string $route) {
    $this->actingAs(User::factory()->create())
        ->get(route($route))
        ->assertForbidden();
})->with(['admin.dashboard', 'admin.users.index']);

it('shows the dashboard to admins', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->has('metrics.usuarios')
            ->has('metrics.sync')
            ->has('metrics.alertas')
            ->has('metrics.filas'));
});

it('shares the admin flag with the frontend', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('licitacoes.index'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.is_admin', true));
});
