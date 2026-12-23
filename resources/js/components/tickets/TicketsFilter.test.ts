import { describe, expect, it, vi } from 'vite-plus/test';
import { render } from 'vitest-browser-vue';

import TicketsFilter from '@/components/tickets/TicketsFilter.vue';

describe('TicketsFilter', () => {
    it('emits only the last text typed', async () => {
        const screen = await render(TicketsFilter, { props: { search: '' } });
        const input = screen.getByPlaceholder('Filter tickets');

        await input.fill('ma');
        await input.fill('main');

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([['main']]),
        );
    });

    it('follows the search when it is cleared from outside, without emitting it again', async () => {
        const screen = await render(TicketsFilter, {
            props: { search: 'main' },
        });
        const input = screen.getByPlaceholder('Filter tickets');
        await expect.element(input).toHaveValue('main');

        await screen.rerender({ search: '' });
        await expect.element(input).toHaveValue('');

        await input.fill('branch');
        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([['branch']]),
        );
    });

    it('keeps what is typed while its previous search loads', async () => {
        const screen = await render(TicketsFilter, { props: { search: '' } });
        const input = screen.getByPlaceholder('Filter tickets');
        await input.fill('main');
        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([['main']]),
        );

        await input.fill('main office');
        await screen.rerender({ search: 'main' });

        await expect.element(input).toHaveValue('main office');
    });
});
