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
import { useTranslations } from '@/lib/i18n';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import type { CompraDetalhes, Item, Licitacao } from '@/types';

type Props = {
    licitacao: Licitacao;
    informacaoComplementar: string | null;
    detalhes?: CompraDetalhes;
};

const SECOES = [
    { id: 'edital', label: 'Notice' },
    { id: 'itens', label: 'Items' },
    { id: 'documentos', label: 'Documents' },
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

const MENSAGENS_INDISPONIVEL = {
    documentos:
        'Documents unavailable right now. Try again in a few minutes or check directly on PNCP.',
    itens: 'Items unavailable right now. Try again in a few minutes or check directly on PNCP.',
} as const;

function Indisponivel({
    recurso,
}: {
    recurso: keyof typeof MENSAGENS_INDISPONIVEL;
}) {
    const { __ } = useTranslations();

    return (
        <p className="flex items-center gap-2 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            <TriangleAlert className="size-4" />
            {__(MENSAGENS_INDISPONIVEL[recurso])}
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
    const { __ } = useTranslations();
    const criterios = valoresDistintos(
        detalhes?.itens ?? [],
        'criterioJulgamentoNome',
    );

    if (criterios.length === 0) {
        return '—';
    }

    return criterios.length === 1 ? criterios[0] : __('Varies by item');
}

function NavegacaoSecoes() {
    const { __ } = useTranslations();

    return (
        <nav
            aria-label={__('Tender sections')}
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
                            {__(secao.label)}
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
    const { __ } = useTranslations();
    const numeroEdital = licitacao.numero_compra
        ? `${licitacao.numero_compra}/${licitacao.ano_compra}`
        : '—';

    return (
        <dl className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <Info label={__('Agency')}>{licitacao.orgao_nome}</Info>
            <Info label="CNPJ">{formatCnpj(licitacao.orgao_cnpj)}</Info>
            <Info label={__('Purchasing unit')}>
                {licitacao.unidade_nome ?? '—'}
            </Info>
            <Info label={__('Notice number')}>{numeroEdital}</Info>
            <Info label={__('Process number')}>
                {licitacao.processo ?? '—'}
            </Info>
            <Info label={__('Modality')}>{licitacao.modalidade_nome}</Info>
            <Info label={__('Dispute mode')}>
                {licitacao.modo_disputa_nome ?? '—'}
            </Info>
            <Info label={__('Call instrument')}>
                {licitacao.instrumento_convocatorio_nome ?? '—'}
            </Info>
            <Info label={__('Judgment criterion')}>
                <Deferred
                    data="detalhes"
                    fallback={<Skeleton className="h-5 w-32" />}
                >
                    <CriterioJulgamento detalhes={detalhes} />
                </Deferred>
            </Info>
            <Info label={__('Legal basis')}>
                {licitacao.amparo_legal_nome ?? '—'}
                {licitacao.amparo_legal_descricao && (
                    <span className="mt-1 block text-xs font-normal text-muted-foreground">
                        {licitacao.amparo_legal_descricao}
                    </span>
                )}
            </Info>
            <Info label={__('Status')}>{licitacao.situacao_nome}</Info>
        </dl>
    );
}

function Documentos({ detalhes }: { detalhes?: CompraDetalhes }) {
    const { __ } = useTranslations();

    if (!detalhes?.disponivel) {
        return <Indisponivel recurso="documentos" />;
    }

    if (detalhes.documentos.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                {__('The agency has not published documents yet.')}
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
                                    ` · ${__('published on :date', { date: formatDate(documento.dataPublicacaoPncp) })}`}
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
    const { __ } = useTranslations();
    const valorSigiloso = item.orcamentoSigiloso && valor === null;

    return valorSigiloso ? __('Confidential') : formatCurrency(valor, __);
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
    const { __ } = useTranslations();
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
                    <span className="text-muted-foreground">
                        {__('Items')}:{' '}
                    </span>
                    <span className="font-semibold">
                        {formatNumber(quantidade)}
                    </span>
                </span>
                <span>
                    <span className="text-muted-foreground">
                        {somaParcial
                            ? __('Estimated sum (partial)')
                            : __('Estimated sum')}
                        :{' '}
                    </span>
                    <span className="font-semibold">
                        {itensComValor.length === 0
                            ? '—'
                            : formatCurrency(soma, __)}
                    </span>
                </span>
            </p>
            {detalhes.itensNoLimite && (
                <p className="flex items-center gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
                    <TriangleAlert className="size-4 shrink-0 text-amber-600" />
                    {__(
                        'Showing the first :count items. The list may be incomplete; see the rest on PNCP.',
                        { count: formatNumber(quantidade) },
                    )}
                </p>
            )}
        </div>
    );
}

function Itens({ detalhes }: { detalhes?: CompraDetalhes }) {
    const { __ } = useTranslations();

    if (!detalhes?.disponivel) {
        return <Indisponivel recurso="itens" />;
    }

    if (detalhes.itens.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                {__('No item informed.')}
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
                            <th className="p-3">{__('Item')}</th>
                            <th className="p-3">{__('Description')}</th>
                            <th className="p-3 text-right">{__('Quantity')}</th>
                            <th className="p-3 text-right">
                                {__('Unit value')}
                            </th>
                            <th className="p-3 text-right">
                                {__('Total value')}
                            </th>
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
    const { __ } = useTranslations();

    return (
        <>
            <Head title={licitacao.objeto.slice(0, 60)} />

            <Link
                href={licitacoesIndex()}
                className="flex w-fit items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" />
                {__('Back to tenders')}
            </Link>

            <section className="rounded-xl border bg-card p-6">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="order-last ml-auto">
                        <BookmarkButton licitacao={licitacao} />
                    </span>
                    <Badge variant={licitacao.aberta ? 'default' : 'secondary'}>
                        {licitacao.aberta ? __('Open') : __('Closed')}
                    </Badge>
                    <PrazoRestanteBadge licitacao={licitacao} />
                    <Badge variant="outline">{licitacao.modalidade_nome}</Badge>
                    <Badge variant="outline">{licitacao.situacao_nome}</Badge>
                    {licitacao.srp && (
                        <Badge variant="outline">
                            {__('Price registration')}
                        </Badge>
                    )}
                    <Deferred data="detalhes" fallback={<></>}>
                        <BeneficiosMeEpp detalhes={detalhes} />
                    </Deferred>
                </div>

                <h1 className="mt-4 font-display text-2xl font-semibold">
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
                    <Info label={__('Estimated value')}>
                        {formatCurrency(licitacao.valor_estimado, __)}
                    </Info>
                    <Info label={__('Publication')}>
                        {formatPrazo(licitacao.publicada_em, __)}
                    </Info>
                    <Info label={__('Proposal submission start')}>
                        {formatPrazo(licitacao.abertura_em, __)}
                    </Info>
                    <Info label={__('Proposal submission deadline')}>
                        <span className="flex items-center gap-1.5">
                            <CalendarClock className="size-4 shrink-0" />
                            {formatPrazo(licitacao.encerramento_em, __)}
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
                                {__('Participate on :platform', {
                                    platform:
                                        licitacao.plataforma_nome ??
                                        __('the platform'),
                                })}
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
                            {__('View on PNCP')}
                            <ExternalLink className="size-4" />
                        </a>
                    </Button>
                </div>
                <p className="mt-2 text-xs text-muted-foreground">
                    {__('PNCP control number: :number', {
                        number: licitacao.numero_controle_pncp,
                    })}
                </p>
            </section>

            <NavegacaoSecoes />

            <section
                id="edital"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">
                    {__('Notice data')}
                </h2>
                <DadosDoEdital licitacao={licitacao} detalhes={detalhes} />
            </section>

            <section
                id="itens"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">{__('Items')}</h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Itens detalhes={detalhes} />
                </Deferred>
            </section>

            <section
                id="documentos"
                className="scroll-mt-16 rounded-xl border bg-card p-6"
            >
                <h2 className="mb-4 text-lg font-semibold">
                    {__('Notice documents')}
                </h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Documentos detalhes={detalhes} />
                </Deferred>
            </section>
        </>
    );
}
