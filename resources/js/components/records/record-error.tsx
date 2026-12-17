/** Error de la operación completa, no de un campo. */
export function RecordError({ errors }: { errors: Record<string, string> }) {
    return errors.record ? (
        <p role="alert" className="text-sm text-destructive-foreground">
            {errors.record}
        </p>
    ) : null;
}
