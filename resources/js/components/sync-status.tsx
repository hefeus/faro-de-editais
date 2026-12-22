import { usePage } from '@inertiajs/react';
import { Radio } from 'lucide-react';
import { formatTime } from '@/lib/format';

export function SyncStatus() {
    const { ultimaSincronizacao } = usePage().props;

    return (
        <span className="hidden items-center gap-2 text-xs text-muted-foreground md:flex">
            <Radio className="size-4 text-primary" />
            {ultimaSincronizacao
                ? `PNCP atualizado às ${formatTime(ultimaSincronizacao)}`
                : 'PNCP ainda não sincronizado'}
        </span>
    );
}
