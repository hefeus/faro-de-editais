export type FailedJobSummary = {
    uuid: string;
    job: string;
    fila: string;
    erro: string;
    falhouEm: string;
};

export type AdminMetrics = {
    usuarios: {
        total: number;
        novos7d: number;
        verificados: number;
        suspensos: number;
        ativos7d: number;
        ativos30d: number;
        cadastrosPorDia: { data: string; total: number }[];
    };
    sync: {
        ultimoStatus: 'running' | 'succeeded' | 'failed' | null;
        ultimoInicio: string | null;
        ultimoErro: string | null;
        ultimoSucesso: string | null;
        importadas24h: number;
        falhas7d: number;
        duracaoMediaSegundos: number | null;
    };
    alertas: {
        ativos: number;
        digestsEnfileirados24h: number;
        emailsComFalha24h: number;
    };
    filas: {
        pendentes: number;
        falhos: number;
        falhasRecentes: FailedJobSummary[];
    };
};

export type AdminUser = {
    id: number;
    name: string;
    email: string;
    verificado: boolean;
    is_admin: boolean;
    suspended_at: string | null;
    last_seen_at: string | null;
    created_at: string | null;
    alertas: number;
    pode_suspender: boolean;
};
