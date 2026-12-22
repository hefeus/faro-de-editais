import { Deferred, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    ExternalLink,
    FileText,
    Landmark,
    MapPin,
    TriangleAlert,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { BookmarkButton } from '@/components/bookmark-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatCurrency, formatDateTime, formatNumber } from '@/lib/format';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import type { CompraDetalhes, Licitacao } from '@/types';

type Props = {
    licitacao: Licitacao;
    informacaoComplementar: string | null;
    detalhes?: CompraDetalhes;
};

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

function Indisponivel() {
    return (
        <p className="flex items-center gap-2 rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
            <TriangleAlert className="size-4" />
            Documentos indisponíveis no momento. Tente novamente em alguns
            minutos ou consulte direto no PNCP.
        </p>
    );
}

function Documentos({ detalhes }: { detalhes?: CompraDetalhes }) {
    if (!detalhes?.disponivel) {
        return <Indisponivel />;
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
                            </span>
                        </span>
                        <ExternalLink className="size-4 text-muted-foreground" />
                    </a>
                </li>
            ))}
        </ul>
    );
}

function Itens({ detalhes }: { detalhes?: CompraDetalhes }) {
    if (!detalhes?.disponivel) {
        return <Indisponivel />;
    }

    if (detalhes.itens.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Nenhum item informado.
            </p>
        );
    }

    return (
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
                            <td className="p-3 font-medium">{item.numero}</td>
                            <td className="p-3">{item.descricao}</td>
                            <td className="p-3 text-right whitespace-nowrap">
                                {formatNumber(item.quantidade)}{' '}
                                {item.unidadeMedida.toLowerCase()}
                            </td>
                            <td className="p-3 text-right whitespace-nowrap">
                                {formatCurrency(item.valorUnitarioEstimado)}
                            </td>
                            <td className="p-3 text-right whitespace-nowrap">
                                {formatCurrency(item.valorTotal)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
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
                    <Badge variant="outline">{licitacao.modalidade_nome}</Badge>
                    <Badge variant="outline">{licitacao.situacao_nome}</Badge>
                    {licitacao.srp && (
                        <Badge variant="outline">Registro de preços</Badge>
                    )}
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
                        {formatDateTime(licitacao.publicada_em)}
                    </Info>
                    <Info label="Abertura das propostas">
                        {formatDateTime(licitacao.abertura_em)}
                    </Info>
                    <Info label="Encerramento">
                        <span className="flex items-center gap-1.5">
                            <CalendarClock className="size-4" />
                            {formatDateTime(licitacao.encerramento_em)}
                        </span>
                    </Info>
                </dl>

                {informacaoComplementar && (
                    <p className="mt-6 rounded-lg bg-muted/50 p-4 text-sm whitespace-pre-line">
                        {informacaoComplementar}
                    </p>
                )}

                <div className="mt-6 flex flex-wrap gap-2">
                    <Button asChild>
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

            <section className="rounded-xl border bg-card p-6">
                <h2 className="mb-4 text-lg font-semibold">
                    Documentos do edital
                </h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Documentos detalhes={detalhes} />
                </Deferred>
            </section>

            <section className="rounded-xl border bg-card p-6">
                <h2 className="mb-4 text-lg font-semibold">Itens</h2>
                <Deferred data="detalhes" fallback={<DetalhesFallback />}>
                    <Itens detalhes={detalhes} />
                </Deferred>
            </section>
        </>
    );
}
