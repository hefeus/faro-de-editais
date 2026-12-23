import { usePage } from '@inertiajs/react';
import { Radio } from 'lucide-react';
import { formatTime } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';

export function SyncStatus() {
    const { ultimaSincronizacao } = usePage().props;
    const { __ } = useTranslations();

    return (
        <span className="hidden items-center gap-2 text-xs text-muted-foreground md:flex">
            <Radio className="size-4 text-primary" />
            {ultimaSincronizacao
                ? __('PNCP updated at :time', {
                      time: formatTime(ultimaSincronizacao),
                  })
                : __('PNCP not synchronized yet')}
        </span>
    );
}
