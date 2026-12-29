import { describe, expect, it, vi } from 'vite-plus/test';
import { page, userEvent } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import DateTime from '@/components/common/DateTime.vue';

describe('DateTime', () => {
    it.each([
        ['hover', () => userEvent.hover(page.getByRole('time'))],
        ['keyboard focus', () => userEvent.tab()],
    ])('shows the date in UTC on %s', async (_, act) => {
        await render(DateTime, {
            props: { date: '2026-12-01T23:00:00.000000Z' },
        });

        await act();

        await expect
            .element(page.getByText('Dec 1, 2026, 11:00 PM UTC'))
            .toBeVisible();
    });

    it.each([
        ['it-IT', '1 dic 2026, 23:00 UTC'],
        ['en-GB', '1 Dec 2026, 23:00 UTC'],
    ])('follows the browser language, %s', async (language, text) => {
        vi.spyOn(navigator, 'language', 'get').mockReturnValue(language);
        await render(DateTime, {
            props: { date: '2026-12-01T23:00:00.000000Z' },
        });

        await userEvent.hover(page.getByRole('time'));

        await expect.element(page.getByText(text)).toBeVisible();
        vi.restoreAllMocks();
    });
});
