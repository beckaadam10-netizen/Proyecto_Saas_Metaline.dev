import { useEffect, useRef, useState } from 'react';

/**
 * Texto de búsqueda que avisa 350 ms después de dejar de escribir, para no
 * consultar al servidor en cada tecla.
 */
export function useDebouncedSearch(
    current: string | null,
    onSearch: (term: string | null) => void,
) {
    const [search, setSearch] = useState(current ?? '');
    const firstRender = useRef(true);

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = window.setTimeout(() => {
            if ((current ?? '') !== search.trim()) {
                onSearch(search.trim() || null);
            }
        }, 350);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return [search, setSearch] as const;
}
