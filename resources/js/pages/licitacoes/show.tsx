import { Deferred, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    ExternalLink,
    FileText,
    Landmark,
    MapPin,
    Send,
    TriangleAlert,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { BookmarkButton } from '@/components/bookmark-button';
import { PrazoRestanteBadge } from '@/components/prazo-restante-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
    formatCnpj,
    formatCurrency,
    formatDate,
    formatNumber,
    formatPrazo,
} from '@/lib/format';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import type { CompraDetalhes, Item, Licitacao } from '@/types';

type Props = {
    licitacao: Licitacao;
    informacaoComplementar: string | null;
    detalhes?: CompraDetalhes;
};

const SECOES = [
    { id: 'edital', label: 'Edital' },
    { id: 'itens', label: 'Itens' },
    { id: 'documentos', label: 'Documentos' },
] as const;

function Info({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-1 font-semibold">{children}</dd>
        </div>
    );
}

function DetalhesFallback() {
    return (
        <div className="space-y-3">
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-2/3" />
        </div>
    );
}

function Indisponivel({ recurso }: { recurso: string }) {
    return (
        <p className="flex items-center gap-2 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            <TriangleAlert className="size-4" />
            {recurso} indisponíveis no momento. Tente novamente em alguns
            minutos ou consulte direto no PNCP.
        </p>
    );
}

function valoresDistintos(
    itens: Item[],
    campo: 'criterioJulgamentoNome' | 'tipoBeneficioNome',
): string[] {
    return [
        ...new Set(
            itens
                .map((item) => item[campo])
                .filter((valor): valor is string => valor !== null),
        ),
    ];
}

function BeneficiosMeEpp({ detalhes }: { detalhes?: CompraDetalhes }) {
    return (detalhes?.beneficiosMeEpp ?? []).map((nome) => (
        <Badge key={nome} variant="secondary">
            {nome}
        </Badge>
    ));
}

function CriterioJulgamento({ detalhes }: { detalhes?: CompraDetalhes }) {
    const criterios = valoresDistintos(
        detalhes?.itens ?? [],
        'criterioJulgamentoNome',
    );

    if (criterios.length === 0) {
        return '—';
    }

    return criterios.length === 1 ? criterios[0] : 'Varia por item';
}

