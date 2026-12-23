<?php

use App\Models\Alert;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@faro.test']);
});

it('lists users with their alert count and suspend permission', function () {
    $user = User::factory()->create(['created_at' => now()->addMinute()]);
    Alert::factory()->count(2)->for($user)->create();

    $this->actingAs($this->admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 2)
            ->where('users.data.0.id', $user->id)
            ->where('users.data.0.alertas', 2)
            ->where('users.data.0.pode_suspender', true)
            ->where('users.data.1.id', $this->admin->id)
            ->where('users.data.1.pode_suspender', false));
});

it('searches by name or e-mail, case insensitive', function () {
    User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@exemplo.test']);
    User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@outro.test']);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['busca' => 'SOUZA']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Ana Souza')
            ->where('busca', 'SOUZA'));

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['busca' => 'outro.test']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Bruno'));
});
