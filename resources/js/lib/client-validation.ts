/**
 * Patrones de validación en el navegador. Reflejan las reglas de Laravel
 * (App\Http\Requests\Clients\ClientRules), que siempre se aplican en el
 * servidor: la validación del navegador solo mejora la experiencia.
 *
 * Escritos para el atributo HTML "pattern" (modo de expresión "v").
 */
export const TAX_ID_PATTERN = '[0-9A-Za-z][0-9A-Za-z\\-]{4,19}';
export const PHONE_PATTERN = '\\+?[0-9][0-9\\s\\(\\)\\-]{5,28}';

export const TAX_ID_HINT =
    'Solo números, letras y guiones (5 a 20 caracteres).';
export const PHONE_HINT = 'Ej.: +591 70000000';
