<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');

        // A generated column accepts only IMMUTABLE functions, and unaccent() is STABLE.
        // The wrapper names the dictionary explicitly, so the result does not depend on search_path.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION immutable_unaccent(text) RETURNS text
            LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
            AS $$ SELECT public.unaccent('public.unaccent'::regdictionary, $1) $$
        SQL);

        Schema::create('licitacoes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_controle_pncp')->unique();
            $table->string('orgao_cnpj', 14);
            $table->string('orgao_nome');
            $table->string('unidade_nome')->nullable();
            $table->unsignedSmallInteger('ano_compra');
            $table->unsignedInteger('sequencial_compra');
            $table->string('numero_compra')->nullable();
            $table->unsignedSmallInteger('modalidade_id');
            $table->string('modalidade_nome');
            $table->unsignedSmallInteger('situacao_id');
            $table->string('situacao_nome');
            $table->text('objeto');
            $table->text('informacao_complementar')->nullable();
            $table->decimal('valor_estimado', 18, 2)->nullable();
            $table->boolean('srp')->default(false);
            $table->char('uf', 2);
            $table->string('municipio')->nullable();
            $table->string('codigo_ibge', 7)->nullable();
            $table->text('link_sistema_origem')->nullable();
            $table->timestampTz('publicada_em');
            $table->timestampTz('abertura_em')->nullable();
            $table->timestampTz('encerramento_em')->nullable();
            $table->timestampTz('atualizada_no_pncp_em')->nullable();
            $table->timestampsTz();

            $table->index('publicada_em');
            $table->index(['uf', 'publicada_em']);
            $table->index('encerramento_em');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE licitacoes ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (
                setweight(to_tsvector('portuguese', immutable_unaccent(coalesce(objeto, ''))), 'A') ||
                setweight(to_tsvector('portuguese', immutable_unaccent(coalesce(orgao_nome, '') || ' ' || coalesce(unidade_nome, ''))), 'B') ||
                setweight(to_tsvector('portuguese', immutable_unaccent(coalesce(municipio, ''))), 'C')
            ) STORED
        SQL);

        DB::statement('CREATE INDEX licitacoes_search_vector_index ON licitacoes USING GIN (search_vector)');
    }

    public function down(): void
    {
        Schema::dropIfExists('licitacoes');
        DB::statement('DROP FUNCTION IF EXISTS immutable_unaccent(text)');
    }
};
