import { Head, router } from '@inertiajs/react';
import { Search, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { PaginationLinks } from '@/components/pagination-links';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import { useTranslations } from '@/lib/i18n';
import { index, suspend, unsuspend } from '@/routes/admin/users';
import type { AdminUser, Paginated } from '@/types';

type Props = {
    users: Paginated<AdminUser>;
    busca: string | null;
};

export default function AdminUsersIndex({ users, busca }: Props) {
    const { __ } = useTranslations();
    const [term, setTerm] = useState(busca ?? '');

    function submit(event: FormEvent) {
        event.preventDefault();
        router.get(
            index.url(),
            { busca: term.trim() || undefined },
            { preserveState: true },
        );
    }

    function toggleSuspension(user: AdminUser) {
        const route = user.suspended_at ? unsuspend(user.id) : suspend(user.id);

        router.visit(route, { preserveScroll: true });
    }

    return (
        <>
            <Head title={__('Users')} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold">
                        {__('Users')}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {__(':count users', { count: users.meta.total })}
                    </p>
                </div>
                <form
                    onSubmit={submit}
                    className="flex w-full max-w-sm gap-2"
                    role="search"
                >
                    <Input
                        type="search"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        placeholder={__('Search by name or e-mail')}
                        aria-label={__('Search by name or e-mail')}
                    />
                    <Button type="submit" variant="outline" size="icon">
                        <Search className="size-4" />
                        <span className="sr-only">{__('Search')}</span>
                    </Button>
                </form>
            </div>

            {users.data.length === 0 ? (
                <div className="rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                    {__('No users found.')}
                </div>
            ) : (
                <div className="space-y-4">
                    <div className="overflow-x-auto rounded-xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        {__('Name')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {__('Signed up')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {__('Last seen')}
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        {__('Alerts')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {__('Status')}
                                    </th>
                                    <th className="px-4 py-3">
                                        <span className="sr-only">
                                            {__('Actions')}
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td className="px-4 py-3">
                                            <p className="flex items-center gap-1 font-medium">
                                                {user.name}
                                                {user.is_admin && (
                                                    <ShieldCheck
                                                        className="size-4 text-primary"
                                                        aria-label={__('Admin')}
                                                    />
                                                )}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {user.email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {formatDateTime(
                                                user.created_at,
                                                __,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            {user.last_seen_at
                                                ? formatDateTime(
                                                      user.last_seen_at,
                                                      __,
                                                  )
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {user.alertas}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                {user.suspended_at ? (
                                                    <Badge variant="destructive">
                                                        {__('Suspended')}
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="outline">
                                                        {__('Active')}
                                                    </Badge>
                                                )}
                                                {!user.verificado && (
                                                    <Badge variant="secondary">
                                                        {__('Unverified')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {user.pode_suspender && (
                                                <Button
                                                    size="sm"
                                                    variant={
                                                        user.suspended_at
                                                            ? 'outline'
                                                            : 'destructive'
                                                    }
                                                    onClick={() =>
                                                        toggleSuspension(user)
                                                    }
                                                >
                                                    {user.suspended_at
                                                        ? __('Reactivate')
                                                        : __('Suspend')}
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <PaginationLinks links={users.meta.links} />
                </div>
            )}
        </>
    );
}
