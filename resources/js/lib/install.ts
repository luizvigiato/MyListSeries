export type InstallHint = 'prompt' | 'ios' | null;

/**
 * Which install hint to show on a phone: the browser's own prompt (Android/Chrome),
 * "Share → Add to Home Screen" steps (iOS has no prompt API), or nothing.
 */
export function installHint({
    standalone,
    dismissed,
    canPrompt,
    ios,
}: {
    standalone: boolean;
    dismissed: boolean;
    canPrompt: boolean;
    ios: boolean;
}): InstallHint {
    if (standalone || dismissed) {
        return null;
    }

    if (canPrompt) {
        return 'prompt';
    }

    return ios ? 'ios' : null;
}

export function isIos(userAgent: string, maxTouchPoints: number): boolean {
    // iPadOS reports itself as a Mac; touch points give it away.
    return (
        /iPhone|iPad|iPod/.test(userAgent) ||
        (/Macintosh/.test(userAgent) && maxTouchPoints > 1)
    );
}
