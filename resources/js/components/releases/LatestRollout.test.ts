import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import LatestRollout, {
    type Rollout,
    type WaitingRelease,
} from '@/components/releases/LatestRollout.vue';

function renderRollout(
    status: Rollout['status'],
    processing = false,
    waiting: WaitingRelease | null = null,
) {
    return render(LatestRollout, {
        props: {
            rollout: {
                repository: 'nethsecurity',
                pulled_at: '2026-12-01T12:00:00.000000Z',
                status,
                percentage: 25,
                steps: [
                    {
                        percentage: 25,
                        reached_at: '2026-12-02T12:00:00.000000Z',
                    },
                    { percentage: 100, reached_at: null },
                ],
            },
            waiting,
            processing,
        },
    });
}

describe('LatestRollout', () => {
    it('shows how far the release got and when it reached each step', async () => {
        await renderRollout('held');

        await expect
            .element(page.getByText('Held', { exact: false }))
            .toBeVisible();
        await expect
            .element(page.getByText('Dec 2', { exact: false }))
            .toBeVisible();
        await expect
            .element(page.getByText('100%', { exact: false }))
            .toBeVisible();
    });

    it('holds a rolling release', async () => {
        const screen = await renderRollout('rolling');

        await page.getByRole('button', { name: 'Hold release' }).click();

        expect(screen.emitted('hold')).toHaveLength(1);
        expect(screen.emitted('resume')).toBeUndefined();
    });

    it('resumes a held release', async () => {
        const screen = await renderRollout('held');

        await page.getByRole('button', { name: 'Resume release' }).click();

        expect(screen.emitted('resume')).toHaveLength(1);
        expect(screen.emitted('hold')).toBeUndefined();
    });

    it.each(['rolling', 'held'] as const)(
        'pushes, rolls back or overrides a %s release',
        async (status) => {
            const screen = await renderRollout(status, false, {
                pulled_at: '2026-12-03T12:00:00.000000Z',
                first_step: 5,
            });

            await page.getByRole('button', { name: 'Push release' }).click();
            expect(screen.emitted('push')).toHaveLength(1);

            await page.getByRole('button', { name: 'Open menu' }).click();
            await page.getByRole('menuitem', { name: 'Roll back' }).click();
            expect(screen.emitted('rollback')).toHaveLength(1);

            await page.getByRole('button', { name: 'Open menu' }).click();
            await page.getByRole('menuitem', { name: 'Override' }).click();
            expect(screen.emitted('override')).toHaveLength(1);
        },
    );

    it('cannot be overridden without a waiting release', async () => {
        await renderRollout('rolling');

        await page.getByRole('button', { name: 'Open menu' }).click();

        await expect
            .element(page.getByRole('menuitem', { name: 'Override' }))
            .toHaveAttribute('aria-disabled', 'true');
    });

    it.each(['complete', 'rolled_back'] as const)(
        'has no actions on a %s release',
        async (status) => {
            await renderRollout(status);

            await expect.element(page.getByText('25%').first()).toBeVisible();
            expect(page.getByRole('button').elements()).toHaveLength(0);
        },
    );

    it('cannot be held twice', async () => {
        await renderRollout('rolling', true);

        await expect
            .element(
                page.getByRole('button', {
                    name: 'Hold release',
                    exact: false,
                }),
            )
            .toBeDisabled();
    });
});
