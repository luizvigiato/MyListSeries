/**
 * Mask for the phone field (PLANEJAMENTO §10.8): Brazilian numbers (+55) get
 * "+55 (11) 99999-9999"; other countries keep only "+", digits and spaces.
 * The backend normalizes and validates; this only helps while typing.
 */
export function formatPhone(value: string): string {
    if (!value.trim()) {
        return '';
    }

    const digits = value.replace(/\D/g, '');

    if (!digits.startsWith('55')) {
        return '+' + value.replace(/^\D*/, '').replace(/[^\d ]/g, '');
    }

    const rest = digits.slice(2, 13);
    const area = rest.slice(0, 2);
    const number = rest.slice(2);

    if (!area) {
        return '+55';
    }

    if (!number) {
        return `+55 (${area}`;
    }

    // Landline has 8 digits after the area code, mobile 9.
    const split = rest.length <= 10 ? 4 : 5;
    const formatted =
        number.length > split
            ? `${number.slice(0, split)}-${number.slice(split)}`
            : number;

    return `+55 (${area}) ${formatted}`;
}
