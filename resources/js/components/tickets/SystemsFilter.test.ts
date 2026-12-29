import { http } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import SystemsFilter from '@/components/tickets/SystemsFilter.vue';

const acme = { id: 'org_1', name: 'ACME' };
const request = vi.spyOn(http.getClient(), 'request');

function respondWith(values: object, status = 200) {
    request.mockResolvedValue({
        status,
        data: JSON.stringify(values),
        headers: {},
    });
}

function renderFilter(filters = {}) {
    return render(SystemsFilter, {
        props: { filters: { search: '', organizations: [], ...filters } },
    });
}

describe('SystemsFilter', () => {
    beforeEach(() => {
        request.mockReset();
        respondWith([{ ...acme, type: 'reseller' }]);
    });

    it('emits the chosen organization together with the search', async () => {
        const screen = await renderFilter({ search: 'fw' });

        await screen.getByRole('button', { name: 'Assigned company' }).click();
        await expect.element(page.getByText('Reseller')).toBeVisible();
        await page.getByText('ACME').click();

        expect(screen.emitted('filter')).toEqual([
            [{ search: 'fw', organizations: [acme] }],
        ]);
    });

    it('asks for the organizations that match what is typed', async () => {
        const screen = await renderFilter();
        await screen.getByRole('button', { name: 'Assigned company' }).click();
        respondWith([{ id: 'org_2', name: 'Umbrella', type: 'customer' }]);

        await page.getByRole('textbox').last().fill('umb');

        await expect.element(page.getByText('Umbrella')).toBeVisible();
        expect(request.mock.lastCall?.[0].url).toContain(
            '/tickets/systems/organizations?search=umb',
        );
    });

    it('says when the organizations cannot be retrieved', async () => {
        respondWith({}, 500);
        const screen = await renderFilter();

        await screen.getByRole('button', { name: 'Assigned company' }).click();

        await expect
            .element(page.getByText('Cannot retrieve companies'))
            .toBeVisible();
    });

    it('emits once when the filters are reset', async () => {
        const screen = await renderFilter({
            search: 'fw',
            organizations: [acme],
        });

        await screen.getByRole('button', { name: 'Reset filters' }).click();

        await vi.waitFor(() =>
            expect(screen.emitted('filter')).toEqual([
                [{ search: '', organizations: [] }],
            ]),
        );
        await new Promise((resolve) => setTimeout(resolve, 400));
        expect(screen.emitted('filter')).toHaveLength(1);
    });
});
