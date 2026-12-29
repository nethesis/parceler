import { describe, expect, it } from 'vite-plus/test';
import { render } from 'vitest-browser-vue';

import SystemsTable from '@/components/tickets/SystemsTable.vue';

function system(number: number, ticket: number | null = null) {
    return {
        system_key: `NETH-${number}`,
        name: 'firewall',
        fqdn: `fw-${number}.example.com` as string | null,
        organization: 'ACME',
        version: '8.7.1',
        ticket,
    };
}

function renderTable(props = {}) {
    return render(SystemsTable, {
        props: {
            systems: [system(1), system(2), system(3, 0)],
            selected: [],
            total: 12,
            currentPage: 1,
            pageSize: 10,
            ...props,
        },
    });
}

describe('SystemsTable', () => {
    it('adds a system to the ones selected on other pages', async () => {
        const screen = await renderTable({ selected: [system(9)] });

        await screen
            .getByRole('checkbox', { name: 'fw-2.example.com' })
            .click();

        expect(screen.emitted('update:selected')).toEqual([
            [[system(9), system(2)]],
        ]);
    });

    it('takes out only the system that is unticked', async () => {
        const screen = await renderTable({ selected: [system(9), system(1)] });
        const checkbox = screen.getByRole('checkbox', {
            name: 'fw-1.example.com',
        });
        await expect.element(checkbox).toBeChecked();

        await checkbox.click();

        expect(screen.emitted('update:selected')).toEqual([[[system(9)]]]);
    });

    it('does not let select a system that already has a ticket', async () => {
        const screen = await renderTable();

        await expect
            .element(screen.getByRole('checkbox', { name: 'fw-3.example.com' }))
            .toBeDisabled();
        await expect
            .element(screen.getByRole('checkbox', { name: 'fw-1.example.com' }))
            .toBeEnabled();
    });

    it('shows the name of a system without an FQDN', async () => {
        const screen = await renderTable({
            systems: [{ ...system(1), fqdn: null }],
        });

        await expect
            .element(screen.getByRole('checkbox', { name: 'firewall' }))
            .toBeVisible();
    });

    it('emits the chosen page', async () => {
        const screen = await renderTable();
        expect(screen.emitted('selectPageSize')).toBeUndefined();

        await screen.getByRole('button', { name: 'Go to next page' }).click();

        expect(screen.emitted('selectPage')).toEqual([[2]]);
    });
});
