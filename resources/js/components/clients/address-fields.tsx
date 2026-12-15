import { useState } from 'react';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { ClientAddress, ClientOptions } from '@/types';
import { FormField } from '@/components/records/form-field';

/**
 * Campos de una dirección. En Bolivia, el departamento se elige de la
 * lista oficial; para otros países es texto libre.
 */
export function AddressFields({
    prefix,
    values,
    options,
    errors,
    required = true,
}: {
    prefix?: string;
    values?: Partial<ClientAddress>;
    options: ClientOptions;
    errors: Record<string, string>;
    /** En el alta, la dirección es opcional. */
    required?: boolean;
}) {
    const [country, setCountry] = useState(values?.countryCode ?? 'BO');
    const name = (field: string) => (prefix ? `${prefix}[${field}]` : field);
    const error = (field: string) =>
        errors[prefix ? `${prefix}.${field}` : field];
    const id = (field: string) => `${prefix ?? 'address'}-${field}`;

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id={id('type')}
                label="Tipo de dirección"
                error={error('type')}
            >
                <Select
                    name={name('type')}
                    defaultValue={values?.type ?? 'fiscal'}
                >
                    <SelectTrigger id={id('type')} className="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {options.addressTypes.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>

            <FormField
                id={id('country_code')}
                label="País"
                error={error('country_code')}
            >
                <Select
                    name={name('country_code')}
                    value={country}
                    onValueChange={setCountry}
                >
                    <SelectTrigger id={id('country_code')} className="w-full">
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
                id={id('department')}
                label="Departamento"
                error={error('department')}
            >
                {country === 'BO' ? (
                    <Select
                        key="bo"
                        name={name('department')}
                        defaultValue={
                            values?.department &&
                            options.departments.includes(values.department)
                                ? values.department
                                : undefined
                        }
                    >
                        <SelectTrigger id={id('department')} className="w-full">
                            <SelectValue placeholder="Selecciona un departamento" />
                        </SelectTrigger>
                        <SelectContent>
                            {options.departments.map((department) => (
                                <SelectItem key={department} value={department}>
                                    {department}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                ) : (
                    <Input
                        key="other"
                        id={id('department')}
                        name={name('department')}
                        defaultValue={values?.department ?? ''}
                        maxLength={100}
                        placeholder="Estado / provincia / región"
                    />
                )}
            </FormField>

            <FormField id={id('city')} label="Ciudad" error={error('city')}>
                <Input
                    id={id('city')}
                    name={name('city')}
                    defaultValue={values?.city ?? ''}
                    maxLength={100}
                    autoComplete="address-level2"
                />
            </FormField>

            <FormField
                id={id('line')}
                label="Dirección"
                required={required}
                error={error('line')}
                className="sm:col-span-2"
            >
                <Input
                    id={id('line')}
                    name={name('line')}
                    defaultValue={values?.line ?? ''}
                    required={required}
                    maxLength={255}
                    autoComplete="street-address"
                    placeholder="Calle, número, zona"
                />
            </FormField>

            <FormField
                id={id('reference')}
                label="Referencia"
                error={error('reference')}
                className="sm:col-span-2"
            >
                <Input
                    id={id('reference')}
                    name={name('reference')}
                    defaultValue={values?.reference ?? ''}
                    maxLength={255}
                    placeholder="Edificio, piso, punto de referencia"
                />
            </FormField>
        </div>
    );
}
