import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import CreateTicketsDrawer from '@/components/tickets/CreateTicketsDrawer.vue';

const systems = [
    {
        system_key: 'NETH-1',
        name: 'firewall',
        fqdn: 'fw.example.com',
        organization: 'ACME',
        version: '8.7.1',
        ticket: null,
    },
];

const ticketNumber = page.getByLabelText('Ticket', { exact: true });
const create = page.getByRole('button', { name: 'Create' });
const post = vi.spyOn(router, 'post');

function renderDrawer() {
    return render(CreateTicketsDrawer, {
        props: { isShown: true, systems, rolloutPercentage: 25 },
    });
}

describe('CreateTicketsDrawer', () => {
    beforeEach(() => {
        post.mockReset().mockImplementation(() => {});
    });

    it('refuses a wrong ticket and does not save', async () => {
        await renderDrawer();
        await ticketNumber.fill('100');

        await create.click();

        await expect
            .element(page.getByText('Enter a number from 0 to 99'))
            .toBeVisible();
        await expect.element(ticketNumber).toHaveFocus();
        expect(post).not.toHaveBeenCalled();
    });

    it('saves the ticket for the systems and closes', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderDrawer();
        await expect.element(page.getByText('fw.example.com')).toBeVisible();
        await ticketNumber.fill('0');

        await create.click();

        expect(post).toHaveBeenCalledWith(
            '/tickets/systems',
            { ticket: '0', description: '', systems },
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

    it('stays open and says which system could not be saved', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onError?.({
                'systems.0.system_key': 'System NETH-1 already has a ticket',
            });
        });
        const screen = await renderDrawer();
        await ticketNumber.fill('5');

        await create.click();

        await expect
            .element(page.getByText('System NETH-1 already has a ticket'))
            .toBeVisible();
        expect(screen.emitted('close')).toBeUndefined();
    });
});
