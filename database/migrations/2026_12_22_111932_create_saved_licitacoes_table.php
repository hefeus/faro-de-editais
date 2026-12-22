<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_licitacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('licitacao_id')->constrained('licitacoes')->cascadeOnDelete();
            $table->timestampsTz();

            $table->unique(['user_id', 'licitacao_id']);
            $table->index('licitacao_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_licitacoes');
    }
};
