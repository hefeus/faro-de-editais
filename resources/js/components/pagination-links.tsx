import { Link } from '@inertiajs/react';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PaginationLink } from '@/types';

function label(raw: string): string {
    if (raw.includes('Previous') || raw.includes('Anterior')) {
        return '‹';
    }

    if (raw.includes('Next') || raw.includes('Próxim')) {
        return '›';
    }

    return raw;
}

export function PaginationLinks({ links }: { links: PaginationLink[] }) {
    const { __ } = useTranslations();

    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            aria-label={__('Pagination')}
            className="flex flex-wrap items-center justify-center gap-1"
        >
            {links.map((link, index) =>
                link.url === null ? (
                    <span
                        key={index}
                        className="px-3 py-1.5 text-sm text-muted-foreground"
                    >
                        {label(link.label)}
                    </span>
                ) : (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll={false}
                        className={cn(
                            'rounded-md px-3 py-1.5 text-sm transition-colors',
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )}
                    >
                        {label(link.label)}
                    </Link>
                ),
            )}
        </nav>
    );
}
