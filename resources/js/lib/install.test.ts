import { describe, expect, it } from 'vite-plus/test';
import { installHint, isIos } from './install';

const base = {
    standalone: false,
    dismissed: false,
    canPrompt: false,
    ios: false,
};

describe('installHint', () => {
    it('uses the browser prompt when there is one', () => {
        expect(installHint({ ...base, canPrompt: true })).toBe('prompt');
    });

    it('shows steps on iOS, nothing on other browsers without a prompt', () => {
        expect(installHint({ ...base, ios: true })).toBe('ios');
        expect(installHint(base)).toBeNull();
    });

    it('stays quiet once installed or dismissed', () => {
        expect(
            installHint({ ...base, canPrompt: true, standalone: true }),
        ).toBeNull();
        expect(installHint({ ...base, ios: true, dismissed: true })).toBeNull();
    });
});

describe('isIos', () => {
    it('detects iPhone and iPadOS (which says Macintosh)', () => {
        expect(isIos('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0)', 5)).toBe(true);
        expect(
            isIos('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', 5),
        ).toBe(true);
        expect(
            isIos('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', 0),
        ).toBe(false);
        expect(isIos('Mozilla/5.0 (Linux; Android 15)', 5)).toBe(false);
    });
});
