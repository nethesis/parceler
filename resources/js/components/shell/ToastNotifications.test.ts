import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import ToastNotifications, {
    type Toast,
} from '@/components/shell/ToastNotifications.vue';

const created: Toast = {
    kind: 'success',
    title: 'tickets.ticket_created',
    description: 'tickets.ticket_created_description',
    params: { systemKey: 'NETH-1' },
};
const cannotHold: Toast = {
    kind: 'error',
    title: 'releases.cannot_hold_release',
    description: 'releases.cannot_hold_release_description',
};

function flash(toast?: Toast) {
    document.dispatchEvent(
        new CustomEvent('inertia:flash', { detail: { flash: { toast } } }),
    );
    vi.advanceTimersByTime(0);
}

describe('ToastNotifications', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('shows the flashed toasts, newest first', async () => {
        await render(ToastNotifications);

        flash(created);
        flash(cannotHold);

        await expect
            .element(page.getByText('system NETH-1', { exact: false }))
            .toBeVisible();
        expect(page.getByRole('status').element().textContent).toMatch(
            /Cannot hold release.*Ticket created/s,
        );
    });

    it('ignores flash data without a toast', async () => {
        await render(ToastNotifications);

        flash();

        expect(page.getByRole('button').elements()).toHaveLength(0);
    });

    it('closes a success after 5 seconds and an error after 10', async () => {
        await render(ToastNotifications);
        flash(created);
        flash(cannotHold);
        await expect.element(page.getByText('Ticket created')).toBeVisible();

        vi.advanceTimersByTime(5000);
        await expect
            .element(page.getByText('Ticket created'))
            .not.toBeInTheDocument();
        await expect
            .element(page.getByText('Cannot hold release'))
            .toBeVisible();

        vi.advanceTimersByTime(5000);
        await expect
            .element(page.getByText('Cannot hold release'))
            .not.toBeInTheDocument();
    });

    it('closes with its button', async () => {
        await render(ToastNotifications);
        flash(created);

        await page.getByRole('button', { name: 'Close' }).click();

        await expect
            .element(page.getByText('Ticket created'))
            .not.toBeInTheDocument();
    });

    it('waits for an open dialog to close', async () => {
        await render(ToastNotifications);
        const dialog = document.createElement('div');
        dialog.setAttribute('role', 'dialog');
        document.body.append(dialog);

        flash(created);
        dialog.remove();
        expect(page.getByText('Ticket created').elements()).toHaveLength(0);

        vi.advanceTimersByTime(500);
        await expect.element(page.getByText('Ticket created')).toBeVisible();
    });
});
