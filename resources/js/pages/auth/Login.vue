<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import LoginForm from '@/components/auth/LoginForm.vue';

const { t } = useI18n();

const page = usePage();

const form = useForm({
    email: '',
    password: '',
});

function signIn() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center px-4 py-12 sm:px-6"
    >
        <Head :title="t('login.title')" />
        <div class="w-full max-w-md">
            <div class="mb-6 text-center text-3xl font-medium">
                {{ t('common.product_name') }}
            </div>
            <LoginForm
                v-model:email="form.email"
                v-model:password="form.password"
                :error-message="form.errors.email"
                :password-set="page.flash.passwordSet"
                :processing="form.processing"
                @submit="signIn"
            />
        </div>
    </div>
</template>
