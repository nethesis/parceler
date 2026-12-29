import { describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import AuditLogFilter from '@/components/audit-log/AuditLogFilter.vue';

const noFilters = { search: '', types: [], users: [], from: null, to: null };

function renderFilter(filters = {}) {
    return render(AuditLogFilter, {
        props: {
            users: [
                { id: '1', name: 'Alice' },
                { id: '2', name: 'Bob' },
            ],
            filters: { ...noFilters, ...filters },
        },
    });
}

describe('AuditLogFilter', () => {
    it('emits the chosen user together with the other filters', async () => {
        await page.viewport(1024, 768);
        const screen = await renderFilter({
            search: 'main',
            types: ['tickets'],
        });

        await screen.getByRole('button', { name: 'User' }).click();
        await page.getByText('Bob').click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [
                    {
                        ...noFilters,
                        search: 'main',
                        types: ['tickets'],
                        users: ['2'],
                    },
                ],
            ]),
        );
    });

    it('emits what no user did as automatic', async () => {
        await page.viewport(1024, 768);
        const screen = await renderFilter();

        await screen.getByRole('button', { name: 'User' }).click();
        await page.getByText('Automatic').click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ ...noFilters, users: ['automatic'] }],
            ]),
        );
    });

    it('emits the chosen days', async () => {
        await page.viewport(1024, 768);
        vi.setSystemTime(new Date(2026, 11, 29, 12));
        try {
            const screen = await renderFilter();

            await screen.getByRole('button', { name: 'Date' }).click();
            await page.getByRole('button', { name: 'Last 7 days' }).click();

            await vi.waitFor(() =>
                expect(screen.emitted('filter')).toEqual([
                    [{ ...noFilters, from: '2026-12-23', to: '2026-12-29' }],
                ]),
            );
        } finally {
            vi.useRealTimers();
        }
    });

    it('emits once when the filters are reset', async () => {
        const screen = await renderFilter({
            search: 'main',
            types: ['tickets'],
            users: ['1'],
            from: '2026-12-01',
            to: '2026-12-02',
        });

        await screen.getByRole('button', { name: 'Reset filters' }).click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([[noFilters]]),
        );
        await new Promise((resolve) => setTimeout(resolve, 400));
        expect(screen.emitted('filter')).toHaveLength(1);
    });

    it('emits only the last text typed', async () => {
        const screen = await renderFilter();
        const input = screen.getByPlaceholder('Filter events');

        await input.fill('ma');
        await input.fill('main');

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ ...noFilters, search: 'main' }],
            ]),
        );
    });

    it('follows the filters reset from outside, without emitting them again', async () => {
        const screen = await renderFilter({ users: ['1'] });

        await screen.rerender({ filters: noFilters });

        await expect
            .element(screen.getByRole('button', { name: 'Reset filters' }))
            .toBeDisabled();
        expect(screen.emitted('filter')).toBeUndefined();
    });
});
