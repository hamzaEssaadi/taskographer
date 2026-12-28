export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    links: PaginationLink[];
}
