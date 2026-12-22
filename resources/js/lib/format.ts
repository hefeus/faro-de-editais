import type { Translator } from '@/lib/i18n';

const TIMEZONE = 'America/Sao_Paulo';

const currency = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

const date = new Intl.DateTimeFormat('pt-BR', {
    timeZone: TIMEZONE,
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

const time = new Intl.DateTimeFormat('pt-BR', {
    timeZone: TIMEZONE,
    hour: '2-digit',
    minute: '2-digit',
});

export function formatCurrency(value: number | null, __: Translator): string {
    return value === null ? __('Not informed') : currency.format(value);
}

export function formatDateTime(value: string | null, __: Translator): string {
    if (value === null) {
        return __('Not informed');
    }

    const moment = new Date(value);

    return __(':date at :time', {
        date: date.format(moment),
        time: time.format(moment),
    });
}

export function formatPrazo(value: string | null, __: Translator): string {
    if (value === null) {
        return '—';
    }

    const moment = new Date(value);

    return __(':date at :time (Brasília)', {
        date: date.format(moment),
        time: time.format(moment),
    });
}

export function formatPrazoRestante(
    diasParaEncerramento: number | null,
    aberta: boolean,
    __: Translator,
): string | null {
    if (!aberta || diasParaEncerramento === null) {
        return null;
    }

    if (diasParaEncerramento <= 0) {
        return __('Closes today');
    }

    if (diasParaEncerramento === 1) {
        return __('Closes tomorrow');
    }

    return __('Closes in :count days', { count: diasParaEncerramento });
}

export function formatCnpj(value: string): string {
    const digits = value.replace(/\D/g, '');

    return digits.length === 14
        ? digits.replace(
              /^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/,
              '$1.$2.$3/$4-$5',
          )
        : value;
}

export function formatDate(value: string): string {
    return date.format(new Date(value));
}

export function formatTime(value: string): string {
    return time.format(new Date(value));
}

export function formatNumber(value: number): string {
    return value.toLocaleString('pt-BR');
}
