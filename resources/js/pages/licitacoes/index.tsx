import { Head, router } from '@inertiajs/react';
import {
    ArrowDownWideNarrow,
    BellPlus,
    CalendarDays,
    Search,
    SlidersHorizontal,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { CreateAlertDialog } from '@/components/create-alert-dialog';
import { LicitacaoCard } from '@/components/licitacao-card';
import { PaginationLinks } from '@/components/pagination-links';
import { UfSelect } from '@/components/uf-select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatNumber } from '@/lib/format';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import type {
    Licitacao,
    ListFilters,
    Ordenacao,
    Paginated,
    Periodo,
} from '@/types';

type Props = {
    licitacoes: Paginated<Licitacao>;
    filters: ListFilters;
    ufs: string[];
};

const PERIODOS: Record<Periodo, string> = {
    hoje: 'Hoje',
    '7d': 'Últimos 7 dias',
    '15d': 'Últimos 15 dias',
    '30d': 'Últimos 30 dias',
};

const ORDENACOES: Record<Ordenacao, string> = {
    recentes: 'Mais recentes',
    encerramento: 'Encerramento mais próximo',
    maior_valor: 'Maior valor',
};

function visit(filters: ListFilters) {
    router.get(
        licitacoesIndex.url(),
        {
            palavra_chave: filters.palavra_chave || undefined,
            uf: filters.uf ?? undefined,
            periodo: filters.periodo,
            somente_abertas: filters.somente_abertas ? 1 : undefined,
            ordenacao: filters.ordenacao,
        },
        { preserveState: true, preserveScroll: true },
    );
}

export default function LicitacoesIndex({ licitacoes, filters, ufs }: Props) {
    const [form, setForm] = useState<ListFilters>(filters);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        visit(form);
    };

    const clear = () => {
        const cleared: ListFilters = {
            palavra_chave: null,
            uf: null,
            somente_abertas: false,
            periodo: '7d',
            ordenacao: 'recentes',
        };
        setForm(cleared);
        visit(cleared);
    };

    return (
        <>
            <Head title="Licitações" />

            <section className="relative overflow-hidden rounded-2xl bg-[oklch(0.27_0.06_230)] px-8 py-10 text-white">
                <div
                    aria-hidden
                    className="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full border border-white/10 [box-shadow:0_0_0_48px_rgb(255_255_255/0.03),0_0_0_96px_rgb(255_255_255/0.03)]"
                />
                <div className="relative flex flex-wrap items-center justify-between gap-6">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Radar de licitações
                        </h1>
                        <p className="mt-2 max-w-xl text-white/75">
                            Explore pregões e concorrências publicados no PNCP,
                            salve oportunidades e receba alertas diários.
                        </p>
                    </div>
                    <CreateAlertDialog
                        key={JSON.stringify(filters)}
                        ufs={ufs}
                        initial={filters}
                        trigger={
                            <Button
                                size="lg"
                                className="bg-[oklch(0.7_0.12_178)] text-white hover:bg-[oklch(0.65_0.12_178)]"
                            >
                                <BellPlus className="size-4" />
                                Criar alerta
                            </Button>
                        }
                    />
                </div>
            </section>

            <div className="grid gap-6 lg:grid-cols-[300px_1fr]">
                <aside>
                    <form
                        onSubmit={submit}
                        className="space-y-6 rounded-xl border bg-card p-6 lg:sticky lg:top-6"
                    >
                        <div className="flex items-center justify-between border-b pb-4">
                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                <SlidersHorizontal className="size-5 text-primary" />
                                Filtros
                            </h2>
                            <button
                                type="button"
                                onClick={clear}
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                Limpar
                            </button>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="palavra_chave">Palavra-chave</Label>
                            <div className="relative">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="palavra_chave"
                                    className="pl-9"
                                    placeholder="Objeto, órgão ou cidade"
                                    value={form.palavra_chave ?? ''}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            palavra_chave: event.target.value,
                                        })
                                    }
                                />
                            </div>
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="uf">Estado</Label>
                            <UfSelect
                                id="uf"
                                ufs={ufs}
                                value={form.uf}
                                onChange={(uf) => setForm({ ...form, uf })}
                            />
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="periodo">Publicação</Label>
                            <Select
                                value={form.periodo}
                                onValueChange={(periodo) =>
                                    setForm({
                                        ...form,
                                        periodo: periodo as Periodo,
                                    })
                                }
                            >
                                <SelectTrigger id="periodo" className="w-full">
                                    <CalendarDays className="size-4 text-muted-foreground" />
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {Object.entries(PERIODOS).map(
                                        ([value, label]) => (
                                            <SelectItem
                                                key={value}
                                                value={value}
                                            >
                                                {label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="somente_abertas"
                                checked={form.somente_abertas}
                                onCheckedChange={(checked) =>
                                    setForm({
                                        ...form,
                                        somente_abertas: checked === true,
                                    })
                                }
                            />
                            <Label htmlFor="somente_abertas">
                                Somente abertas
                            </Label>
                        </div>

                        <Button type="submit" className="w-full" size="lg">
                            <Search className="size-4" />
                            Buscar licitações
                        </Button>
                    </form>
                </aside>

                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <p className="text-lg font-semibold">
                            {formatNumber(licitacoes.meta.total)}{' '}
                            {licitacoes.meta.total === 1
                                ? 'licitação encontrada'
                                : 'licitações encontradas'}
                        </p>
                        <Select
                            value={filters.ordenacao}
                            onValueChange={(ordenacao) =>
                                visit({
                                    ...filters,
                                    ordenacao: ordenacao as Ordenacao,
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-64"
                                aria-label="Ordenação"
                            >
                                <ArrowDownWideNarrow className="size-4 text-muted-foreground" />
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {Object.entries(ORDENACOES).map(
                                    ([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ),
                                )}
                            </SelectContent>
                        </Select>
                    </div>

                    {licitacoes.data.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                            Nenhuma licitação corresponde aos filtros.
                        </div>
                    ) : (
                        licitacoes.data.map((licitacao) => (
                            <LicitacaoCard
                                key={licitacao.id}
                                licitacao={licitacao}
                            />
                        ))
                    )}

                    <PaginationLinks links={licitacoes.meta.links} />
                </section>
            </div>
        </>
    );
}
