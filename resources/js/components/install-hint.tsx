import { Share, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import { installHint, isIos } from '@/lib/install';

const DISMISSED_KEY = 'install-hint-dismissed';

type InstallPromptEvent = Event & { prompt: () => Promise<void> };

/** Phone-only banner above the tab bar offering to install the app (§14.3 item 9). */
export function InstallHint() {
    const { t } = useTranslation();
    const [promptEvent, setPromptEvent] = useState<InstallPromptEvent | null>(
        null,
    );
    const [dismissed, setDismissed] = useState(
        () => localStorage.getItem(DISMISSED_KEY) === '1',
    );
    const [installed, setInstalled] = useState(false);

    useEffect(() => {
        const onPrompt = (event: Event) => {
            event.preventDefault(); // we show our own button instead of the mini-infobar
            setPromptEvent(event as InstallPromptEvent);
        };
        const onInstalled = () => setInstalled(true);
        window.addEventListener('beforeinstallprompt', onPrompt);
        window.addEventListener('appinstalled', onInstalled);

        return () => {
            window.removeEventListener('beforeinstallprompt', onPrompt);
            window.removeEventListener('appinstalled', onInstalled);
        };
    }, []);

    const hint = installHint({
        standalone:
            installed ||
            window.matchMedia('(display-mode: standalone)').matches ||
            ('standalone' in navigator && navigator.standalone === true),
        dismissed,
        canPrompt: promptEvent !== null,
        ios: isIos(navigator.userAgent, navigator.maxTouchPoints),
    });

    if (!hint) {
        return null;
    }

    function dismiss() {
        localStorage.setItem(DISMISSED_KEY, '1');
        setDismissed(true);
    }

    return (
        <div
            role="region"
            aria-label={t('install.title')}
            className="mx-2 mb-2 flex items-center gap-3 rounded-xl border bg-card p-3 shadow-lg"
        >
            <AppLogoIcon className="size-10 shrink-0 rounded-lg" />
            <div className="min-w-0 flex-1 text-sm">
                <p className="font-semibold">{t('install.title')}</p>
                {hint === 'ios' && (
                    <p className="text-muted-foreground">
                        {t('install.ios_before')}{' '}
                        <Share
                            className="inline size-4 align-text-bottom"
                            aria-label={t('install.share')}
                        />{' '}
                        {t('install.ios_after')}
                    </p>
                )}
            </div>
            {hint === 'prompt' && (
                <Button
                    size="sm"
                    onClick={() => {
                        void promptEvent!.prompt();
                        setPromptEvent(null); // a prompt can only be used once
                    }}
                >
                    {t('install.button')}
                </Button>
            )}
            <Button
                size="icon"
                variant="ghost"
                className="size-9 shrink-0"
                aria-label={t('install.dismiss')}
                onClick={dismiss}
            >
                <X />
            </Button>
        </div>
    );
}
