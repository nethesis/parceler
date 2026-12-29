import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import TicketsTable from '@/components/tickets/TicketsTable.vue';

function renderTable(rolloutPercentage: number | null, props = {}) {
    return render(TicketsTable, {
        props: {
            tickets: [
                {
                    id: 1,
                    system_id: 'NETH-1',
                    fqdn: null,
                    organization: null,
                    ticket: 24,
                    description: null,
                },
                {
                    id: 2,
                    system_id: 'NETH-2',
                    fqdn: 'fw.example.com',
                    organization: 'ACME',
                    ticket: 25,
                    description: null,
                },
            ],
            total: 2,
            currentPage: 1,
            pageSize: 10,
            rolloutPercentage,
            ...props,
        },
    });
}

describe('TicketsTable', () => {
    it('shows the systems with a ticket lower than the rollout percentage as reached', async () => {
        const screen = await renderTable(25);

        await expect
            .element(
                screen
                    .getByRole('row', { name: 'NETH-1', exact: false })
                    .getByText('Reached'),
            )
            .toBeVisible();
        await expect
            .element(
                screen
                    .getByRole('row', { name: 'NETH-2', exact: false })
                    .getByText('Not reached'),
            )
            .toBeVisible();
    });

    it('shows the FQDN and the company of the systems added from My', async () => {
        const screen = await renderTable(25);

        const row = screen.getByRole('row', { name: 'NETH-2', exact: false });
        await expect
            .element(row.getByText('fw.example.com', { exact: false }))
            .toBeVisible();
        await expect
            .element(row.getByText('ACME', { exact: false }))
            .toBeVisible();
    });

    it('shows no system as reached or not without a rollout', async () => {
        const screen = await renderTable(null);

        await expect
            .element(screen.getByText('NETH-1', { exact: false }))
            .toBeVisible();
        await expect
            .element(screen.getByText('reached', { exact: false }))
            .not.toBeInTheDocument();
    });

    it.each([
        ['Edit', 'edit'],
        ['Delete', 'delete'],
    ])('emits the ticket of the row on %s', async (item, event) => {
        const screen = await renderTable(25);

        await screen
            .getByRole('row', { name: 'NETH-2', exact: false })
            .getByRole('button', { name: 'Open menu' })
            .first()
            .click();
        await page.getByRole('menuitem', { name: item }).click();

        expect(screen.emitted(event)).toEqual([
            [
                {
                    id: 2,
                    system_id: 'NETH-2',
                    fqdn: 'fw.example.com',
                    organization: 'ACME',
                    ticket: 25,
                    description: null,
                },
            ],
        ]);
    });

    it('emits the chosen page and page size', async () => {
        const screen = await renderTable(25, { total: 12 });
        expect(screen.emitted('selectPageSize')).toBeUndefined();

        await screen.getByRole('button', { name: 'Go to next page' }).click();
        expect(screen.emitted('selectPage')).toEqual([[2]]);

        await screen.getByRole('button', { name: '10', exact: false }).click();
        await page.getByRole('option', { name: '25' }).click();
        expect(screen.emitted('selectPageSize')).toEqual([[25]]);
    });
});
