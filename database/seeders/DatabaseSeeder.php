<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Usuário Demo',
            'email' => 'demo@radar-licitacoes.test',
        ]);

        $demo->alerts()->create(['palavra_chave' => 'pavimentação', 'somente_abertas' => true]);
    }
}
