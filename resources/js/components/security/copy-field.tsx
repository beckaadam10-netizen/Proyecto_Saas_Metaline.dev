import { Check, Copy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';

/** Texto que se copia con un botón: un enlace, una clave. */
export function CopyField({ label, value }: { label: string; value: string }) {
    const [copied, copy] = useClipboard();

    return (
        <div className="flex gap-2">
            <Input
                readOnly
                value={value}
                aria-label={label}
                onFocus={(event) => event.target.select()}
                className="font-mono text-xs"
            />
            <Button
                type="button"
                variant="outline"
                onClick={() => void copy(value)}
            >
                {copied === value ? <Check /> : <Copy />}
                {copied === value ? 'Copiado' : 'Copiar'}
            </Button>
        </div>
    );
}
