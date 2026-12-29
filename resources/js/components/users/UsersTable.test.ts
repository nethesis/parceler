import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import UsersTable from '@/components/users/UsersTable.vue';

const alice = {
    id: 1,
    name: 'Alice',
    email: 'alice@example.com',
    is_current: true,
};
const bob = {
    id: 2,
    name: 'Bob',
    email: 'bob@example.com',
    is_current: false,
};

async function renderTable(props = {}) {
    return render(UsersTable, {
        props: {
            users: [alice, bob],
            total: 2,
            currentPage: 1,
            pageSize: 10,
            ...props,
        },
    });
}

describe('UsersTable', () => {
    it.each([
        ['Edit', 'edit'],
        ['Create password link', 'createPasswordLink'],
        ['Delete', 'delete'],
    ])('emits the user of the row on %s', async (item, event) => {
        const screen = await renderTable();

        await screen
            .getByRole('row', { name: 'Bob', exact: false })
            .getByRole('button', { name: 'Open menu' })
            .first()
            .click();
        await page.getByRole('menuitem', { name: item }).click();

        expect(screen.emitted(event)).toEqual([[bob]]);
    });

    it('marks the signed in user, who cannot be deleted', async () => {
        const screen = await renderTable();

        await screen
            .getByRole('row', { name: 'Alice (you)', exact: false })
            .getByRole('button', { name: 'Open menu' })
            .first()
            .click();

        await expect
            .element(page.getByRole('menuitem', { name: 'Delete' }))
            .toBeDisabled();
    });

    it('emits the chosen page and page size', async () => {
        const screen = await renderTable({ total: 12 });
        expect(screen.emitted('selectPageSize')).toBeUndefined();

        await screen.getByRole('button', { name: 'Go to next page' }).click();
        expect(screen.emitted('selectPage')).toEqual([[2]]);

        await screen.getByRole('button', { name: '10', exact: false }).click();
        await page.getByRole('option', { name: '25' }).click();
        expect(screen.emitted('selectPageSize')).toEqual([[25]]);
    });
});
