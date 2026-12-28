<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { NeCard, NeHeading, NeLink } from '@nethesis/vue-components';

import NewPasswordForm from '@/components/auth/NewPasswordForm.vue';
import AppShell from '@/components/shell/AppShell.vue';

defineOptions({ layout: AppShell });

const page = usePage();

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function changePassword() {
    form.put('/account/password', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div>
        <Head :title="$t('account.title')" />
        <NeHeading tag="h3" class="mb-8">{{ $t('account.title') }}</NeHeading>
        <div class="max-w-xl space-y-6">
            <NeCard class="px-2 py-6 sm:px-6">
                <NeHeading tag="h4" class="mb-6">
                    {{ $t('account.details') }}
                </NeHeading>
                <dl class="space-y-4 wrap-anywhere">
                    <div>
                        <dt class="font-medium">{{ $t('users.name') }}</dt>
                        <dd>{{ page.props.auth.user?.name }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium">{{ $t('users.email') }}</dt>
                        <dd>{{ page.props.auth.user?.email }}</dd>
                    </div>
                </dl>
                <Link :as="NeLink" href="/users" class="mt-6 block">
                    {{ $t('account.go_to_users') }}
                </Link>
            </NeCard>
            <NewPasswordForm
                v-model:current-password="form.current_password"
                v-model:password="form.password"
                v-model:confirmation="form.password_confirmation"
                :title="$t('account.change_password')"
                ask-current-password
                :errors="form.errors"
                :processing="form.processing"
                @submit="changePassword"
            />
        </div>
    </div>
</template>
