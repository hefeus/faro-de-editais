import { Link } from '@inertiajs/react';
import { Clock, ExternalLink, Landmark, MapPin } from 'lucide-react';
import { BookmarkButton } from '@/components/bookmark-button';
import { PrazoRestanteBadge } from '@/components/prazo-restante-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatPrazo } from '@/lib/format';
import { show } from '@/routes/licitacoes';
import type { Licitacao } from '@/types';

export function LicitacaoCard({ licitacao }: { licitacao: Licitacao }) {
    return (
        <article className="rounded-xl border bg-card p-5 shadow-xs transition-shadow hover:shadow-sm">
            <div className="flex items-start justify-between gap-4">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant={licitacao.aberta ? 'default' : 'secondary'}>
                        {licitacao.aberta ? 'Aberta' : 'Encerrada'}
                    </Badge>
                    <PrazoRestanteBadge licitacao={licitacao} />
                    <Badge variant="outline">{licitacao.modalidade_nome}</Badge>
                    {licitacao.srp && (
                        <Badge variant="outline">Registro de preços</Badge>
                    )}
                    <span className="text-xs text-muted-foreground">
                        Publicada em {formatDate(licitacao.publicada_em)}
                    </span>
                </div>
                <BookmarkButton licitacao={licitacao} />
            </div>

            <Link
                href={show(licitacao.id)}
                className="mt-3 line-clamp-2 block text-lg font-semibold hover:text-primary"
            >
                {licitacao.objeto}
            </Link>

            <div className="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-muted-foreground">
                <span className="flex items-center gap-1.5">
                    <Landmark className="size-4" />
                    {licitacao.orgao_nome}
                </span>
                <span className="flex items-center gap-1.5">
                    <MapPin className="size-4" />
                    {licitacao.municipio
                        ? `${licitacao.municipio} / ${licitacao.uf}`
                        : licitacao.uf}
                </span>
            </div>

            <div className="mt-4 flex flex-wrap items-end justify-between gap-4 border-t pt-4">
                <div className="flex flex-wrap gap-8">
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Valor estimado
                        </p>
                        <p className="font-semibold">
                            {formatCurrency(licitacao.valor_estimado)}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Término do recebimento de propostas
                        </p>
                        <p className="flex items-center gap-1.5 font-semibold">
                            <Clock className="size-4" />
                            {formatPrazo(licitacao.encerramento_em)}
                        </p>
                    </div>
                </div>
                <div className="flex gap-2">
                    <Button variant="outline" asChild>
                        <Link href={show(licitacao.id)}>Ver detalhes</Link>
                    </Button>
                    <Button variant="outline" asChild>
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
            </div>
        </article>
    );
}
