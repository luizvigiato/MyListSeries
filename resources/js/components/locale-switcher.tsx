import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { locales, useTranslation } from '@/lib/i18n';
import { update } from '@/routes/locale';

const flags: Record<string, string> = { en: '🇺🇸', pt_BR: '🇧🇷' };

export default function LocaleSwitcher() {
    const { locale, t } = useTranslation();

    return (
        <div role="group" aria-label={t('locale.label')} className="flex gap-1">
            {locales.map((option) => (
                <Button
                    key={option}
                    type="button"
                    size="sm"
                    variant={option === locale ? 'secondary' : 'ghost'}
                    aria-pressed={option === locale}
                    lang={option.replace('_', '-')}
                    onClick={() =>
                        router.post(
                            update.url(),
                            { locale: option },
                            { preserveScroll: true },
                        )
                    }
                >
                    <span aria-hidden="true">{flags[option]}</span>
                    {t(`locale.${option}`)}
                </Button>
            ))}
        </div>
    );
}
