import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import DeleteTicketModal from '@/components/tickets/DeleteTicketModal.vue';

function renderModal(processing = false) {
    return render(DeleteTicketModal, {
        props: {
            isShown: true,
            ticket: {
                id: 1,
                system_id: 'NETH-1',
                ticket: 5,
                description: null,
            },
            processing,
        },
    });
}

describe('DeleteTicketModal', () => {
    it('names the system and deletes only once confirmed', async () => {
        const screen = await renderModal();
        await expect
            .element(page.getByText('NETH-1', { exact: false }))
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
