import { describe, expect, it } from 'vite-plus/test';
import { advance } from './series';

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
