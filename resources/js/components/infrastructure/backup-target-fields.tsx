import { useState } from 'react';
import { FormField } from '@/components/records/form-field';
import { OptionSelect } from '@/components/records/option-select';
import type { BackupFormOptions, BackupTargetKind } from '@/types';

export type BackupTarget = {
    kind: BackupTargetKind;
    id: number;
    /** Nombre, por si ya no está entre los que se pueden elegir. */
    name: string;
};

const KINDS: { value: BackupTargetKind; label: string }[] = [
    { value: 'base', label: 'Una base de datos' },
    { value: 'instalacion', label: 'Una instalación' },
    { value: 'servidor', label: 'Un servidor completo' },
];

const NAMES: Record<BackupTargetKind, string> = {
    base: 'Base de datos',
    instalacion: 'Instalación',
    servidor: 'Servidor',
};

/** Qué se respalda y con qué tipo de copia. */
export function BackupTargetFields({
    options,
    target,
    type,
    errors,
}: {
    options: BackupFormOptions;
    target?: BackupTarget;
    type?: string;
    errors: Record<string, string>;
}) {
    const [kind, setKind] = useState<BackupTargetKind>(target?.kind ?? 'base');
    const initial = target?.kind === kind ? String(target.id) : undefined;
    const listed = options.targets[kind];
    const items =
        target && initial && !listed.some((item) => item.value === initial)
            ? [{ value: initial, label: target.name }, ...listed]
            : listed;

    return (
        <>
            <FormField
                id="target_kind"
                label="Qué se respalda"
                required
                error={errors.target_kind}
            >
                <OptionSelect
                    name="target_kind"
                    items={KINDS}
                    value={kind}
                    onValueChange={(next) => setKind(next as BackupTargetKind)}
                />
            </FormField>
            <FormField
                id="target_id"
                label={NAMES[kind]}
                required
                error={errors.target_id}
                hint={
                    items.length === 0
                        ? 'Todavía no hay ninguna registrada.'
                        : undefined
                }
            >
                <OptionSelect
                    key={kind}
                    name="target_id"
                    items={items}
                    defaultValue={initial}
                    placeholder="Selecciona"
                />
            </FormField>
            <FormField
                id="type"
                label="Tipo de copia"
                required
                error={errors.type}
                className="sm:col-span-2"
            >
                <OptionSelect
                    name="type"
                    items={options.types}
                    defaultValue={type}
                    placeholder="Selecciona un tipo"
                />
            </FormField>
        </>
    );
}
