import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { useAppearance } from '@/hooks/use-appearance';

/**
 * Widget de Cloudflare Turnstile (renderizado explícito).
 *
 * - Solo usa la clave PÚBLICA del sitio; la validación del token se hace
 *   en Laravel (App\Services\TurnstileVerifier).
 * - Dentro de un <form>, Turnstile agrega automáticamente el campo oculto
 *   "cf-turnstile-response" con el token.
 * - Los tokens son de un solo uso: para pedir uno nuevo tras cada intento,
 *   vuelve a montar el componente cambiando su `key`.
 *
 * Documentación: https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/
 */

type TurnstileRenderOptions = {
    sitekey: string;
    theme?: 'auto' | 'light' | 'dark';
    size?: 'normal' | 'flexible' | 'compact';
    callback?: (token: string) => void;
    'expired-callback'?: () => void;
    'error-callback'?: () => void;
};

type TurnstileApi = {
    render: (
        container: HTMLElement,
        options: TurnstileRenderOptions,
    ) => string | undefined;
    reset: (widgetId?: string) => void;
    remove: (widgetId?: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

const SCRIPT_URL =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

let scriptPromise: Promise<TurnstileApi> | null = null;

function loadTurnstile(): Promise<TurnstileApi> {
    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    scriptPromise ??= new Promise<TurnstileApi>((resolve, reject) => {
        const script = document.createElement('script');
        script.src = SCRIPT_URL;
        script.async = true;
        script.defer = true;
        script.onload = () =>
            window.turnstile
                ? resolve(window.turnstile)
                : reject(new Error('Turnstile no disponible'));
        script.onerror = () => {
            scriptPromise = null;
            reject(new Error('No se pudo cargar Turnstile'));
        };
        document.head.appendChild(script);
    });

    return scriptPromise;
}

type Props = {
    siteKey: string;
    /** Avisa si ya hay un token válido (para habilitar el botón de envío). */
    onVerifiedChange?: (verified: boolean) => void;
    error?: string;
};

export function Turnstile({ siteKey, onVerifiedChange, error }: Props) {
    const containerRef = useRef<HTMLDivElement>(null);
    const { resolvedAppearance } = useAppearance();
    const [loadError, setLoadError] = useState(false);
    const onVerifiedChangeRef = useRef(onVerifiedChange);

    useEffect(() => {
        onVerifiedChangeRef.current = onVerifiedChange;
    }, [onVerifiedChange]);

    useEffect(() => {
        let widgetId: string | undefined;
        let cancelled = false;
        const notify = (verified: boolean) =>
            onVerifiedChangeRef.current?.(verified);

        notify(false);

        loadTurnstile()
            .then((turnstile) => {
                if (cancelled || !containerRef.current) {
                    return;
                }

                widgetId = turnstile.render(containerRef.current, {
                    sitekey: siteKey,
                    theme: resolvedAppearance,
                    size: 'flexible',
                    callback: () => notify(true),
                    'expired-callback': () => notify(false),
                    'error-callback': () => notify(false),
                });
            })
            .catch(() => {
                if (!cancelled) {
                    setLoadError(true);
                }
            });

        return () => {
            cancelled = true;

            if (widgetId) {
                window.turnstile?.remove(widgetId);
            }
        };
    }, [siteKey, resolvedAppearance]);

    return (
        <div className="grid gap-2">
            <div ref={containerRef} className="min-h-[65px]" />
            {loadError && (
                <InputError message="No se pudo cargar la verificación de seguridad. Revisa tu conexión y recarga la página." />
            )}
            <InputError message={error} />
        </div>
    );
}
