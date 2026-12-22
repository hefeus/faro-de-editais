import { Head, Link } from '@inertiajs/react';
import { Bookmark } from 'lucide-react';
import { LicitacaoCard } from '@/components/licitacao-card';
import { PaginationLinks } from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import type { Licitacao, Paginated } from '@/types';

export default function SalvasIndex({
    licitacoes,
}: {
    licitacoes: Paginated<Licitacao>;
}) {
    return (
        <>
            <Head title="Licitações salvas" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold">
                    <Bookmark className="size-6 text-primary" />
                    Licitações salvas
                </h1>
                <p className="mt-1 text-muted-foreground">
                    As oportunidades que você marcou para acompanhar.
                </p>
            </div>

            {licitacoes.data.length === 0 ? (
                <div className="rounded-xl border border-dashed p-12 text-center">
                    <p className="text-muted-foreground">
                        Você ainda não salvou nenhuma licitação.
                    </p>
                    <Button className="mt-4" asChild>
                        <Link href={licitacoesIndex()}>
                            Explorar licitações
                        </Link>
                    </Button>
                </div>
            ) : (
                <div className="space-y-4">
                    {licitacoes.data.map((licitacao) => (
                        <LicitacaoCard
                            key={licitacao.id}
                            licitacao={licitacao}
                        />
                    ))}
                    <PaginationLinks links={licitacoes.meta.links} />
                </div>
            )}
        </>
    );
}
