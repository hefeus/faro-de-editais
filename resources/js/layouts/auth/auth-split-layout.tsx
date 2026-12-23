import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { AuthShowcase } from '@/components/auth-showcase';
import type { AuthShowcaseData } from '@/components/auth-showcase';
import { useTranslations } from '@/lib/i18n';
import { index as home } from '@/routes/licitacoes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title = '',
    description = '',
}: AuthLayoutProps) {
    const { __ } = useTranslations();
    const { vitrine } = usePage<{ vitrine?: AuthShowcaseData }>().props;

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:p-3">
            <main className="flex flex-col px-6 py-6 sm:px-10 lg:px-14 lg:py-8">
                <header className="flex items-center justify-between gap-4">
                    <Link
                        href={home()}
                        className="rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <AppLogo />
                    </Link>
                    <Link
                        href={home()}
                        className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        {__('Back to tenders')}
                    </Link>
                </header>

                <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-12">
                    <div className="mb-8 space-y-2">
                        <h1 className="font-display text-2xl font-semibold tracking-tight">
                            {__(title)}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {__(description)}
                        </p>
                    </div>
                    <div className="flex flex-col gap-6">{children}</div>
                </div>
            </main>

            {vitrine && <AuthShowcase vitrine={vitrine} />}
        </div>
    );
}
