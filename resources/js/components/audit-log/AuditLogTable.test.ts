import { describe, expect, it } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import AuditLogTable, {
    type AuditLogEvent,
} from '@/components/audit-log/AuditLogTable.vue';

function renderTable(event: Partial<AuditLogEvent> = {}, props = {}) {
    return render(AuditLogTable, {
        props: {
            events: [
                {
                    id: 1,
                    date: '2026-12-29T10:00:00.000Z',
                    user: 'Alice',
                    event: 'signed_in',
                    subject: null,
                    changes: [],
                    ...event,
                },
            ],
            total: 1,
            currentPage: 1,
            pageSize: 10,
            ...props,
        },
    });
}

describe('AuditLogTable', () => {
    it('shows the old and new values of an update', async () => {
        const screen = await renderTable({
            event: 'ticket_updated',
            subject: 'NETH-1',
            changes: [
                { field: 'ticket', old: 10, new: 0 },
                { field: 'description', old: 'Main office', new: null },
            ],
        });

        await expect
            .element(screen.getByText('Ticket updated', { exact: false }))
            .toBeVisible();
        await expect
            .element(screen.getByText('NETH-1', { exact: false }))
            .toBeVisible();
        await expect.element(screen.getByText('Ticket: 10 → 0')).toBeVisible();
        await expect
            .element(screen.getByText('Description: Main office → -'))
            .toBeVisible();
    });

    it('shows only one value for what is created or deleted', async () => {
        const screen = await renderTable({
            event: 'ticket_deleted',
            changes: [{ field: 'ticket', old: 10 }],
        });

        await expect
            .element(screen.getByText('Ticket: 10', { exact: true }))
            .toBeVisible();
    });

    it('shows the changes of a release without a user as automatic', async () => {
        const screen = await renderTable({
            user: null,
            event: 'release_changed',
            changes: [
                { field: 'state', new: 'rolling' },
                { field: 'percentage', new: 25 },
            ],
        });

        await expect
            .element(screen.getByText('Automatic', { exact: false }))
            .toBeVisible();
        await expect.element(screen.getByText('Status: Rolling')).toBeVisible();
        await expect
            .element(screen.getByText('Machines reached: 25%'))
            .toBeVisible();
    });

    it('shows no user for a failed sign-in', async () => {
        const screen = await renderTable({
            user: null,
            event: 'sign_in_failed',
            subject: 'alice@example.com',
        });

        await expect
            .element(screen.getByText('alice@example.com', { exact: false }))
            .toBeVisible();
        await expect
            .element(screen.getByText('Automatic', { exact: false }))
            .not.toBeInTheDocument();
    });

    it('emits the chosen page and page size', async () => {
        const screen = await renderTable({}, { total: 12 });
        expect(screen.emitted('selectPageSize')).toBeUndefined();

        await screen.getByRole('button', { name: 'Go to next page' }).click();
        expect(screen.emitted('selectPage')).toEqual([[2]]);

        await screen.getByRole('button', { name: '10', exact: false }).click();
        await page.getByRole('option', { name: '25' }).click();
        expect(screen.emitted('selectPageSize')).toEqual([[25]]);
    });
});
