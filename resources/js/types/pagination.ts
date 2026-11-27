export type PageLink = { url: string | null; label: string; active: boolean };

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    first_page_url: string;
    last_page_url: string;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PageLink[];
};