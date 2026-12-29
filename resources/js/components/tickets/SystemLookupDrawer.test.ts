import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import SystemLookupDrawer, {
    type SystemLookupResult,
} from '@/components/tickets/SystemLookupDrawer.vue';

const ticket = { id: 1, system_id: 'NETH-1', ticket: 5, description: null };
const result: SystemLookupResult = {
    system_key: 'NETH-1',
    ticket: 5,
    ticket_override: null,
    release: 'rolling',
    snapshot: { id: 7, pulled_at: '2026-12-28T00:00:00.000000Z' },
};

const systemKey = page.getByRole('textbox', { name: 'System key' });

function renderLookup(props = {}) {
    return render(SystemLookupDrawer, {
        props: {
            isShown: true,
            result: null as SystemLookupResult | null,
            processing: false,
            ...props,
        },
    });
}

describe('SystemLookupDrawer', () => {
    it('looks up the typed system key', async () => {
        const screen = await renderLookup();
        await systemKey.fill(' NETH-1 ');

        await page.getByRole('button', { name: 'Look up' }).click();

        expect(screen.emitted('lookUp')).toEqual([['NETH-1']]);
    });

    it('asks for a missing system key', async () => {
        const screen = await renderLookup();

        await page.getByRole('button', { name: 'Look up' }).click();

        await expect
            .element(page.getByText('Enter a system key'))
            .toBeVisible();
        expect(screen.emitted('lookUp')).toBeUndefined();
    });

    it.each([
        [{ ticket_override: ticket }, '5, fixed'],
        [{}, '5, picked for the current rollout'],
        [{ ticket: null }, 'Picked when the next rollout starts'],
        [{ release: 'complete' }, 'Complete release'],
        [{ release: null, snapshot: null }, 'No release yet'],
    ])('shows %o as "%s"', async (values, text) => {
        await renderLookup({ result: { ...result, ...values } });

        await expect.element(systemKey).toHaveValue('NETH-1');
        await expect.element(page.getByText(text)).toBeVisible();
    });

    it('creates or edits the ticket of the result', async () => {
        const screen = await renderLookup({ result });
        await page.getByRole('button', { name: 'Create fixed ticket' }).click();
        expect(screen.emitted('createTicket')).toEqual([['NETH-1']]);

        await screen.rerender({
            result: { ...result, ticket_override: ticket },
        });
        await page.getByRole('button', { name: 'Edit ticket' }).click();
        expect(screen.emitted('editTicket')).toEqual([[ticket]]);
    });

    it('forgets a key without a result when it opens again', async () => {
        const screen = await renderLookup();
        await systemKey.fill('NETH-9');

        await screen.rerender({ isShown: false });
        await expect.element(systemKey).not.toBeInTheDocument();
        await screen.rerender({ isShown: true });

        await expect.element(systemKey).toHaveValue('');
    });

    it('emits close', async () => {
        const screen = await renderLookup();

        await page.getByRole('button', { name: 'Close' }).click();

        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('emits closed once it is gone', async () => {
        const screen = await renderLookup();

        await screen.rerender({ isShown: false });
        expect(screen.emitted('closed')).toBeUndefined();

        await expect.element(systemKey).not.toBeInTheDocument();
        expect(screen.emitted('closed')).toHaveLength(1);
    });
});
