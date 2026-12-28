import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import DeleteUserModal from '@/components/users/DeleteUserModal.vue';

function renderModal(processing = false) {
    return render(DeleteUserModal, {
        props: {
            isShown: true,
            user: {
                id: 1,
                name: 'Alice',
                email: 'alice@example.com',
                is_current: false,
            },
            processing,
        },
    });
}

describe('DeleteUserModal', () => {
    it('names the user and deletes only once confirmed', async () => {
        const screen = await renderModal();
        await expect
            .element(page.getByText('Alice', { exact: false }))
            .toBeVisible();
        expect(screen.emitted('delete')).toBeUndefined();

        await page.getByRole('button', { name: 'Delete' }).click();

        expect(screen.emitted('delete')).toHaveLength(1);
    });

    it('closes without deleting on cancel', async () => {
        const screen = await renderModal();

        await page.getByRole('button', { name: 'Cancel' }).click();

        expect(screen.emitted('close')).toHaveLength(1);
        expect(screen.emitted('delete')).toBeUndefined();
    });

    it('cannot be confirmed twice', async () => {
        await renderModal(true);

        await expect
            .element(page.getByRole('button', { name: 'Delete', exact: false }))
            .toBeDisabled();
    });
});
