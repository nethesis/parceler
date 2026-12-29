import { http } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import SystemLookupDrawer, {
    type SystemLookupResult,
} from '@/components/tickets/SystemLookupDrawer.vue';

const ticket = {
    id: 1,
    system_id: 'NETH-1',
    fqdn: null,
    organization: null,
    ticket: 5,
    description: null,
};
const result: SystemLookupResult = {
    system_key: 'NETH-1',
    ticket: 5,
    ticket_override: null,
    release: 'rolling',
    snapshot: { id: 7, pulled_at: '2026-12-28T00:00:00.000000Z' },
};

const systemKey = page.getByRole('textbox', { name: 'System key' });
const lookUpButton = page.getByRole('button', { name: 'Look up' });

const request = vi.spyOn(http.getClient(), 'request');

function respondWith(values: object, status = 200) {
    request.mockResolvedValue({
        status,
        data: JSON.stringify(values),
        headers: {},
    });
}

async function lookUp(values = {}) {
    respondWith({ ...result, ...values });
    const screen = await render(SystemLookupDrawer, {
        props: { isShown: true, system: null },
    });
    await systemKey.fill(' NETH-1 ');
    await lookUpButton.click();
    return screen;
}

describe('SystemLookupDrawer', () => {
    beforeEach(() => {
        request.mockReset();
    });

    it('looks up the typed system key and passes it on', async () => {
        const screen = await lookUp();

        await expect.element(page.getByRole('status')).toBeVisible();
        expect(request.mock.calls[0]?.[0].url).toContain(
            '/tickets/lookup?system=NETH-1',
        );
        expect(screen.emitted('update:system')).toEqual([['NETH-1']]);
    });

    it('looks up the given system right away', async () => {
        respondWith(result);

        await render(SystemLookupDrawer, {
            props: { isShown: true, system: 'NETH-1' },
        });

        await expect.element(systemKey).toHaveValue('NETH-1');
        await expect.element(systemKey).toHaveFocus();
        await expect.element(page.getByRole('status')).toBeVisible();
    });

    it('asks for a missing system key', async () => {
        await render(SystemLookupDrawer, {
            props: { isShown: true, system: null },
        });

        await lookUpButton.click();

        await expect
            .element(page.getByText('Enter a system key'))
            .toBeVisible();
        expect(request).not.toHaveBeenCalled();
    });

    it.each([
        [{ ticket_override: ticket }, '5, fixed'],
        [{}, '5, picked for the current rollout'],
        [{ ticket: null }, 'Picked when the next rollout starts'],
        [{ release: 'complete' }, 'Complete release'],
        [{ release: null, snapshot: null }, 'No release yet'],
    ])('shows %o as "%s"', async (values, text) => {
        await lookUp(values);

        await expect.element(page.getByText(text)).toBeVisible();
    });

    it('says when the lookup fails', async () => {
        respondWith({}, 500);
        await render(SystemLookupDrawer, {
            props: { isShown: true, system: null },
        });
        await systemKey.fill('NETH-1');

        await lookUpButton.click();

        await expect
            .element(page.getByText('Cannot look up system'))
            .toBeVisible();
    });

    it.each([
        [{}, 'Create fixed ticket', 'createTicket', 'NETH-1'],
        [{ ticket_override: ticket }, 'Edit ticket', 'editTicket', ticket],
    ])(
        'with %o, "%s" emits once it is gone',
        async (values, name, event, payload) => {
            const screen = await lookUp(values);

            await page.getByRole('button', { name }).click();
            expect(screen.emitted(event)).toBeUndefined();

            await expect.element(systemKey).not.toBeInTheDocument();
            expect(screen.emitted(event)).toEqual([[payload]]);
        },
    );

    it('starts empty when it opens again', async () => {
        const screen = await lookUp();
        await expect.element(page.getByRole('status')).toBeVisible();

        await page.getByRole('button', { name: 'Close' }).click();
        await expect.element(systemKey).not.toBeInTheDocument();
        await screen.rerender({ isShown: false });
        await screen.rerender({ isShown: true });

        await expect.element(systemKey).toHaveValue('');
        await expect.element(page.getByRole('status')).not.toBeInTheDocument();
    });
});
