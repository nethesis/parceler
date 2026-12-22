import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import LatestRollout from '@/components/releases/LatestRollout.vue';

describe('LatestRollout', () => {
    it('shows how far the release got and when it reached each step', async () => {
        await render(LatestRollout, {
            props: {
                rollout: {
                    pulled_at: '2026-12-01T00:00:00',
                    status: 'held',
                    percentage: 25,
                    steps: [
                        { percentage: 25, reached_at: '2026-12-02T02:00:00' },
                        { percentage: 100, reached_at: null },
                    ],
                },
            },
        });

        await expect
            .element(page.getByText('Held', { exact: false }))
            .toBeVisible();
        await expect
            .element(page.getByText('2 Dec', { exact: false }))
            .toBeVisible();
        await expect
            .element(page.getByText('100%', { exact: false }))
            .toBeVisible();
    });
});
