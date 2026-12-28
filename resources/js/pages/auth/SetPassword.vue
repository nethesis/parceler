<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import NewPasswordForm from '@/components/auth/NewPasswordForm.vue';

const props = defineProps<{
    token: string;
    email: string;
}>();

const { t } = useI18n();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function setPassword() {
    form.post('/set-password', {
        onError: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center px-4 py-12 sm:px-6"
    >
        <Head :title="t('new_password.set_password')" />
        <div class="w-full max-w-md">
            <div class="mb-6 text-center text-3xl font-medium">
                {{ t('common.product_name') }}
            </div>
            <NewPasswordForm
                v-model:password="form.password"
                v-model:confirmation="form.password_confirmation"
                :title="t('new_password.set_password')"
                :email="form.email"
                :errors="form.errors"
                :processing="form.processing"
                @submit="setPassword"
            />
        </div>
    </div>
</template>
