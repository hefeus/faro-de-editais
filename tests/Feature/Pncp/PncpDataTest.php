<?php

use App\Integrations\Pncp\Data\Documento;
use App\Integrations\Pncp\Data\Item;

it('maps the decision fields of an item from the PNCP payload', function () {
    $item = Item::fromArray(pncpFixture('itens')[0]);

    expect($item->criterioJulgamentoNome)->toBe('Menor preço')
        ->and($item->tipoBeneficioNome)->toBe('Não se aplica')
        ->and($item->materialOuServicoNome)->toBe('Serviço')
        ->and($item->orcamentoSigiloso)->toBeFalse()
        ->and($item->unidadeMedida)->toBe('HORA');
});

it('maps an item without the decision fields to null and false', function () {
    $payload = pncpFixture('itens')[0];
    unset($payload['criterioJulgamentoNome'], $payload['tipoBeneficioNome'], $payload['materialOuServicoNome'], $payload['orcamentoSigiloso']);

    $item = Item::fromArray($payload);

    expect($item->criterioJulgamentoNome)->toBeNull()
        ->and($item->tipoBeneficioNome)->toBeNull()
        ->and($item->materialOuServicoNome)->toBeNull()
        ->and($item->orcamentoSigiloso)->toBeFalse();
});

it('maps a sigiloso item', function () {
    $item = Item::fromArray([...pncpFixture('itens')[0], 'orcamentoSigiloso' => true, 'valorUnitarioEstimado' => null]);

    expect($item->orcamentoSigiloso)->toBeTrue()
        ->and($item->valorUnitarioEstimado)->toBeNull();
});

it('maps the publication date of a document as a Brasília time', function () {
    $documento = Documento::fromArray(pncpFixture('arquivos')[1]);

    expect($documento->titulo)->toBe('Termo de Referência')
        ->and($documento->dataPublicacaoPncp)->toBe('2026-12-20T13:40:14-03:00');
});

it('maps a document without a valid publication date to null', function (mixed $data) {
    $documento = Documento::fromArray([...pncpFixture('arquivos')[0], 'dataPublicacaoPncp' => $data]);

    expect($documento->dataPublicacaoPncp)->toBeNull();
})->with([
    'missing' => [null],
    'empty' => [''],
    'invalid' => ['not a date'],
]);

it('detects an ME/EPP benefit only when the name does not deny it', function (?string $nome, bool $esperado) {
    $item = Item::fromArray([...pncpFixture('itens')[0], 'tipoBeneficioNome' => $nome]);

    expect($item->temBeneficioMeEpp())->toBe($esperado);
})->with([
    'exclusive participation' => ['Participação exclusiva para ME/EPP', true],
    'reserved quota with spaces' => ['Cota reservada para ME / EPP', true],
    'not applicable' => ['Não se aplica', false],
    'negated with não' => ['Não há benefício para ME/EPP', false],
    'negated with sem' => ['Sem benefício ME/EPP', false],
    'null name' => [null, false],
]);
