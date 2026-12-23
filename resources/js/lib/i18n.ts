import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

export type Translations = Record<string, string>;

export type Replacements = Record<string, string | number>;

export type Translator = (key: string, replacements?: Replacements) => string;

export function translate(
    translations: Translations,
    key: string,
    replacements: Replacements = {},
): string {
    const line = translations[key] ?? key;

    return Object.keys(replacements)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (result, name) =>
                result.replaceAll(`:${name}`, String(replacements[name])),
            line,
        );
}

export function useTranslations(): { __: Translator } {
    const { translations } = usePage().props;

    const __ = useCallback<Translator>(
        (key, replacements) => translate(translations, key, replacements),
        [translations],
    );

    return { __ };
}
