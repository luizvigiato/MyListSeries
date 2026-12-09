import { describe, expect, it } from 'vite-plus/test';
import { timeAgo } from './time';

const now = new Date('2026-12-09T12:00:00Z');
const ago = (seconds: number) =>
    new Date(now.getTime() - seconds * 1000).toISOString();

describe('timeAgo', () => {
    it('picks the largest fitting unit', () => {
        expect(timeAgo('en', ago(30), now)).toBe('now');
        expect(timeAgo('en', ago(5 * 60), now)).toBe('5 minutes ago');
        expect(timeAgo('en', ago(2 * 3600), now)).toBe('2 hours ago');
        expect(timeAgo('en', ago(3 * 86400), now)).toBe('3 days ago');
    });

    it('speaks the app language', () => {
        expect(timeAgo('pt_BR', ago(2 * 3600), now)).toBe('há 2 horas');
        expect(timeAgo('pt_BR', ago(86400), now)).toBe('ontem');
    });
});
