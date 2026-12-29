import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import type {
    Rollout,
    WaitingRelease,
} from '@/components/releases/LatestRollout.vue';
import OverrideReleaseModal from '@/components/releases/OverrideReleaseModal.vue';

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

const waiting: WaitingRelease = {
    pulled_at: '2026-12-03T12:00:00.000000Z',
    first_step: 5,
};

function renderModal(
    waitingRelease: WaitingRelease | null = waiting,
    status: Rollout['status'] = 'rolling',
) {
    return render(OverrideReleaseModal, {
        props: {
            isShown: true,
            rollout: { ...rollout, status },
            waiting: waitingRelease,
        },
    });
}

describe('OverrideReleaseModal', () => {
    beforeEach(() => {
        post.mockReset().mockImplementation(() => {});
    });

    it('says what happens, asks before doing it and closes', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderModal();
        await expect
            .element(
                page.getByText('restart the rollout from 5%', {
                    exact: false,
                }),
            )
            .toBeVisible();
        expect(post).not.toHaveBeenCalled();

        await page.getByRole('button', { name: 'Override' }).click();

        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/releases/nethsecurity/override',
            {},
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('says that a held release starts rolling again', async () => {
        await renderModal(waiting, 'held');

        await expect
            .element(
                page.getByText('the new one will start rolling right away', {
                    exact: false,
                }),
            )
            .toBeVisible();
    });
});
