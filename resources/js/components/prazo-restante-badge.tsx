import { Hourglass } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { formatPrazoRestante } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import type { Licitacao } from '@/types';

export function PrazoRestanteBadge({
    licitacao,
}: {
    licitacao: Pick<Licitacao, 'aberta' | 'dias_para_encerramento'>;
}) {
    const { __ } = useTranslations();
    const prazoRestante = formatPrazoRestante(
        licitacao.dias_para_encerramento,
        licitacao.aberta,
        __,
    );

    if (prazoRestante === null) {
        return null;
    }

    const encerraEmBreve = (licitacao.dias_para_encerramento ?? 0) <= 1;

    return (
        <Badge variant={encerraEmBreve ? 'destructive' : 'outline'}>
            <Hourglass className="size-3" />
            {prazoRestante}
        </Badge>
    );
}
