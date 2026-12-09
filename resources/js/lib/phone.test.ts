import { describe, expect, it } from 'vite-plus/test';
import { formatPhone } from './phone';

describe('formatPhone', () => {
    it('masks Brazilian mobile and landline numbers', () => {
        expect(formatPhone('+5511999999999')).toBe('+55 (11) 99999-9999');
        expect(formatPhone('+551133334444')).toBe('+55 (11) 3333-4444');
    });

    it('re-masks already formatted input without doubling characters', () => {
        expect(formatPhone('+55 (11) 99999-9999')).toBe('+55 (11) 99999-9999');
    });

    it('handles partial typing', () => {
        expect(formatPhone('')).toBe('');
        expect(formatPhone('+')).toBe('+');
        expect(formatPhone('+55')).toBe('+55');
        expect(formatPhone('+551')).toBe('+55 (1');
        expect(formatPhone('+5511')).toBe('+55 (11');
        expect(formatPhone('+55119')).toBe('+55 (11) 9');
        expect(formatPhone('+551199999')).toBe('+55 (11) 9999-9');
    });

    it('caps Brazilian numbers at 11 digits after +55', () => {
        expect(formatPhone('+55119999999991')).toBe('+55 (11) 99999-9999');
    });

    it('leaves other countries unmasked, keeping spaces', () => {
        expect(formatPhone('+14155550123')).toBe('+14155550123');
        expect(formatPhone('+1 415 555 0123')).toBe('+1 415 555 0123');
        expect(formatPhone('1 (415) abc')).toBe('+1 415 ');
    });
});
