<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('palavra_chave', 120)->nullable();
            $table->char('uf', 2)->nullable();
            $table->boolean('somente_abertas')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestampTz('last_sent_at')->nullable();
            $table->timestampsTz();

            $table->index(['user_id', 'created_at']);
            $table->index('ativo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
