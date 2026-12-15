import { Link } from '@inertiajs/react';
import { FormField } from '@/components/records/form-field';
import { FormSection } from '@/components/records/form-section';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { index as categoriesIndex } from '@/routes/products/categories';
import type { ProductFormValues, ProductOptions } from '@/types';
import { LogoField } from './logo-field';

const NO_CATEGORY = 'ninguna';

/**
 * Campos de la ficha del producto (compartidos por alta y edición). Tras
 * publicarlo, la categoría y la descripción corta son obligatorias.
 */
export function ProductFields({
    values = {},
    options,
    errors,
}: {
    values?: Partial<ProductFormValues>;
    options: ProductOptions;
    errors: Record<string, string>;
}) {
    const isDraft = (values.status ?? 'borrador') === 'borrador';
    const isActive = values.status === 'activo';

    return (
        <>
            <FormSection
                title="Información comercial"
                description="Cómo se presenta el producto en el catálogo."
            >
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="name"
                        label="Nombre comercial"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={values.name}
                            required
                            maxLength={120}
                            autoComplete="off"
                        />
                    </FormField>

                    <FormField
                        id="slug"
                        label="Slug"
                        error={errors.slug}
                        hint="Identificador único. Si lo dejas vacío, se genera a partir del nombre."
                    >
                        <Input
                            id="slug"
                            name="slug"
                            defaultValue={values.slug}
                            maxLength={140}
                            autoComplete="off"
                            spellCheck={false}
                            className="font-mono"
                        />
                    </FormField>

                    <FormField
                        id="category_id"
                        label="Categoría"
                        required={!isDraft}
                        error={errors.category_id}
                        className="sm:col-span-2"
                    >
                        <Select
                            name="category_id"
                            defaultValue={
                                values.category_id
                                    ? String(values.category_id)
                                    : NO_CATEGORY
                            }
                        >
                            <SelectTrigger id="category_id" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {isDraft && (
                                    <SelectItem value={NO_CATEGORY}>
                                        Sin categoría
                                    </SelectItem>
                                )}
                                {options.categories.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {options.categories.length === 0 && (
                            <p className="text-xs text-muted-foreground">
                                Aún no hay categorías activas.{' '}
                                <Link
                                    href={categoriesIndex()}
                                    className="underline underline-offset-2"
                                >
                                    Crear categorías
                                </Link>
                            </p>
                        )}
                    </FormField>

                    <FormField
                        id="short_description"
                        label="Descripción corta"
                        required={!isDraft}
                        error={errors.short_description}
                        hint="Una frase, hasta 200 caracteres."
                        className="sm:col-span-2"
                    >
                        <Input
                            id="short_description"
                            name="short_description"
                            defaultValue={values.short_description}
                            required={!isDraft}
                            maxLength={200}
                        />
                    </FormField>

                    <FormField
                        id="description"
                        label="Descripción completa"
                        error={errors.description}
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={values.description}
                            rows={6}
                            maxLength={5000}
                        />
                    </FormField>
                </div>
            </FormSection>

            <FormSection
                title="Logo"
                description="Opcional. Solo lo ven los usuarios del panel."
            >
                <LogoField
                    current={values.logoUrl ?? null}
                    error={errors.logo}
                />
            </FormSection>

            <FormSection
                title="Oferta y acceso"
                description="La disponibilidad indica si se puede contratar. Es independiente del estado."
            >
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="availability"
                        label="Disponibilidad comercial"
                        required
                        error={errors.availability}
                        hint={
                            isActive
                                ? undefined
                                : '“Disponible” se habilita cuando el producto está Activo.'
                        }
                    >
                        <Select
                            name="availability"
                            defaultValue={
                                values.availability ?? 'no_disponible'
                            }
                        >
                            <SelectTrigger id="availability" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.availabilities.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                        disabled={
                                            option.value === 'disponible' &&
                                            !isActive
                                        }
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField
                        id="architecture"
                        label="Tipo de arquitectura"
                        required
                        error={errors.architecture}
                        hint="Cómo se separan los datos de cada cliente."
                    >
                        <Select
                            name="architecture"
                            defaultValue={
                                values.architecture ?? 'base_compartida'
                            }
                        >
                            <SelectTrigger id="architecture" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {options.architectures.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField
                        id="access_url"
                        label="URL de acceso"
                        error={errors.access_url}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="access_url"
                            name="access_url"
                            type="url"
                            defaultValue={values.access_url}
                            maxLength={255}
                            placeholder="https://"
                        />
                    </FormField>
                </div>
            </FormSection>

            <FormSection
                title="Observaciones técnicas"
                description="Notas internas. No guardes aquí contraseñas ni claves."
            >
                <FormField
                    id="technical_notes"
                    label="Observaciones"
                    error={errors.technical_notes}
                >
                    <Textarea
                        id="technical_notes"
                        name="technical_notes"
                        defaultValue={values.technical_notes}
                        rows={5}
                        maxLength={5000}
                    />
                </FormField>
            </FormSection>
        </>
    );
}
