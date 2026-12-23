import { MapPin } from 'lucide-react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslations } from '@/lib/i18n';

const TODOS = 'todos';

type Props = {
    id?: string;
    ufs: string[];
    value: string | null;
    onChange: (uf: string | null) => void;
};

export function UfSelect({ id, ufs, value, onChange }: Props) {
    const { __ } = useTranslations();

    return (
        <Select
            value={value ?? TODOS}
            onValueChange={(next) => onChange(next === TODOS ? null : next)}
        >
            <SelectTrigger id={id} className="w-full">
                <MapPin className="size-4 text-muted-foreground" />
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={TODOS}>{__('All states')}</SelectItem>
                {ufs.map((uf) => (
                    <SelectItem key={uf} value={uf}>
                        {uf}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
