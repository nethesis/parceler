import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import DeleteUserModal from '@/components/users/DeleteUserModal.vue';

const deleteRequest = vi.spyOn(router, 'delete');

function renderModal() {
    return render(DeleteUserModal, {
        props: {
            isShown: true,
            user: {
                id: 1,
                name: 'Alice',
                email: 'alice@example.com',
                is_current: false,
            },
        },
    });
}

describe('DeleteUserModal', () => {
    beforeEach(() => {
        deleteRequest.mockReset().mockImplementation(() => {});
    });

    it('names the user, deletes only once confirmed and closes', async () => {
        deleteRequest.mockImplementation((_url, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderModal();
        await expect
            .element(page.getByText('Alice', { exact: false }))
            .toBeVisible();
        expect(deleteRequest).not.toHaveBeenCalled();

        await page.getByRole('button', { name: 'Delete' }).click();

        expect(deleteRequest).toHaveBeenCalledExactlyOnceWith(
            '/users/1',
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('closes without deleting on cancel', async () => {
        const screen = await renderModal();

        await page.getByRole('button', { name: 'Cancel' }).click();

        expect(screen.emitted('close')).toHaveLength(1);
        expect(deleteRequest).not.toHaveBeenCalled();
    });

    it('cannot be confirmed twice or closed while deleting', async () => {
        deleteRequest.mockImplementation((_url, options) => {
            options?.onStart?.({} as never);
        });
        const screen = await renderModal();

        await page.getByRole('button', { name: 'Delete' }).click();

        await expect
            .element(page.getByRole('button', { name: 'Delete', exact: false }))
            .toBeDisabled();
        await page.getByRole('button', { name: 'Cancel' }).click();
        expect(screen.emitted('close')).toBeUndefined();
    });
});
