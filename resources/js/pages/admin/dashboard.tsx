import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Loader2,
    Users,
    XCircle,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatDateTime } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import type { Translator } from '@/lib/i18n';
import { index as usersIndex } from '@/routes/admin/users';
import type { AdminMetrics } from '@/types';

const number = new Intl.NumberFormat('pt-BR');

const shortDate = new Intl.DateTimeFormat('pt-BR', {
    timeZone: 'UTC',
    day: '2-digit',
    month: '2-digit',
});

const shortDateTime = new Intl.DateTimeFormat('pt-BR', {
    timeZone: 'America/Sao_Paulo',
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
});

function formatDuration(seconds: number | null): string {
    if (seconds === null) {
        return '—';
    }

    const minutes = Math.floor(seconds / 60);

    return minutes > 0 ? `${minutes}m ${seconds % 60}s` : `${seconds}s`;
}

function Section({
    title,
    action,
    children,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="space-y-4 rounded-xl border bg-card p-5">
            <div className="flex items-center justify-between gap-4">
                <h2 className="font-semibold">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

function Stat({
    label,
    value,
    tone = 'default',
}: {
    label: string;
    value: string | number;
    tone?: 'default' | 'danger';
}) {
    return (
        <div>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd
                className={
                    tone === 'danger'
                        ? 'text-2xl font-semibold text-destructive tabular-nums'
                        : 'text-2xl font-semibold tabular-nums'
                }
            >
                {typeof value === 'number' ? number.format(value) : value}
            </dd>
        </div>
    );
}

function SyncStatusBadge({
    status,
    __,
}: {
    status: AdminMetrics['sync']['ultimoStatus'];
    __: Translator;
}) {
    switch (status) {
        case 'succeeded':
            return (
                <Badge variant="outline" className="gap-1">
                    <CheckCircle2 className="size-3.5 text-primary" />
                    {__('Succeeded')}
                </Badge>
            );
        case 'failed':
            return (
                <Badge variant="destructive" className="gap-1">
                    <XCircle className="size-3.5" />
                    {__('Failed')}
                </Badge>
            );
        case 'running':
            return (
                <Badge variant="secondary" className="gap-1">
                    <Loader2 className="size-3.5 animate-spin" />
                    {__('Running')}
                </Badge>
            );
        default:
            return <Badge variant="outline">{__('Never ran')}</Badge>;
    }
}

function SignupsChart({
    days,
    __,
}: {
    days: AdminMetrics['usuarios']['cadastrosPorDia'];
    __: Translator;
}) {
    const max = Math.max(1, ...days.map((day) => day.total));
    const first = days[0];
    const last = days[days.length - 1];

    return (
        <figure className="space-y-2">
            <figcaption className="text-sm text-muted-foreground">
                {__('Signups per day (last :days days)', {
                    days: days.length,
                })}
            </figcaption>
            <div
                className="flex h-28 items-end gap-0.5 border-b border-border"
                aria-hidden="true"
            >
                {days.map((day) => (
                    <Tooltip key={day.data}>
                        <TooltipTrigger asChild>
                            <div className="flex h-full flex-1 items-end hover:bg-muted/60">
                                <div
                                    className="w-full rounded-t bg-primary"
                                    style={{
                                        height: `${(day.total / max) * 100}%`,
                                    }}
                                />
                            </div>
                        </TooltipTrigger>
                        <TooltipContent>
                            {__(':date: :count signups', {
                                date: shortDate.format(new Date(day.data)),
                                count: day.total,
                            })}
                        </TooltipContent>
                    </Tooltip>
                ))}
            </div>
            {first && last && (
                <div className="flex justify-between text-xs text-muted-foreground">
                    <span>{shortDate.format(new Date(first.data))}</span>
                    <span>{shortDate.format(new Date(last.data))}</span>
                </div>
            )}
            <table className="sr-only">
                <caption>{__('Signups per day')}</caption>
                <tbody>
                    {days.map((day) => (
                        <tr key={day.data}>
                            <th scope="row">{day.data}</th>
                            <td>{day.total}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}

export default function AdminDashboard({ metrics }: { metrics: AdminMetrics }) {
    const { __ } = useTranslations();
    const { usuarios, sync, alertas, filas } = metrics;

    return (
        <>
            <Head title={__('Admin')} />

            <div>
                <h1 className="font-display text-2xl font-semibold">
                    {__('Admin')}
                </h1>
                <p className="mt-1 text-muted-foreground">
                    {__('Health of the sync, alerts, queues and users.')}
                </p>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Section
                    title={__('Users')}
                    action={
                        <Button variant="outline" size="sm" asChild>
                            <Link href={usersIndex()}>
                                <Users className="size-4" />
                                {__('Manage users')}
                            </Link>
                        </Button>
                    }
                >
                    <dl className="grid grid-cols-3 gap-4">
                        <Stat label={__('Total')} value={usuarios.total} />
                        <Stat
                            label={__('New in 7 days')}
                            value={usuarios.novos7d}
                        />
                        <Stat
                            label={__('Verified')}
                            value={usuarios.verificados}
                        />
                        <Stat
                            label={__('Active in 7 days')}
                            value={usuarios.ativos7d}
                        />
                        <Stat
                            label={__('Active in 30 days')}
                            value={usuarios.ativos30d}
                        />
                        <Stat
                            label={__('Suspended accounts')}
                            value={usuarios.suspensos}
                        />
                    </dl>
                    <SignupsChart days={usuarios.cadastrosPorDia} __={__} />
                </Section>

                <Section
                    title={__('PNCP sync')}
                    action={
                        <SyncStatusBadge status={sync.ultimoStatus} __={__} />
                    }
                >
                    <dl className="grid grid-cols-2 gap-4">
                        <Stat
                            label={__('Last run')}
                            value={
                                sync.ultimoInicio
                                    ? formatDateTime(sync.ultimoInicio, __)
                                    : '—'
                            }
                        />
                        <Stat
                            label={__('Last success')}
                            value={
                                sync.ultimoSucesso
                                    ? formatDateTime(sync.ultimoSucesso, __)
                                    : '—'
                            }
                        />
                        <Stat
                            label={__('Imported in 24 h')}
                            value={sync.importadas24h}
                        />
                        <Stat
                            label={__('Failures in 7 days')}
                            value={sync.falhas7d}
                            tone={sync.falhas7d > 0 ? 'danger' : 'default'}
                        />
                        <Stat
                            label={__('Average duration (7 days)')}
                            value={formatDuration(sync.duracaoMediaSegundos)}
                        />
                    </dl>
                    {sync.ultimoStatus === 'failed' && sync.ultimoErro && (
                        <p className="flex items-start gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive">
                            <AlertTriangle className="mt-0.5 size-4 shrink-0" />
                            <span className="break-all">{sync.ultimoErro}</span>
                        </p>
                    )}
                </Section>

                <Section title={__('Alerts')}>
                    <dl className="grid grid-cols-3 gap-4">
                        <Stat
                            label={__('Active alerts')}
                            value={alertas.ativos}
                        />
                        <Stat
                            label={__('Digests queued in 24 h')}
                            value={alertas.digestsEnfileirados24h}
                        />
                        <Stat
                            label={__('Failed e-mails in 24 h')}
                            value={alertas.emailsComFalha24h}
                            tone={
                                alertas.emailsComFalha24h > 0
                                    ? 'danger'
                                    : 'default'
                            }
                        />
                    </dl>
                </Section>

                <Section title={__('Queues')}>
                    <dl className="grid grid-cols-2 gap-4">
                        <Stat
                            label={__('Pending jobs')}
                            value={filas.pendentes}
                        />
                        <Stat
                            label={__('Failed jobs')}
                            value={filas.falhos}
                            tone={filas.falhos > 0 ? 'danger' : 'default'}
                        />
                    </dl>
                    {filas.falhasRecentes.length > 0 && (
                        <div>
                            <table className="w-full table-fixed text-left text-sm">
                                <caption className="sr-only">
                                    {__('Recent failed jobs')}
                                </caption>
                                <thead className="text-muted-foreground">
                                    <tr>
                                        <th className="w-36 py-2 font-medium">
                                            {__('Job')}
                                        </th>
                                        <th className="py-2 font-medium">
                                            {__('Error')}
                                        </th>
                                        <th className="w-28 py-2 font-medium">
                                            {__('When')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {filas.falhasRecentes.map((job) => (
                                        <tr key={job.uuid}>
                                            <td className="truncate py-2 pr-4 font-medium">
                                                {job.job}
                                            </td>
                                            <td className="truncate py-2 pr-4 text-muted-foreground">
                                                <span title={job.erro}>
                                                    {job.erro}
                                                </span>
                                            </td>
                                            <td className="py-2 whitespace-nowrap text-muted-foreground">
                                                {shortDateTime.format(
                                                    new Date(job.falhouEm),
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            <p className="mt-2 text-xs text-muted-foreground">
                                {__(
                                    'Retry with php artisan queue:retry <uuid>.',
                                )}
                            </p>
                        </div>
                    )}
                </Section>
            </div>
        </>
    );
}
