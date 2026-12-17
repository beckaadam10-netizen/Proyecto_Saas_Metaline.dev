import type { LucideIcon } from 'lucide-react';
import type { KeyboardEvent, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

export type TabDefinition = {
    key: string;
    label: string;
    icon: LucideIcon;
    count?: number;
    content: ReactNode;
};

/**
 * Pestañas accesibles (roles ARIA y flechas del teclado), sin dependencias.
 * La pestaña activa se refleja en la URL (#contactos) para poder enlazarla
 * y conservarla al recargar.
 */
export function DetailTabs({
    label,
    tabs,
}: {
    /** Nombre accesible del grupo de pestañas. */
    label: string;
    tabs: TabDefinition[];
}) {
    const [active, setActive] = useState(tabs[0].key);
    const buttons = useRef<Record<string, HTMLButtonElement | null>>({});

    useEffect(() => {
        const fromHash = window.location.hash.slice(1);

        if (tabs.some((tab) => tab.key === fromHash)) {
            setActive(fromHash);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const select = (key: string) => {
        setActive(key);
        window.history.replaceState(window.history.state, '', `#${key}`);
    };

    const onKeyDown = (event: KeyboardEvent, index: number) => {
        const offset =
            event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;

        if (offset === 0) {
            return;
        }

        event.preventDefault();
        const next = tabs[(index + offset + tabs.length) % tabs.length];
        select(next.key);
        buttons.current[next.key]?.focus();
    };

    return (
        <div className="flex flex-col gap-5">
            <div
                role="tablist"
                aria-label={label}
                // Con muchas pestañas pasan a otra línea: todas quedan a la vista.
                className="flex flex-wrap gap-x-1 border-b border-border"
            >
                {tabs.map((tab, index) => {
                    const selected = tab.key === active;

                    return (
                        <button
                            key={tab.key}
                            ref={(element) => {
                                buttons.current[tab.key] = element;
                            }}
                            id={`tab-${tab.key}`}
                            type="button"
                            role="tab"
                            aria-selected={selected}
                            aria-controls={`panel-${tab.key}`}
                            tabIndex={selected ? 0 : -1}
                            onClick={() => select(tab.key)}
                            onKeyDown={(event) => onKeyDown(event, index)}
                            className={cn(
                                '-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm whitespace-nowrap transition-colors',
                                selected
                                    ? 'border-primary font-medium text-foreground dark:border-accent-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            <tab.icon className="size-4" />
                            {tab.label}
                            {tab.count !== undefined && (
                                <span className="rounded-full bg-muted px-1.5 text-[11px] text-muted-foreground tabular-nums">
                                    {tab.count}
                                </span>
                            )}
                        </button>
                    );
                })}
            </div>

            {tabs.map((tab) => (
                <div
                    key={tab.key}
                    id={`panel-${tab.key}`}
                    role="tabpanel"
                    aria-labelledby={`tab-${tab.key}`}
                    hidden={tab.key !== active}
                >
                    {tab.key === active && tab.content}
                </div>
            ))}
        </div>
    );
}
