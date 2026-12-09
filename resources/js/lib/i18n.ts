import { usePage } from '@inertiajs/react';

type Dictionary = Record<string, string>;
type Replacements = Record<string, string | number>;

// Same files the backend uses: lang/{locale}.json
const files = import.meta.glob<Dictionary>('../../../lang/*.json', {
    eager: true,
    import: 'default',
});

export const dictionaries: Record<string, Dictionary> = Object.fromEntries(
    Object.entries(files).map(([path, dictionary]) => [
        path.split('/').pop()!.replace('.json', ''),
        dictionary,
    ]),
);

export const locales = Object.keys(dictionaries);

/**
 * Same rules as Laravel's __(): falls back to English, then to the key itself,
 * and replaces :placeholders (longest name first, so :count is not hit by :c).
 */
export function translate(
    locale: string,
    key: string,
    replace: Replacements = {},
): string {
    const text = dictionaries[locale]?.[key] ?? dictionaries.en?.[key] ?? key;

    return Object.keys(replace)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (result, name) =>
                result.replaceAll(`:${name}`, String(replace[name])),
            text,
        );
}

export function useTranslation() {
    const { locale } = usePage().props;

    return {
        locale,
        t: (key: string, replace?: Replacements) =>
            translate(locale, key, replace),
    };
}
