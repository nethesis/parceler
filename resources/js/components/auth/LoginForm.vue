<script setup lang="ts">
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

defineProps<{
    errorMessage?: string;
    /** True right after setting the password from a link */
    passwordSet?: boolean;
    processing: boolean;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const email = defineModel<string>('email', { required: true });
const password = defineModel<string>('password', { required: true });

const { t } = useI18n();

const emailRef = ref<InstanceType<typeof NeTextInput>>();
const passwordRef = ref<InstanceType<typeof NeTextInput>>();
const emailError = ref('');
const passwordError = ref('');

function signIn() {
    emailError.value = email.value ? '' : t('login.enter_email');
    passwordError.value = password.value ? '' : t('login.enter_password');

    if (emailError.value) {
        focusElement(emailRef);
        return;
    }
    if (passwordError.value) {
        focusElement(passwordRef);
        return;
    }

    emit('submit');
}
</script>

<template>
    <NeCard class="px-2 py-6 sm:px-6">
        <NeHeading tag="h4" class="mb-6">
            {{ t('login.title') }}
        </NeHeading>
        <form class="space-y-6" novalidate @submit.prevent="signIn">
            <NeInlineNotification
                v-if="errorMessage"
                kind="error"
                :title="t('login.cannot_sign_in')"
                :description="errorMessage"
            />
            <NeInlineNotification
                v-else-if="passwordSet"
                kind="success"
                :title="t('login.password_set')"
                :description="t('login.password_set_description')"
            />
            <NeTextInput
                ref="emailRef"
                v-model.trim="email"
                type="email"
                autocomplete="username"
                autofocus
                :label="t('login.email')"
                :invalid-message="emailError"
            />
            <NeTextInput
                ref="passwordRef"
                v-model="password"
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
                :disabled="processing"
                :loading="processing"
            >
                {{ t('login.sign_in') }}
            </NeButton>
        </form>
    </NeCard>
</template>
