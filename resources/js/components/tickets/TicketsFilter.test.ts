import { describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import TicketsFilter from '@/components/tickets/TicketsFilter.vue';

const noFilters = { search: '', organizations: [] };

function renderFilter(filters = {}) {
    return render(TicketsFilter, {
        props: {
            organizations: ['ACME', 'Umbrella'],
            filters: { ...noFilters, ...filters },
        },
    });
}

describe('TicketsFilter', () => {
    it('emits the chosen company together with the search', async () => {
        const screen = await renderFilter({ search: 'main' });

        await screen.getByRole('button', { name: 'Assigned company' }).click();
        await page.getByText('Umbrella').click();

        expect(screen.emitted('filter')).toEqual([
            [{ search: 'main', organizations: ['Umbrella'] }],
        ]);
    });

    it('emits once when the filters are reset', async () => {
        const screen = await renderFilter({
            search: 'main',
            organizations: ['ACME'],
        });

        await screen.getByRole('button', { name: 'Reset filters' }).click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([[noFilters]]),
        );
        await new Promise((resolve) => setTimeout(resolve, 400));
        expect(screen.emitted('filter')).toHaveLength(1);
    });

    it('emits only the last text typed', async () => {
        const screen = await renderFilter({ search: '' });
        const input = screen.getByPlaceholder('Filter tickets');

        await input.fill('ma');
        await input.fill('main');

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ ...noFilters, search: 'main' }],
            ]),
        );
    });

    it('follows the search when it is cleared from outside, without emitting it again', async () => {
        const screen = await renderFilter({ search: 'main' });
        const input = screen.getByPlaceholder('Filter tickets');
        await expect.element(input).toHaveValue('main');

        await screen.rerender({ filters: { ...noFilters, search: '' } });
        await expect.element(input).toHaveValue('');

        await input.fill('branch');
        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ ...noFilters, search: 'branch' }],
            ]),
        );
    });

    it('keeps what is typed while its previous search loads', async () => {
        const screen = await renderFilter({ search: '' });
        const input = screen.getByPlaceholder('Filter tickets');
        await input.fill('main');
        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ ...noFilters, search: 'main' }],
            ]),
        );

        await input.fill('main office');
        await screen.rerender({ filters: { ...noFilters, search: 'main' } });

        await expect.element(input).toHaveValue('main office');
    });
});
