import { computed, ref, watch, type ComputedRef } from 'vue';

export interface Pager<T> {
    rows: ComputedRef<T[]>;
    page: ComputedRef<number>;
    pages: ComputedRef<number>;
    total: ComputedRef<number>;
    go: (page: number) => void;
}

/** Pagination d'une liste déjà chargée dans la page. */
export function usePager<T>(source: () => T[], perPage = 10): Pager<T> {
    const current = ref(1);
    const total = computed(() => source().length);
    const pages = computed(() => Math.max(1, Math.ceil(total.value / perPage)));
    const page = computed(() => Math.min(current.value, pages.value));
    const rows = computed(() => source().slice((page.value - 1) * perPage, page.value * perPage));
    watch(pages, (n) => (current.value = Math.min(current.value, n)));

    return { rows, page, pages, total, go: (n) => (current.value = Math.min(Math.max(1, n), pages.value)) };
}
