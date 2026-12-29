import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import TopBar from '@/components/shell/TopBar.vue';

describe('TopBar', () => {
    it('emits openAccount', async () => {
        const screen = await render(TopBar, {
            props: { name: 'Admin', email: 'admin@example.com' },
        });

        await screen.getByRole('button', { name: 'Open account menu' }).click();
        await page.getByRole('menuitem', { name: 'Account' }).click();

        expect(screen.emitted('openAccount')).toHaveLength(1);
    });

    it('shows the account in the menu and emits signOut', async () => {
        const screen = await render(TopBar, {
            props: { name: 'Admin', email: 'admin@example.com' },
        });

        await screen.getByRole('button', { name: 'Open account menu' }).click();

        // The menu is teleported to the body, outside the rendered component
        await expect.element(page.getByText('admin@example.com')).toBeVisible();
        await page.getByRole('menuitem', { name: 'Sign out' }).click();

        expect(screen.emitted('signOut')).toHaveLength(1);
    });
});
