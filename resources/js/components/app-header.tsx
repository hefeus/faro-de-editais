import { Link, usePage } from '@inertiajs/react';
import { Bell, Bookmark, Menu, Search } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SyncStatus } from '@/components/sync-status';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { login, register } from '@/routes';
import { index as alertasIndex } from '@/routes/alertas';
import { index as licitacoesIndex } from '@/routes/licitacoes';
import { index as salvasIndex } from '@/routes/salvas';
import type { BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const navItems: NavItem[] = [
    { title: 'Tenders', href: licitacoesIndex(), icon: Search },
    { title: 'Saved', href: salvasIndex(), icon: Bookmark },
    { title: 'My alerts', href: alertasIndex(), icon: Bell },
];

export function AppHeader({ breadcrumbs = [] }: Props) {
    const { auth } = usePage().props;
    const { __ } = useTranslations();
    const getInitials = useInitials();
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <>
            <header className="border-b bg-background/95">
                <div className="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4">
                    <Sheet>
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="lg:hidden"
                                aria-label={__('Open menu')}
                            >
                                <Menu className="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="left" className="w-64">
                            <SheetHeader>
                                <SheetTitle>{__('Menu')}</SheetTitle>
                            </SheetHeader>
                            <nav className="flex flex-col gap-4 px-4 text-sm">
                                {navItems.map((item) => (
                                    <Link
                                        key={item.title}
                                        href={item.href}
                                        className="flex items-center gap-2 font-medium"
                                    >
                                        {item.icon && (
                                            <item.icon className="size-4" />
                                        )}
                                        {__(item.title)}
                                    </Link>
                                ))}
                            </nav>
                        </SheetContent>
                    </Sheet>

                    <Link href={licitacoesIndex()} prefetch>
                        <AppLogo />
                    </Link>

                    <nav className="hidden h-full items-stretch gap-2 lg:flex">
                        {navItems.map((item) => {
                            const active = isCurrentUrl(item.href);

                            return (
                                <Link
                                    key={item.title}
                                    href={item.href}
                                    prefetch
                                    className={cn(
                                        'flex items-center gap-2 border-b-2 px-3 text-sm font-medium transition-colors',
                                        active
                                            ? 'border-primary text-primary'
                                            : 'border-transparent text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {item.icon && (
                                        <item.icon className="size-4" />
                                    )}
                                    {__(item.title)}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="ml-auto flex items-center gap-4">
                        <SyncStatus />

                        {auth.user ? (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        className="size-10 rounded-full p-1"
                                        aria-label={__('User menu')}
                                    >
                                        <Avatar className="size-8 overflow-hidden rounded-full">
                                            <AvatarImage
                                                src={auth.user.avatar}
                                                alt={auth.user.name}
                                            />
                                            <AvatarFallback className="rounded-lg bg-primary/10 text-primary">
                                                {getInitials(auth.user.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    className="w-56"
                                    align="end"
                                >
                                    <UserMenuContent user={auth.user} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        ) : (
                            <div className="flex items-center gap-2">
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>{__('Log in')}</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>
                                        {__('Sign up')}
                                    </Link>
                                </Button>
                            </div>
                        )}
                    </div>
                </div>
            </header>
            {breadcrumbs.length > 1 && (
                <div className="border-b">
                    <div className="mx-auto flex h-12 max-w-7xl items-center px-4 text-muted-foreground">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                </div>
            )}
        </>
    );
}
