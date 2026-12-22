const TIMEZONE = 'America/Sao_Paulo';

const currency = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

const dateTime = new Intl.DateTimeFormat('pt-BR', {
    timeZone: TIMEZONE,
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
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

export function formatCurrency(value: number | null): string {
    return value === null ? 'Não informado' : currency.format(value);
}

export function formatDateTime(value: string | null): string {
    return value === null
        ? 'Não informado'
        : dateTime.format(new Date(value)).replace(', ', ' às ');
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
