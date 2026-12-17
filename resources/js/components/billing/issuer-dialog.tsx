import { Building2 } from 'lucide-react';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { issuer as updateIssuer } from '@/routes/billing/documents';
import type { BillingIssuer } from '@/types';

const FIELDS: {
    key: keyof BillingIssuer;
    label: string;
    max: number;
    type?: string;
    wide?: boolean;
}[] = [
    { key: 'name', label: 'Nombre comercial', max: 120 },
    { key: 'legal_name', label: 'Razón social', max: 150 },
    { key: 'tax_id', label: 'NIT', max: 30 },
    { key: 'phone', label: 'Teléfono', max: 40 },
    { key: 'email', label: 'Correo', max: 150, type: 'email' },
    { key: 'city', label: 'Ciudad', max: 80 },
    { key: 'address', label: 'Dirección', max: 200, wide: true },
];

/** Datos de la empresa que aparecen en proformas y recibos. */
export function IssuerDialog({ issuer }: { issuer: BillingIssuer }) {
    return (
        <EntityDialog
            trigger={
                <Button variant="outline">
                    <Building2 />
                    Datos de tu empresa
                </Button>
            }
            title="Datos de tu empresa"
            description="Aparecerán en las proformas y los recibos nuevos. Los ya emitidos no cambian."
            submitLabel="Guardar datos"
            form={updateIssuer.form()}
        >
            {(errors) => (
                <div className="grid gap-5 sm:grid-cols-2">
                    {FIELDS.map((field) => (
                        <FormField
                            key={field.key}
                            id={field.key}
                            label={field.label}
                            required={field.key === 'name'}
                            error={errors[field.key]}
                            className={field.wide ? 'sm:col-span-2' : undefined}
                        >
                            <Input
                                id={field.key}
                                name={field.key}
                                type={field.type ?? 'text'}
                                defaultValue={issuer[field.key]}
                                maxLength={field.max}
                                required={field.key === 'name'}
                            />
                        </FormField>
                    ))}
                </div>
            )}
        </EntityDialog>
    );
}
