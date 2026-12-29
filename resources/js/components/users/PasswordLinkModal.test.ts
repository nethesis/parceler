import { describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import PasswordLinkModal from '@/components/users/PasswordLinkModal.vue';

const url = 'https://example.com/set-password/token?email=alice%40example.com';

function renderModal() {
    return render(PasswordLinkModal, {
        props: {
            isShown: true,
            link: {
                name: 'Alice',
                url,
                expires_at: '2026-12-29T10:00:00.000000Z',
            },
        },
    });
}

describe('PasswordLinkModal', () => {
    it('shows the link and who to send it to', async () => {
        await renderModal();

        await expect
            .element(
                page.getByText('Send this link to Alice', { exact: false }),
            )
            .toBeVisible();
        await expect
            .element(page.getByLabelText('Password link').last())
            .toHaveValue(url);
    });

    it('copies the link', async () => {
        const writeText = vi
            .spyOn(navigator.clipboard, 'writeText')
            .mockResolvedValue();
        await renderModal();

        await page.getByRole('button', { name: 'Copy link' }).click();

        await expect
            .element(page.getByRole('button', { name: 'Link copied' }))
            .toBeVisible();
        expect(writeText).toHaveBeenCalledWith(url);
    });
});
