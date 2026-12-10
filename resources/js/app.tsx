import { createInertiaApp, router } from '@inertiajs/react';
import { registerSW } from 'virtual:pwa-register';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'error':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#e0874f',
    },
});

// Keep <html lang> in sync after switching language without a full reload (screen readers use it).
router.on('navigate', (event) => {
    document.documentElement.lang = event.detail.page.props.locale.replace(
        '_',
        '-',
    );
});

// This will set light / dark mode on load...
initializeTheme();

// PWA: the new service worker takes over by itself (autoUpdate). Look for a new
// version every hour and whenever the app comes back to the foreground.
registerSW({
    immediate: true,
    onRegisteredSW(_url, registration) {
        if (!registration) {
            return;
        }

        const check = () => void registration.update();
        setInterval(check, 60 * 60 * 1000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                check();
            }
        });
    },
});
