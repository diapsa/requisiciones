/**
 * One page of a list as Laravel sends it: the rows and what the pagination needs.
 */
export type Paginated<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
};
