<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('licitacao_id')->constrained('licitacoes')->cascadeOnDelete();
            $table->timestampTz('sent_at');

            $table->unique(['alert_id', 'licitacao_id']);
            $table->index('licitacao_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_deliveries');
    }
};
