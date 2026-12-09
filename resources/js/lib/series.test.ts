import { describe, expect, it } from 'vite-plus/test';
import { advance, formatRating } from './series';

const card = { id: 1, season: 2, episode: 5 };

describe('advance', () => {
    it('next episode adds one', () => {
        expect(advance(card, 'episode')).toMatchObject({
            season: 2,
            episode: 6,
        });
    });

    it('next season adds one and goes back to episode 1', () => {
        expect(advance(card, 'season')).toMatchObject({
            season: 3,
            episode: 1,
        });
    });

    it('does not mutate the original', () => {
        advance(card, 'season');
        expect(card).toEqual({ id: 1, season: 2, episode: 5 });
    });
});

describe('formatRating', () => {
    it('uses the app language decimal separator', () => {
        expect(formatRating('en', 4.25)).toBe('4.3');
        expect(formatRating('pt_BR', 4)).toBe('4,0');
    });
});
