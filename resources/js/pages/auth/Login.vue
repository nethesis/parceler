<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeCard,
    NeHeading,
    NeInlineNotification,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const emailRef = ref<InstanceType<typeof NeTextInput>>();
const passwordRef = ref<InstanceType<typeof NeTextInput>>();
const emailError = ref('');
const passwordError = ref('');

const form = useForm({
    email: '',
    password: '',
});

function signIn() {
    emailError.value = form.email ? '' : t('login.enter_email');
    passwordError.value = form.password ? '' : t('login.enter_password');

    if (emailError.value) {
        focusElement(emailRef);
        return;
    }
    if (passwordError.value) {
        focusElement(passwordRef);
        return;
    }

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
            <NeCard class="px-2 py-6 sm:px-6">
                <NeHeading tag="h4" class="mb-6">
                    {{ t('login.title') }}
                </NeHeading>
                <form class="space-y-6" novalidate @submit.prevent="signIn">
                    <NeInlineNotification
                        v-if="form.errors.email"
                        kind="error"
                        :title="t('login.cannot_sign_in')"
                        :description="form.errors.email"
                    />
                    <NeTextInput
                        ref="emailRef"
                        v-model.trim="form.email"
                        type="email"
                        autocomplete="username"
                        :label="t('login.email')"
                        :invalid-message="emailError"
                    />
                    <NeTextInput
                        ref="passwordRef"
                        v-model="form.password"
                        is-password
                        autocomplete="current-password"
                        :label="t('login.password')"
                        :show-password-label="t('login.show_password')"
                        :hide-password-label="t('login.hide_password')"
                        :invalid-message="passwordError"
                    />
                    <NeButton
                        kind="primary"
                        size="lg"
                        type="submit"
                        class="w-full"
                        :disabled="form.processing"
                        :loading="form.processing"
                    >
                        {{ t('login.sign_in') }}
                    </NeButton>
                </form>
            </NeCard>
        </div>
    </div>
</template>
