import { describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import SnapshotFilesFilter from '@/components/snapshots/SnapshotFilesFilter.vue';

const noFilters = { search: '', versions: [], changes: [] };

function renderFilter(filters = {}) {
    return render(SnapshotFilesFilter, {
        props: {
            versions: ['8.9.0', '8.8.1'],
            filters: { ...noFilters, ...filters },
        },
    });
}

describe('SnapshotFilesFilter', () => {
    it('emits the chosen version together with the other filters', async () => {
        const screen = await renderFilter({
            search: 'apk',
            changes: ['added'],
        });

        await screen.getByRole('button', { name: 'Version' }).click();
        await page.getByText('8.8.1').click();

        expect(screen.emitted('filter')).toEqual([
            [{ search: 'apk', versions: ['8.8.1'], changes: ['added'] }],
        ]);
    });

    it('emits once when the filters are reset', async () => {
        const screen = await renderFilter({
            search: 'apk',
            versions: ['8.9.0'],
            changes: ['added'],
        });

        await screen.getByRole('button', { name: 'Reset filters' }).click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([[noFilters]]),
        );
        await new Promise((resolve) => setTimeout(resolve, 400));
        expect(screen.emitted('filter')).toHaveLength(1);
    });

    it('follows the filters reset from outside, without emitting them again', async () => {
        const screen = await renderFilter({ search: 'apk' });
        const input = screen.getByPlaceholder('Filter files');
        await expect.element(input).toHaveValue('apk');

        await screen.rerender({ filters: noFilters });

        await expect.element(input).toHaveValue('');
        await new Promise((resolve) => setTimeout(resolve, 400));
        expect(screen.emitted('filter')).toBeUndefined();
    });

    it('keeps what is typed while its previous search loads', async () => {
        const screen = await renderFilter();
        const input = screen.getByPlaceholder('Filter files');
        await input.fill('kmod');
        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toHaveLength(1),
        );

        await input.fill('kmod-mii');
        await screen.rerender({ filters: { ...noFilters, search: 'kmod' } });

        await expect.element(input).toHaveValue('kmod-mii');
    });
});
