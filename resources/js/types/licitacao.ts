export type Licitacao = {
    id: number;
    numero_controle_pncp: string;
    objeto: string;
    orgao_nome: string;
    unidade_nome: string | null;
    modalidade_nome: string;
    situacao_nome: string;
    uf: string;
    municipio: string | null;
    valor_estimado: number | null;
    srp: boolean;
    publicada_em: string;
    abertura_em: string | null;
    encerramento_em: string | null;
    aberta: boolean;
    pncp_url: string;
    salva: boolean;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: PaginationLink[];
    };
};

export type Periodo = 'hoje' | '7d' | '15d' | '30d';

export type Ordenacao = 'recentes' | 'encerramento' | 'maior_valor';

export type LicitacaoFilters = {
    palavra_chave: string | null;
    uf: string | null;
    somente_abertas: boolean;
};

export type ListFilters = LicitacaoFilters & {
    periodo: Periodo;
    ordenacao: Ordenacao;
};

export type Documento = {
    titulo: string;
    tipo: string;
    url: string;
};

export type Item = {
    numero: number;
    descricao: string;
    quantidade: number;
    unidadeMedida: string;
    valorUnitarioEstimado: number | null;
    valorTotal: number | null;
};

export type CompraDetalhes = {
    disponivel: boolean;
    documentos: Documento[];
    itens: Item[];
};

export type Alert = {
    id: number;
    palavra_chave: string | null;
    uf: string | null;
    somente_abertas: boolean;
    ativo: boolean;
    entregas: number;
    last_sent_at: string | null;
    created_at: string;
};
