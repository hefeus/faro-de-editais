import { Link, useForm, usePage } from '@inertiajs/react';
import { BellPlus, Search } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { UfSelect } from '@/components/uf-select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/alertas';
import type { LicitacaoFilters } from '@/types';

type Props = {
    ufs: string[];
    initial?: Partial<LicitacaoFilters>;
    trigger: ReactNode;
};

export function CreateAlertDialog({ ufs, initial, trigger }: Props) {
    const { auth } = usePage().props;
    const { __ } = useTranslations();
    const [open, setOpen] = useState(false);
    const form = useForm({
        palavra_chave: initial?.palavra_chave ?? '',
        uf: initial?.uf ?? null,
        somente_abertas: initial?.somente_abertas ?? false,
    });

    if (auth.user === null) {
        return <Link href={login()}>{trigger}</Link>;
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(store(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <BellPlus className="size-5 text-primary" />
                        {__('Create daily alert')}
                    </DialogTitle>
                    <DialogDescription>
                        {__(
                            'At 7 a.m. Brasília time, receive the new publications that match the filters. Without results, we send no email. The digest goes to :email.',
                            { email: auth.user.email },
                        )}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-5">
                    <div className="space-y-2">
                        <Label htmlFor="alerta_palavra_chave">
                            {__('Keyword')}
                        </Label>
                        <div className="relative">
                            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="alerta_palavra_chave"
                                className="pl-9"
                                placeholder={__('Object, agency or city')}
                                value={form.data.palavra_chave ?? ''}
                                onChange={(event) =>
                                    form.setData(
                                        'palavra_chave',
                                        event.target.value,
                                    )
                                }
                            />
                        </div>
                        <InputError message={form.errors.palavra_chave} />
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="alerta_uf">{__('State')}</Label>
                        <UfSelect
                            id="alerta_uf"
                            ufs={ufs}
                            value={form.data.uf}
                            onChange={(uf) => form.setData('uf', uf)}
                        />
                        <InputError message={form.errors.uf} />
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="alerta_somente_abertas"
                            checked={form.data.somente_abertas}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'somente_abertas',
                                    checked === true,
                                )
                            }
                        />
                        <Label htmlFor="alerta_somente_abertas">
                            {__('Open only')}
                        </Label>
                    </div>

                    <Button
                        type="submit"
                        className="w-full"
                        size="lg"
                        disabled={form.processing}
                    >
                        {__('Save alert')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
