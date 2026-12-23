<?php

namespace Database\Factories;

use App\Models\Licitacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Licitacao>
 */
class LicitacaoFactory extends Factory
{
    private const array OBJETOS = [
        'Registro de preços para aquisição de material de limpeza e higiene',
        'Contratação de empresa para pavimentação asfáltica de vias urbanas',
        'Aquisição de gêneros alimentícios para a merenda escolar',
        'Locação de veículo tipo trator para corte de terra',
        'Aquisição de equipamentos de informática e periféricos',
        'Contratação de serviços de manutenção predial preventiva e corretiva',
        'Fornecimento de combustível para a frota municipal',
        'Aquisição de medicamentos para a rede básica de saúde',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cnpj = fake()->numerify('##############');
        $ano = 2026;
        $sequencial = fake()->unique()->numberBetween(1, 999_999);
        $publicadaEm = now()->subHours(fake()->numberBetween(1, 48));

        return [
            'numero_controle_pncp' => sprintf('%s-1-%06d/%d', $cnpj, $sequencial, $ano),
            'orgao_cnpj' => $cnpj,
            'orgao_nome' => 'MUNICIPIO DE '.mb_strtoupper(fake()->city()),
            'unidade_nome' => 'Prefeitura Municipal',
            'ano_compra' => $ano,
            'sequencial_compra' => $sequencial,
            'numero_compra' => (string) fake()->numberBetween(1, 300),
            'modalidade_id' => 6,
            'modalidade_nome' => 'Pregão - Eletrônico',
            'situacao_id' => 1,
            'situacao_nome' => 'Divulgada no PNCP',
            'objeto' => fake()->randomElement(self::OBJETOS),
            'informacao_complementar' => null,
            'valor_estimado' => fake()->randomFloat(2, 1_000, 2_000_000),
            'srp' => true,
            'uf' => fake()->randomElement(['SP', 'RJ', 'MG', 'RN', 'AL', 'TO']),
            'municipio' => fake()->city(),
            'codigo_ibge' => fake()->numerify('#######'),
            'link_sistema_origem' => null,
            'publicada_em' => $publicadaEm,
            'abertura_em' => $publicadaEm->addDay(),
            'encerramento_em' => $publicadaEm->addDays(10),
            'atualizada_no_pncp_em' => $publicadaEm,
            'processo' => fake()->numerify('###.###.######'),
            'modo_disputa_nome' => 'Aberto-Fechado',
            'amparo_legal_nome' => 'Lei 14.133/2021, Art. 28, I',
            'amparo_legal_descricao' => 'pregão: modalidade de licitação obrigatória para aquisição de bens e serviços comuns',
            'instrumento_convocatorio_nome' => 'Edital',
            'plataforma_nome' => 'BNC',
        ];
    }

    public function encerrada(): static
    {
        return $this->state(fn (): array => ['encerramento_em' => now()->subDay()]);
    }
}
