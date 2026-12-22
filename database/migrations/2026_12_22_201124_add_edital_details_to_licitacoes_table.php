<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licitacoes', function (Blueprint $table) {
            $table->string('processo')->nullable();
            $table->string('modo_disputa_nome')->nullable();
            $table->string('amparo_legal_nome')->nullable();
            $table->text('amparo_legal_descricao')->nullable();
            $table->string('instrumento_convocatorio_nome')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('licitacoes', function (Blueprint $table) {
            $table->dropColumn([
                'processo',
                'modo_disputa_nome',
                'amparo_legal_nome',
                'amparo_legal_descricao',
                'instrumento_convocatorio_nome',
            ]);
        });
    }
};
