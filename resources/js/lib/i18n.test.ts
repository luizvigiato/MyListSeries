import { describe, expect, it } from 'vite-plus/test';
import { dictionaries, locales, translate } from './i18n';

describe('translate', () => {
    it('loads every lang/*.json file', () => {
        expect(locales).toEqual(expect.arrayContaining(['en', 'pt_BR']));
    });

    it('translates a key', () => {
        expect(translate('pt_BR', 'locale.en')).toBe('English');
        expect(translate('pt_BR', 'Reset Password')).toBe('Redefinir senha');
    });

    it('replaces placeholders, longest name first', () => {
        dictionaries.en['test.placeholders'] = ':c / :count';

        expect(translate('en', 'test.placeholders', { count: 5, c: 1 })).toBe(
            '1 / 5',
        );

        delete dictionaries.en['test.placeholders'];
    });

    it('falls back to English when the key is missing in the locale', () => {
        dictionaries.en['test.only-english'] = 'Only in English';

        expect(translate('pt_BR', 'test.only-english')).toBe('Only in English');

        delete dictionaries.en['test.only-english'];
    });

    it('falls back to English for an unknown locale', () => {
        expect(translate('xx', 'locale.pt_BR')).toBe('Português (Brasil)');
    });

    it('returns the key when no language has it', () => {
        expect(translate('pt_BR', 'missing.key')).toBe('missing.key');
    });
});
