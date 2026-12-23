import { Head, router } from '@inertiajs/react';
import { Bell, BellPlus, Trash2 } from 'lucide-react';
import { CreateAlertDialog } from '@/components/create-alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDateTime } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { destroy, update } from '@/routes/alertas';
import type { Alert } from '@/types';

type Props = {
    alerts: Alert[];
    ufs: string[];
    limite: number;
};

function toggle(alert: Alert, ativo: boolean) {
    router.visit(update(alert.id), {
        data: {
            palavra_chave: alert.palavra_chave,
            uf: alert.uf,
            somente_abertas: alert.somente_abertas,
            ativo,
        },
        preserveScroll: true,
    });
}

export default function AlertasIndex({ alerts, ufs, limite }: Props) {
    const { __ } = useTranslations();
    const atingiuLimite = alerts.length >= limite;

    return (
        <>
            <Head title={__('My alerts')} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="flex items-center gap-2 font-display text-2xl font-semibold">
                        <Bell className="size-6 text-primary" />
                        {__('My alerts')}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {__(
                            'Daily digest at 7 a.m. Brasília time with the new tenders of each alert. :count of :limit alerts.',
                            { count: alerts.length, limit: limite },
                        )}
                    </p>
                </div>
                {!atingiuLimite && (
                    <CreateAlertDialog
                        ufs={ufs}
                        trigger={
                            <Button>
                                <BellPlus className="size-4" />
                                {__('New alert')}
                            </Button>
                        }
                    />
                )}
            </div>

            {alerts.length === 0 ? (
                <div className="rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                    {__(
                        'You have no alerts yet. Create one to receive new tenders by email.',
                    )}
                </div>
            ) : (
                <ul className="space-y-3">
                    {alerts.map((alert) => (
                        <li
                            key={alert.id}
                            className="flex flex-wrap items-center gap-4 rounded-xl border bg-card p-5"
                        >
                            <div className="flex-1 space-y-1">
                                <p className="font-semibold">
                                    {alert.palavra_chave
                                        ? `"${alert.palavra_chave}"`
                                        : __('Any object')}
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    <Badge variant="outline">
                                        {alert.uf ?? __('All states')}
                                    </Badge>
                                    {alert.somente_abertas && (
                                        <Badge variant="outline">
                                            {__('Open only')}
                                        </Badge>
                                    )}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {__(
                                        ':count tenders sent · last delivery: :date',
                                        {
                                            count: alert.entregas,
                                            date: alert.last_sent_at
                                                ? formatDateTime(
                                                      alert.last_sent_at,
                                                      __,
                                                  )
                                                : __('none yet'),
                                        },
                                    )}
                                </p>
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={alert.ativo}
                                    onCheckedChange={(ativo) =>
                                        toggle(alert, ativo === true)
                                    }
                                    aria-label={__('Active alert')}
                                />
                                {alert.ativo ? __('Active') : __('Paused')}
                            </label>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={__('Delete alert')}
                                onClick={() =>
                                    router.visit(destroy(alert.id), {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <Trash2 className="size-4 text-destructive" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
