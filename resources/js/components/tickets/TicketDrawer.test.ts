import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import TicketDrawer from '@/components/tickets/TicketDrawer.vue';

const ticket = {
    id: 1,
    system_id: 'NETH-1',
    ticket: 5,
    description: 'Main office',
};

const systemKey = page.getByLabelText('System key');
const ticketNumber = page.getByLabelText('Ticket');
const description = page.getByLabelText('Description', { exact: false });

function renderDrawer(props = {}) {
    return render(TicketDrawer, {
        props: {
            isShown: true,
            ticket: null,
            rolloutPercentage: 25,
            errors: {},
            processing: false,
            ...props,
        },
    });
}

describe('TicketDrawer', () => {
    it('asks for the missing fields, focuses the first one and does not save', async () => {
        const screen = await renderDrawer();

        await page.getByRole('button', { name: 'Create' }).click();

        await expect
            .element(page.getByText('Enter a system key'))
            .toBeVisible();
        await expect
            .element(page.getByText('Enter a number from 0 to 99'))
            .toBeVisible();
        await expect.element(systemKey).toHaveFocus();
        expect(screen.emitted('save')).toBeUndefined();
    });

    it.each(['-1', '100', '1.5', 'first'])(
        'refuses %s as a ticket',
        async (value) => {
            const screen = await renderDrawer();
            await systemKey.fill('NETH-1');
            await ticketNumber.fill(value);

            await page.getByRole('button', { name: 'Create' }).click();

            await expect
                .element(page.getByText('Enter a number from 0 to 99'))
                .toBeVisible();
            await expect.element(ticketNumber).toHaveFocus();
            expect(screen.emitted('save')).toBeUndefined();
        },
    );

    it.each(['0', '99'])('saves a new ticket %s', async (value) => {
        const screen = await renderDrawer();
        await systemKey.fill('NETH-1');
        await ticketNumber.fill(value);

        await page.getByRole('button', { name: 'Create' }).click();

        expect(screen.emitted('save')).toEqual([
            [{ system_id: 'NETH-1', ticket: value, description: '' }],
        ]);
    });

    it('edits everything but the system key', async () => {
        const screen = await renderDrawer({ ticket });
        await expect.element(systemKey).toHaveValue('NETH-1');
        await expect.element(systemKey).toBeDisabled();
        await expect.element(ticketNumber).toHaveValue('5');
        await expect.element(description).toHaveValue('Main office');

        await ticketNumber.fill('42');
        await description.fill('');
        await page.getByRole('button', { name: 'Save' }).click();

        expect(screen.emitted('save')).toEqual([
            [{ system_id: 'NETH-1', ticket: '42', description: '' }],
        ]);
    });

    it('creates a ticket for a given system key', async () => {
        const screen = await renderDrawer({ initialSystemKey: 'NETH-2' });
        await expect.element(systemKey).toHaveValue('NETH-2');

        await ticketNumber.fill('0');
        await page.getByRole('button', { name: 'Create' }).click();

        expect(screen.emitted('save')).toEqual([
            [{ system_id: 'NETH-2', ticket: '0', description: '' }],
        ]);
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

    it('shows what the server refused and focuses it once saving ends', async () => {
        const screen = await renderDrawer({ processing: true });
        await expect.element(systemKey).toBeDisabled();

        await screen.rerender({
            processing: false,
            errors: { system_id: 'This system key already has a ticket' },
        });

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
