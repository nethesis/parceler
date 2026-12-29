import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import type { Rollout } from '@/components/releases/LatestRollout.vue';
import PushReleaseModal from '@/components/releases/PushReleaseModal.vue';

const post = vi.spyOn(router, 'post');

const rollout: Rollout = {
    repository: 'nethsecurity',
    pulled_at: '2026-12-01T12:00:00.000000Z',
    status: 'rolling',
    percentage: 25,
    steps: [
        { percentage: 25, reached_at: '2026-12-02T12:00:00.000000Z' },
        { percentage: 50, reached_at: null },
        { percentage: 100, reached_at: null },
    ],
};

const percentage = page.getByLabelText('Percentage');
const pushButton = page.getByRole('button', { name: 'Push' });

function renderModal(status: Rollout['status'] = 'rolling') {
    return render(PushReleaseModal, {
        props: { isShown: true, rollout: { ...rollout, status } },
    });
}

describe('PushReleaseModal', () => {
    beforeEach(() => {
        post.mockReset().mockImplementation(() => {});
    });

    it('starts from the next step, pushes and closes', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderModal();
        await expect.element(percentage).toHaveValue('50');

        await pushButton.click();

        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/releases/nethsecurity/push',
            { percentage: '50' },
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('focuses the percentage when it opens', async () => {
        const screen = await render(PushReleaseModal, {
            props: { isShown: false, rollout },
        });

        await screen.rerender({ isShown: true });

        await expect.element(percentage).toHaveFocus();
    });

    it.each(['', '25', '101', '30.5', 'half'])(
        'refuses "%s" as a percentage',
        async (value) => {
            await renderModal();
            await percentage.fill(value);

            await pushButton.click();

            await expect
                .element(page.getByText('Enter a number from 26 to 100'))
                .toBeVisible();
            await expect.element(percentage).toHaveFocus();
            expect(post).not.toHaveBeenCalled();
        },
    );

    it('says that a held release stays held, unless it completes', async () => {
        await renderModal('held');
        const staysHeld = page.getByText('Release still held');
        await expect.element(staysHeld).toBeVisible();

        await percentage.fill('100');

        await expect
            .element(
                page.getByText('can no longer be rolled back', {
                    exact: false,
                }),
            )
            .toBeVisible();
        await expect.element(staysHeld).not.toBeInTheDocument();
    });
});
