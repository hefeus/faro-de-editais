import { Link, router, usePage } from '@inertiajs/react';
import { Bookmark } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { destroy, store } from '@/routes/salvas';
import type { Licitacao } from '@/types';

export function BookmarkButton({ licitacao }: { licitacao: Licitacao }) {
    const { auth } = usePage().props;
    const { __ } = useTranslations();
    const [processing, setProcessing] = useState(false);
    const label = licitacao.salva ? __('Remove from saved') : __('Save tender');

    if (auth.user === null) {
        return (
            <Button variant="ghost" size="icon" asChild>
                <Link href={login()} aria-label={label} title={label}>
                    <Bookmark className="size-5" />
                </Link>
            </Button>
        );
    }

    const toggle = () => {
        const route = licitacao.salva
            ? destroy(licitacao.id)
            : store(licitacao.id);

        router.visit(route, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <Button
            variant="ghost"
            size="icon"
            onClick={toggle}
            disabled={processing}
            aria-label={label}
            aria-pressed={licitacao.salva}
            title={label}
        >
            <Bookmark
                className={cn(
                    'size-5',
                    licitacao.salva && 'fill-primary text-primary',
                )}
            />
        </Button>
    );
}