function NavegacaoSecoes() {
    return (
        <nav
            aria-label="Seções da licitação"
            className="sticky top-0 z-10 -mx-4 border-b bg-background/95 px-4 py-2 backdrop-blur"
        >
            <ul className="flex items-center gap-1 text-sm">
                {SECOES.map((secao, posicao) => (
                    <li key={secao.id} className="flex items-center gap-1">
                        {posicao > 0 && (
                            <span aria-hidden className="text-muted-foreground">
                                ·
                            </span>
                        )}
                        <a
                            href={`#${secao.id}`}
                            className="rounded-md px-2 py-1 font-medium text-muted-foreground hover:bg-accent hover:text-foreground"
                        >
                            {secao.label}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function DadosDoEdital({
    licitacao,
    detalhes,
}: {
    licitacao: Licitacao;
    detalhes?: CompraDetalhes;
}) {
    const numeroEdital = licitacao.numero_compra
        ? `${licitacao.numero_compra}/${licitacao.ano_compra}`
        : '—';

    return (
        <dl className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <Info label="Órgão">{licitacao.orgao_nome}</Info>
            <Info label="CNPJ">{formatCnpj(licitacao.orgao_cnpj)}</Info>
            <Info label="Unidade compradora">
                {licitacao.unidade_nome ?? '—'}
            </Info>
            <Info label="Nº do edital">{numeroEdital}</Info>
            <Info label="Nº do processo">{licitacao.processo ?? '—'}</Info>
            <Info label="Modalidade">{licitacao.modalidade_nome}</Info>
            <Info label="Modo de disputa">
                {licitacao.modo_disputa_nome ?? '—'}
            </Info>
            <Info label="Instrumento convocatório">
                {licitacao.instrumento_convocatorio_nome ?? '—'}
            </Info>
            <Info label="Critério de julgamento">
                <Deferred
                    data="detalhes"
                    fallback={<Skeleton className="h-5 w-32" />}
                >
                    <CriterioJulgamento detalhes={detalhes} />
                </Deferred>
            </Info>
            <Info label="Amparo legal">
                {licitacao.amparo_legal_nome ?? '—'}
                {licitacao.amparo_legal_descricao && (
                    <span className="mt-1 block text-xs font-normal text-muted-foreground">
                        {licitacao.amparo_legal_descricao}
                    </span>
                )}
            </Info>
            <Info label="Situação">{licitacao.situacao_nome}</Info>
        </dl>
    );
}

function Documentos({ detalhes }: { detalhes?: CompraDetalhes }) {
    if (!detalhes?.disponivel) {
        return <Indisponivel recurso="Documentos" />;
    }

    if (detalhes.documentos.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                O órgão ainda não publicou documentos.
            </p>
        );
    }

    return (
        <ul className="divide-y rounded-lg border">
            {detalhes.documentos.map((documento) => (
                <li key={documento.url}>
                    <a
                        href={documento.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="flex items-center gap-3 p-4 hover:bg-accent"
                    >
                        <FileText className="size-5 text-primary" />
                        <span className="flex-1">
                            <span className="block font-medium">
                                {documento.titulo}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {documento.tipo}
                                {documento.dataPublicacaoPncp &&
                                    ` · publicado em ${formatDate(documento.dataPublicacaoPncp)}`}
                            </span>
                        </span>
                        <ExternalLink className="size-4 text-muted-foreground" />
                    </a>
                </li>
            ))}
        </ul>
    );
}

function ValorDoItem({ item, valor }: { item: Item; valor: number | null }) {
    const valorSigiloso = item.orcamentoSigiloso && valor === null;

    return valorSigiloso ? 'Sigiloso' : formatCurrency(valor);
}

function ItemMeta({ item }: { item: Item }) {
    const meta = [item.materialOuServicoNome, item.criterioJulgamentoNome]
        .filter(Boolean)
        .join(' · ');

    if (meta === '') {
        return null;
    }

    return (
        <span className="mt-1 block text-xs text-muted-foreground">{meta}</span>
    );
}

function ResumoDosItens({ detalhes }: { detalhes: CompraDetalhes }) {
    const itensComValor = detalhes.itens.filter(
        (item) => item.valorTotal !== null,
    );
    const soma = itensComValor.reduce(
        (total, item) => total + (item.valorTotal ?? 0),
        0,
    );
    const somaParcial = itensComValor.length < detalhes.itens.length;
    const quantidade = detalhes.itens.length;

    return (
        <div className="space-y-3">
            <p className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                <span>
                    <span className="text-muted-foreground">Itens: </span>
                    <span className="font-semibold">
                        {formatNumber(quantidade)}
                    </span>
                </span>
                <span>
                    <span className="text-muted-foreground">
                        {somaParcial
                            ? 'Soma estimada (parcial): '
                            : 'Soma estimada: '}
                    </span>
                    <span className="font-semibold">
                        {itensComValor.length === 0
                            ? '—'
                            : formatCurrency(soma)}
                    </span>
                </span>
            </p>
            {detalhes.itensNoLimite && (
                <p className="flex items-center gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
                    <TriangleAlert className="size-4 shrink-0 text-amber-600" />
                    Mostrando os primeiros {formatNumber(quantidade)} itens. A
                    lista pode estar incompleta; veja o restante no PNCP.
                </p>
            )}
        </div>
    );
}

function Itens({ detalhes }: { detalhes?: CompraDetalhes }) {
    if (!detalhes?.disponivel) {
        return <Indisponivel recurso="Itens" />;
    }

    if (detalhes.itens.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Nenhum item informado.
            </p>
        );
    }

    return (
        <div className="space-y-4">
            <ResumoDosItens detalhes={detalhes} />
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                        <tr>
                            <th className="p-3">Item</th>
                            <th className="p-3">Descrição</th>
                            <th className="p-3 text-right">Quantidade</th>
                            <th className="p-3 text-right">Valor unitário</th>
                            <th className="p-3 text-right">Valor total</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {detalhes.itens.map((item) => (
                            <tr key={item.numero}>
                                <td className="p-3 font-medium">
                                    {item.numero}
                                </td>
                                <td className="p-3">
                                    {item.descricao}
                                    <ItemMeta item={item} />
                                </td>
                                <td className="p-3 text-right whitespace-nowrap">
                                    {formatNumber(item.quantidade)}{' '}
                                    {item.unidadeMedida.toLowerCase()}
                                </td>
                                <td className="p-3 text-right whitespace-nowrap">
                                    <ValorDoItem
                                        item={item}
                                        valor={item.valorUnitarioEstimado}
                                    />
                                </td>
                                <td className="p-3 text-right whitespace-nowrap">
                                    <ValorDoItem
                                        item={item}
                                        valor={item.valorTotal}
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

export default function LicitacaoShow({
    licitacao,
    informacaoComplementar,
    detalhes,
}: Props) {
    return (
        <>
            <Head title={licitacao.objeto.slice(0, 60)} />

            <Link
                href={licitacoesIndex()}
                className="flex w-fit items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" />
                Voltar para as licitações
            </Link>

            <section className="rounded-xl border bg-card p-6">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="order-last ml-auto">
                        <BookmarkButton licitacao={licitacao} />
                    </span>
                    <Badge variant={licitacao.aberta ? 'default' : 'secondary'}>
                        {licitacao.aberta ? 'Aberta' : 'Encerrada'}
                    </Badge>
                    <PrazoRestanteBadge licitacao={licitacao} />
                    <Badge variant="outline">{licitacao.modalidade_nome}</Badge>
                    <Badge variant="outline">{licitacao.situacao_nome}</Badge>
                    {licitacao.srp && (
                        <Badge variant="outline">Registro de preços</Badge>
                    )}
                    <Deferred data="detalhes" fallback={<></>}>
                        <BeneficiosMeEpp detalhes={detalhes} />
                    </Deferred>
                </div>

                <h1 className="mt-4 text-2xl font-semibold">
                    {licitacao.objeto}
                </h1>

                <div className="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-muted-foreground">
                    <span className="flex items-center gap-1.5">
                        <Landmark className="size-4" />
                        {licitacao.orgao_nome}
                        {licitacao.unidade_nome &&
                            ` · ${licitacao.unidade_nome}`}
                    </span>
                    <span className="flex items-center gap-1.5">
                        <MapPin className="size-4" />
                        {licitacao.municipio
                            ? `${licitacao.municipio} / ${licitacao.uf}`
                            : licitacao.uf}
                    </span>
                </div>

                <dl className="mt-6 grid gap-6 border-t pt-6 sm:grid-cols-2 lg:grid-cols-4">
                    <Info label="Valor estimado">
                        {formatCurrency(licitacao.valor_estimado)}
                    </Info>
                    <Info label="Publicação">
                        {formatPrazo(licitacao.publicada_em)}
                    </Info>
                    <Info label="Início do recebimento de propostas">
                        {formatPrazo(licitacao.abertura_em)}
                    </Info>
                    <Info label="Término do recebimento de propostas">
                        <span className="flex items-center gap-1.5">
                            <CalendarClock className="size-4 shrink-0" />
                            {formatPrazo(licitacao.encerramento_em)}
                        </span>
                    </Info>
                </dl>

                {informacaoComplementar && (
                    <p className="mt-6 rounded-lg bg-muted/50 p-4 text-sm whitespace-pre-line">
                        {informacaoComplementar}
                    </p>
                )}

                <div className="mt-6 flex flex-wrap gap-2">
                    {licitacao.link_sistema_origem && (
                        <Button asChild>
                            <a
                                href={licitacao.link_sistema_origem}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Send className="size-4" />
                                Participar na{' '}
                                {licitacao.plataforma_nome ?? 'plataforma'}
                                <ExternalLink className="size-4" />
                            </a>
                        </Button>
                    )}
                    <Button
                        variant={
                            licitacao.link_sistema_origem
                                ? 'outline'
                                : 'default'
                        }
                        asChild
                    >
                        <a
                            href={licitacao.pncp_url}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Ver no PNCP
                            <ExternalLink className="size-4" />
                        </a>
                    </Button>
                </div>
                <p className="mt-2 text-xs text-muted-foreground">
                    Nº de controle PNCP: {licitacao.numero_controle_pncp}
                </p>
            </section>

            <NavegacaoSecoes />

            <section
                id="edital"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">Dados do edital</h2>
                <DadosDoEdital licitacao={licitacao} detalhes={detalhes} />
            </section>

            <section
                id="itens"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">Itens</h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Itens detalhes={detalhes} />
                </Deferred>
            </section>

            <section
                id="documentos"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">
                    Documentos do edital
                </h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Documentos detalhes={detalhes} />
                </Deferred>
            </section>
        </>
    );
}
