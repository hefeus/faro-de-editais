import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import {
    formatCurrency,
    formatDateTime,
    formatNumber,
    formatTime,
} from '@/lib/format';
import type { Translator } from '@/lib/i18n';
import { useTranslations } from '@/lib/i18n';
import { show } from '@/routes/licitacoes';

export type ShowcaseLicitacao = {
    id: number;
    objeto: string;
    orgaoNome: string;
    modalidadeNome: string;
    municipio: string | null;
    uf: string;
    valorEstimado: number | null;
    encerramentoEm: string | null;
};

export type AuthShowcaseData = {
    abertas: number;
    recentes: ShowcaseLicitacao[];
};

const POSICOES_DA_PILHA = [
    'z-30 rotate-[-1.5deg]',
    'z-20 rotate-[2.5deg] translate-x-6 -translate-y-12',
    'z-10 rotate-[-4deg] -translate-x-4 -translate-y-24',
];

function FichaDeEdital({
    licitacao,
    posicao,
    __,
}: {
    licitacao: ShowcaseLicitacao;
    posicao: number;
    __: Translator;
}) {
    const local = licitacao.municipio
        ? `${licitacao.municipio}/${licitacao.uf}`
        : licitacao.uf;

    return (
        <Link
            href={show(licitacao.id)}
            style={{ animationDelay: `${posicao * 90}ms` }}
            className={cn(
                'col-start-1 row-start-1 block self-end rounded-2xl bg-[#f6f8f7] p-6 text-[#13211f] shadow-[0_18px_40px_-18px_rgb(0_0_0/0.55)] focus-visible:ring-4 focus-visible:ring-[#5fd3c1] focus-visible:outline-none motion-safe:animate-[ficha-assenta_700ms_cubic-bezier(0.2,0.8,0.2,1)_both]',
                POSICOES_DA_PILHA[posicao],
            )}
        >
            <span className="flex items-center justify-between gap-3 text-xs text-[#5d6f6c]">
                <span className="truncate">{licitacao.modalidadeNome}</span>
                <span className="shrink-0 rounded-full border border-[#14857a]/40 px-2 py-0.5 font-medium text-[#0f6b62]">
                    {__('Open')}
                </span>
            </span>
            <span className="mt-3 line-clamp-3 text-lg leading-snug font-semibold">
                {licitacao.objeto}
            </span>
            <span className="mt-1 block truncate text-xs text-[#5d6f6c]">
                {licitacao.orgaoNome}
            </span>
            <span className="mt-4 grid grid-cols-3 gap-3 border-t border-[#13211f]/10 pt-3 text-xs">
                <span>
                    <span className="block text-[#5d6f6c]">
                        {__('Location')}
                    </span>
                    <span className="block truncate font-semibold">
                        {local}
                    </span>
                </span>
                <span>
                    <span className="block text-[#5d6f6c]">
                        {__('Estimated value')}
                    </span>
                    <span className="block truncate font-semibold">
                        {formatCurrency(licitacao.valorEstimado, __)}
                    </span>
                </span>
                <span>
                    <span className="block text-[#5d6f6c]">
                        {__('Closing')}
                    </span>
                    <span className="block truncate font-semibold">
                        {formatDateTime(licitacao.encerramentoEm, __)}
                    </span>
                </span>
            </span>
        </Link>
    );
}

export function AuthShowcase({ vitrine }: { vitrine: AuthShowcaseData }) {
    const { __ } = useTranslations();
    const { ultimaSincronizacao } = usePage().props;
    const fichas = vitrine.recentes.slice(0, POSICOES_DA_PILHA.length);

    return (
        <aside className="relative hidden flex-col overflow-hidden rounded-[28px] bg-[#0d3d39] p-10 text-white lg:flex xl:p-14">
            <div
                aria-hidden
                className="pointer-events-none absolute -top-40 -right-40 size-[520px] rounded-full border-[56px] border-white/[0.04]"
            />

            <h2 className="relative max-w-xl text-[2.75rem] leading-[1.05] font-semibold tracking-[-0.03em] text-balance xl:text-[3.5rem]">
                {__('Find the right tender before your competitors do.')}
            </h2>

            <div className="relative mt-auto">
                <p className="mb-6 max-w-sm text-sm text-white/70">
                    {vitrine.abertas === 1
                        ? __('1 tender open right now. The latest one:')
                        : __(
                              ':count tenders open right now. The latest ones:',
                              {
                                  count: formatNumber(vitrine.abertas),
                              },
                          )}
                </p>

                {fichas.length > 0 && (
                    <div className="grid w-full max-w-xl pt-28">
                        {fichas.map((licitacao, posicao) => (
                            <FichaDeEdital
                                key={licitacao.id}
                                licitacao={licitacao}
                                posicao={posicao}
                                __={__}
                            />
                        ))}
                    </div>
                )}

                {ultimaSincronizacao && (
                    <p className="mt-8 text-xs text-white/50">
                        {__('Source: PNCP. Updated at :time.', {
                            time: formatTime(ultimaSincronizacao),
                        })}
                    </p>
                )}
            </div>
        </aside>
    );
}
