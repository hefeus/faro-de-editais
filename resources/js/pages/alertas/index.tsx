import { Head, router } from '@inertiajs/react';
import { Bell, BellPlus, Trash2 } from 'lucide-react';
import { CreateAlertDialog } from '@/components/create-alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDateTime } from '@/lib/format';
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
    const atingiuLimite = alerts.length >= limite;

    return (
        <>
            <Head title="Meus alertas" />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold">
                        <Bell className="size-6 text-primary" />
                        Meus alertas
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        Resumo diário às 7h de Brasília com as novas licitações
                        de cada alerta. {alerts.length} de {limite} alertas.
                    </p>
                </div>
                {!atingiuLimite && (
                    <CreateAlertDialog
                        ufs={ufs}
                        trigger={
                            <Button>
                                <BellPlus className="size-4" />
                                Novo alerta
                            </Button>
                        }
                    />
                )}
            </div>

            {alerts.length === 0 ? (
                <div className="rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                    Você ainda não tem alertas. Crie um para receber as
                    licitações novas por e-mail.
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
                                        : 'Qualquer objeto'}
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    <Badge variant="outline">
                                        {alert.uf ?? 'Todos os estados'}
                                    </Badge>
                                    {alert.somente_abertas && (
                                        <Badge variant="outline">
                                            Somente abertas
                                        </Badge>
                                    )}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {alert.entregas} licitações enviadas ·
                                    último envio:{' '}
                                    {alert.last_sent_at
                                        ? formatDateTime(alert.last_sent_at)
                                        : 'ainda não houve'}
                                </p>
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={alert.ativo}
                                    onCheckedChange={(ativo) =>
                                        toggle(alert, ativo === true)
                                    }
                                    aria-label="Alerta ativo"
                                />
                                {alert.ativo ? 'Ativo' : 'Pausado'}
                            </label>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Excluir alerta"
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
