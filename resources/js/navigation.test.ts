import { describe, expect, it } from 'vite-plus/test';
import { visibleNavItems } from './navigation';

const items = [{ title: 'open' }, { title: 'admin only', can: 'admin' }];

describe('visibleNavItems', () => {
    it('always shows items without `can`', () => {
        expect(visibleNavItems(items, []).map((i) => i.title)).toEqual([
            'open',
        ]);
    });

    it('shows items whose `can` the user has', () => {
        expect(visibleNavItems(items, ['admin'])).toHaveLength(2);
    });
});
