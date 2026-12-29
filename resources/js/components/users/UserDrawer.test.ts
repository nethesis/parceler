import { router } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { page } from 'vite-plus/test/browser';
import { render } from 'vitest-browser-vue';

import UserDrawer from '@/components/users/UserDrawer.vue';

const name = page.getByLabelText('Name');
const email = page.getByLabelText('Email');
const passwordLink = {
    name: 'Bob',
    url: 'https://example.com/set-password/token',
    expires_at: '2026-12-30T00:00:00.000000Z',
};

const post = vi.spyOn(router, 'post');
const put = vi.spyOn(router, 'put');

function renderDrawer(props = {}) {
    return render(UserDrawer, {
        props: {
            isShown: true,
            user: {
                id: 1,
                name: 'Alice',
                email: 'alice@example.com',
                is_current: false,
            },
            ...props,
        },
    });
}

describe('UserDrawer', () => {
    beforeEach(() => {
        post.mockReset().mockImplementation(() => {});
        put.mockReset().mockImplementation(() => {});
    });

    it('edits the name and the email', async () => {
        put.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.({} as never);
        });
        const screen = await renderDrawer();
        await expect.element(name).toHaveValue('Alice');
        await expect.element(email).toHaveValue('alice@example.com');

        await name.fill('Bob');
        await email.fill('bob@example.com');
        await page.getByRole('button', { name: 'Save' }).click();

        expect(put).toHaveBeenCalledExactlyOnceWith(
            '/users/1',
            { name: 'Bob', email: 'bob@example.com' },
            expect.anything(),
        );
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('creates a user and passes on the password link', async () => {
        post.mockImplementation((_url, _data, options) => {
            options?.onFlash?.({ passwordLink });
            options?.onSuccess?.({} as never);
        });
        const screen = await renderDrawer({ user: null });
        await expect.element(name).toHaveValue('');
        await expect.element(email).toHaveValue('');

        await name.fill('Bob');
        await email.fill('bob@example.com');
        await page.getByRole('button', { name: 'Create' }).click();

        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/users',
            { name: 'Bob', email: 'bob@example.com' },
            expect.anything(),
        );
        expect(screen.emitted('created')).toEqual([[passwordLink]]);
        expect(screen.emitted('close')).toHaveLength(1);
    });

    it('asks for the missing fields, focuses the first one and does not save', async () => {
        await renderDrawer();
        await name.fill('');
        await email.fill('');

        await page.getByRole('button', { name: 'Save' }).click();

        await expect.element(page.getByText('Enter a name')).toBeVisible();
        await expect.element(page.getByText('Enter an email')).toBeVisible();
        await expect.element(name).toHaveFocus();
        expect(put).not.toHaveBeenCalled();
    });

    it('forgets what was typed when it is opened again', async () => {
        const screen = await renderDrawer();
        await name.fill('Bob');

        await screen.rerender({ isShown: false });
        await screen.rerender({ isShown: true });

        await expect.element(name).toHaveValue('Alice');
    });

    it('stays open while saving, then focuses what the server refused', async () => {
        put.mockImplementation((_url, _data, options) => {
            options?.onStart?.({} as never);
        });
        const screen = await renderDrawer();
        await page.getByRole('button', { name: 'Save' }).click();
        await expect.element(email).toBeDisabled();

        await page.getByRole('button', { name: 'Close' }).click();
        expect(screen.emitted('close')).toBeUndefined();

        const options = put.mock.calls[0]?.[2];
        options?.onError?.({ email: 'This email is already used' });
        options?.onFinish?.({} as never);

        await expect
            .element(page.getByText('This email is already used'))
            .toBeVisible();
        await expect.element(email).toHaveFocus();
    });
});
