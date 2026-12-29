<script setup lang="ts">
import {
    focusElement,
    NeButton,
    NeCard,
    NeHeading,
    NeInlineNotification,
    NePasswordRequirements,
    NeTextInput,
    usePasswordRequirements,
} from '@nethesis/vue-components';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    /** Both the title and the label of the button */
    title: string;
    /** Whose password it is, shown when given */
    email?: string;
    askCurrentPassword?: boolean;
    /** What the server refused, token when the password link doesn't work anymore */
    errors: { token?: string; current_password?: string; password?: string };
    processing: boolean;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const currentPassword = defineModel<string>('currentPassword', { default: '' });
const password = defineModel<string>('password', { required: true });
const confirmation = defineModel<string>('confirmation', { required: true });

const { t } = useI18n();

const currentPasswordRef = ref<InstanceType<typeof NeTextInput>>();
const passwordRef = ref<InstanceType<typeof NeTextInput>>();
const confirmationRef = ref<InstanceType<typeof NeTextInput>>();
const currentPasswordError = ref('');
const passwordError = ref('');
const confirmationError = ref('');

const minLength = 8;

// Password::defaults() in AppServiceProvider.php checks the same rules, keep them in sync
const { requirements, isValid } = usePasswordRequirements(password, {
    minLength,
    labels: computed(() => ({
        minLength: t('new_password.min_length', { min: minLength }),
        uppercase: t('new_password.uppercase'),
        lowercase: t('new_password.lowercase'),
        number: t('new_password.number'),
        specialCharacter: t('new_password.special_character'),
    })),
});

watch(
    () => props.processing,
    (processing) => {
        if (processing) {
            return;
        }
        if (props.errors.current_password) {
            focusElement(currentPasswordRef);
        } else if (props.errors.password) {
            focusElement(passwordRef);
        }
    },
    { flush: 'post' },
);

function submit() {
    currentPasswordError.value =
        props.askCurrentPassword && !currentPassword.value
            ? t('new_password.enter_current_password')
            : '';
    passwordError.value = isValid.value
        ? ''
        : t('new_password.requirements_not_met');
    confirmationError.value =
        isValid.value && confirmation.value !== password.value
            ? t('new_password.passwords_do_not_match')
            : '';

    if (currentPasswordError.value) {
        focusElement(currentPasswordRef);
        return;
    }
    if (passwordError.value) {
        focusElement(passwordRef);
        return;
    }
    if (confirmationError.value) {
        focusElement(confirmationRef);
        return;
    }

    emit('submit');
}
</script>

<template>
    <NeCard class="px-2 py-6 sm:px-6">
        <NeHeading tag="h4" class="mb-6">{{ title }}</NeHeading>
        <form class="space-y-6" novalidate @submit.prevent="submit">
            <NeInlineNotification
                v-if="errors.token"
                kind="error"
                :title="t('new_password.cannot_set_password')"
                :description="errors.token"
            />
            <NeTextInput
                v-if="email"
                :model-value="email"
                type="email"
                autocomplete="username"
                readonly
                :label="t('new_password.email')"
            />
            <NeTextInput
                v-if="askCurrentPassword"
                ref="currentPasswordRef"
                v-model="currentPassword"
                is-password
                autocomplete="current-password"
                :label="t('new_password.current_password')"
                :show-password-label="t('login.show_password')"
                :hide-password-label="t('login.hide_password')"
                :invalid-message="
                    currentPasswordError || errors.current_password
                "
            />
            <div class="space-y-3">
                <NeTextInput
                    ref="passwordRef"
                    v-model="password"
                    is-password
                    autocomplete="new-password"
                    :label="t('new_password.new_password')"
                    :show-password-label="t('login.show_password')"
                    :hide-password-label="t('login.hide_password')"
                    :invalid-message="passwordError || errors.password"
                />
                <NePasswordRequirements
                    :requirements="requirements"
                    :show-errors="passwordError !== ''"
                    :met-label="t('new_password.requirement_met')"
                    :unmet-label="t('new_password.requirement_not_met')"
                />
            </div>
            <NeTextInput
                ref="confirmationRef"
                v-model="confirmation"
                is-password
                autocomplete="new-password"
                :label="t('new_password.confirm_new_password')"
                :show-password-label="t('login.show_password')"
                :hide-password-label="t('login.hide_password')"
                :invalid-message="confirmationError"
            />
            <NeButton
                kind="primary"
                size="lg"
                type="submit"
                class="w-full"
                :disabled="processing"
                :loading="processing"
            >
                {{ title }}
            </NeButton>
        </form>
    </NeCard>
</template>
