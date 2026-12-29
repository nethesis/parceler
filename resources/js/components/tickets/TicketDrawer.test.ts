import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import TicketDrawer from '@/components/tickets/TicketDrawer.vue';

const ticket = {
    id: 1,
    system_id: 'NETH-1',
    fqdn: null,
    organization: null,
    ticket: 5,
    description: 'Main office',
};

const systemKey = page.getByLabelText('System key');
const ticketNumber = page.getByLabelText('Ticket');
const description = page.getByLabelText('Description', { exact: false });

const post = vi.spyOn(router, 'post');
const put = vi.spyOn(router, 'put');

function renderDrawer(props = {}) {
    return render(TicketDrawer, {
        props: {
            isShown: true,
            ticket: null,
            rolloutPercentage: 25,
            ...props,
        },
    });
}

describe('TicketDrawer', () => {
    beforeEach(() => {
        post.mockReset().mockImplementation(() => {});
        put.mockReset().mockImplementation(() => {});
    });

    it('asks for the missing fields, focuses the first one and does not save', async () => {
        await renderDrawer();

        await page.getByRole('button', { name: 'Create' }).click();

        await expect
            .element(page.getByText('Enter a system key'))
            .toBeVisible();
        await expect
            .element(page.getByText('Enter a number from 0 to 99'))
            .toBeVisible();
        await expect.element(systemKey).toHaveFocus();
        expect(post).not.toHaveBeenCalled();
    });

    it.each(['-1', '100', '1.5', 'first'])(
        'refuses %s as a ticket',
        async (value) => {
            await renderDrawer();
            await systemKey.fill('NETH-1');
            await ticketNumber.fill(value);

            await page.getByRole('button', { name: 'Create' }).click();

            await expect
                .element(page.getByText('Enter a number from 0 to 99'))
                .toBeVisible();
            await expect.element(ticketNumber).toHaveFocus();
            expect(post).not.toHaveBeenCalled();
        },
    );

    it.each(['0', '99'])('saves a new ticket %s', async (value) => {
        post.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderDrawer();
        await systemKey.fill('NETH-1');
        await ticketNumber.fill(value);

        await page.getByRole('button', { name: 'Create' }).click();

        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/tickets',
            { system_id: 'NETH-1', ticket: value, description: '' },
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('says that ticket 0 means early access', async () => {
        await renderDrawer();
        const earlyAccess = page.getByText('Early access');
        await ticketNumber.fill('1');
        await expect.element(earlyAccess).not.toBeInTheDocument();

        await ticketNumber.fill('0');

        await expect.element(earlyAccess).toBeVisible();
    });

    it('edits everything but the system key', async () => {
        put.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderDrawer({ ticket });
        await expect.element(systemKey).toHaveValue('NETH-1');
        await expect.element(systemKey).toBeDisabled();
        await expect.element(ticketNumber).toHaveValue('5');
        await expect.element(description).toHaveValue('Main office');

        await ticketNumber.fill('42');
        await description.fill('');
        await page.getByRole('button', { name: 'Save' }).click();

        expect(put).toHaveBeenCalledExactlyOnceWith(
            '/tickets/1',
            { system_id: 'NETH-1', ticket: '42', description: '' },
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('creates a ticket for a given system key', async () => {
        await renderDrawer({ initialSystemKey: 'NETH-2' });
        await expect.element(systemKey).toHaveValue('NETH-2');

        await ticketNumber.fill('0');
        await page.getByRole('button', { name: 'Create' }).click();

        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/tickets',
            { system_id: 'NETH-2', ticket: '0', description: '' },
            expect.anything(),
        );
    });

    it('forgets what was typed when it is opened again', async () => {
        const screen = await renderDrawer();
        await systemKey.fill('NETH-2');
        await page.getByRole('button', { name: 'Create' }).click();

        await screen.rerender({ isShown: false });
        await screen.rerender({ isShown: true });

        await expect.element(systemKey).toHaveValue('');
        await expect
            .element(page.getByText('Enter a number from 0 to 99'))
            .not.toBeInTheDocument();
    });

    it('stays open while saving, then focuses what the server refused', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onStart?.({} as never);
        });
        const screen = await renderDrawer();
        await systemKey.fill('NETH-1');
        await ticketNumber.fill('5');
        await page.getByRole('button', { name: 'Create' }).click();
        await expect.element(systemKey).toBeDisabled();

        await page.getByRole('button', { name: 'Close' }).click();
        expect(screen.emitted('close')).toBeUndefined();

        const options = post.mock.calls[0]?.[2];
        options?.onError?.({
            system_id: 'This system key already has a ticket',
        });
        options?.onFinish?.({} as never);

        await expect
            .element(page.getByText('This system key already has a ticket'))
            .toBeVisible();
        await expect.element(systemKey).toHaveFocus();
    });

    it.each([
        [25, 'Current rollout: 25%'],
        [null, 'No rollout in progress'],
    ])('shows a rollout of %s as "%s"', async (rolloutPercentage, title) => {
        await renderDrawer({ rolloutPercentage });

        await expect.element(page.getByText(title)).toBeVisible();
    });
});
