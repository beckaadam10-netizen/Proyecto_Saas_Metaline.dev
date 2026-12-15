import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { TAX_ID_HINT, TAX_ID_PATTERN } from '@/lib/client-validation';
import { todayIsoDate } from '@/lib/format';
import type { ClientFormValues, ClientOptions } from '@/types';
import { FormField } from '@/components/records/form-field';

/**
 * Datos generales del cliente (compartido por alta y edición).
 */
export function ClientGeneralFields({
    values,
    options,
    errors,
}: {
    values: Partial<ClientFormValues>;
    options: ClientOptions;
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="type"
                label="Tipo de cliente"
                required
                error={errors.type}
            >
                <Select name="type" defaultValue={values.type ?? 'empresa'}>
                    <SelectTrigger id="type" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {options.types.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>

            <FormField
                id="source"
                label="Origen del cliente"
                error={errors.source}
            >
                <Select name="source" defaultValue={values.source || undefined}>
                    <SelectTrigger id="source" className="w-full">
                        <SelectValue placeholder="Sin especificar" />
                    </SelectTrigger>
                    <SelectContent>
                        {options.sources.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>

            <FormField
                id="trade_name"
                label="Nombre comercial"
                required
                error={errors.trade_name}
                hint="Para personas, su nombre completo."
            >
                <Input
                    id="trade_name"
                    name="trade_name"
                    defaultValue={values.trade_name}
                    required
                    maxLength={150}
                    autoComplete="organization"
                />
            </FormField>

            <FormField
                id="legal_name"
                label="Razón social"
                error={errors.legal_name}
            >
                <Input
                    id="legal_name"
                    name="legal_name"
                    defaultValue={values.legal_name}
                    maxLength={200}
                />
            </FormField>

            <FormField
                id="tax_country"
                label="País del NIT"
                required
                error={errors.tax_country}
            >
                <Select
                    name="tax_country"
                    defaultValue={values.tax_country ?? 'BO'}
                >
                    <SelectTrigger id="tax_country" className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {options.countries.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>

            <FormField
                id="tax_id"
                label="NIT"
                error={errors.tax_id}
                hint={TAX_ID_HINT}
            >
                <Input
                    id="tax_id"
                    name="tax_id"
                    defaultValue={values.tax_id}
                    maxLength={20}
                    pattern={TAX_ID_PATTERN}
                    inputMode="text"
                    className="font-mono uppercase"
                />
            </FormField>

            <FormField id="website" label="Sitio web" error={errors.website}>
                <Input
                    id="website"
                    name="website"
                    type="url"
                    defaultValue={values.website}
                    maxLength={255}
                    placeholder="https://"
                />
            </FormField>

            <FormField
                id="registered_at"
                label="Fecha de registro"
                error={errors.registered_at}
            >
                <Input
                    id="registered_at"
                    name="registered_at"
                    type="date"
                    defaultValue={values.registered_at ?? todayIsoDate()}
                    max={todayIsoDate()}
                />
            </FormField>
        </div>
    );
}
