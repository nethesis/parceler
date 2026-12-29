<script lang="ts">
export type UserValues = {
    name: string;
    email: string;
};
</script>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { PasswordLink } from '@/components/users/PasswordLinkModal.vue';
import type { User } from '@/components/users/UsersTable.vue';

const props = defineProps<{
    isShown: boolean;
    /** The user to edit, null to create one */
    user: User | null;
}>();

const emit = defineEmits<{
    close: [];
    /** The new user sets the password from this link */
    created: [passwordLink: PasswordLink];
}>();

const { t } = useI18n();

const nameRef = ref<InstanceType<typeof NeTextInput>>();
const emailRef = ref<InstanceType<typeof NeTextInput>>();

const form = useForm<UserValues>({ name: '', email: '' });

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            form.name = props.user?.name ?? '';
            form.email = props.user?.email ?? '';
            form.clearErrors();
        }
    },
    { immediate: true },
);

function focusName() {
    focusElement(nameRef);
}

function focusFirstError() {
    if (form.errors.name) {
        focusElement(nameRef);
    } else if (form.errors.email) {
        focusElement(emailRef);
    }
}

function close() {
    if (!form.processing) {
        emit('close');
    }
}

function save() {
    form.clearErrors();
    if (!form.name) {
        form.setError('name', t('users.enter_name'));
    }
    if (!form.email) {
        form.setError('email', t('users.enter_email'));
    }
    if (form.hasErrors) {
        focusFirstError();
        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
        onFlash: (flash: { passwordLink?: PasswordLink }) => {
            if (flash.passwordLink) {
                emit('created', flash.passwordLink);
            }
        },
        // the fields are disabled while saving, so they take the focus only once it ends
        onFinish: focusFirstError,
    };
    if (props.user) {
        form.put(`/users/${props.user.id}`, options);
    } else {
        form.post('/users', options);
    }
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="user ? $t('users.edit_user') : $t('users.create_user')"
        :close-aria-label="$t('common.close')"
        @show="focusName"
        @close="close"
    >
        <form novalidate @submit.prevent="save">
            <div class="space-y-6">
                <NeTextInput
                    ref="nameRef"
                    v-model.trim="form.name"
                    autocomplete="off"
                    :label="$t('users.name')"
                    :invalid-message="form.errors.name"
                    :disabled="form.processing"
                />
                <NeTextInput
                    ref="emailRef"
                    v-model.trim="form.email"
                    type="email"
                    autocomplete="off"
                    :label="$t('users.email')"
                    :invalid-message="form.errors.email"
                    :disabled="form.processing"
                />
            </div>
            <hr class="my-8 border-gray-200 dark:border-gray-700" />
            <div class="flex justify-end gap-3">
                <NeButton
                    kind="tertiary"
                    size="lg"
                    :disabled="form.processing"
                    @click="close"
                >
                    {{ $t('common.cancel') }}
                </NeButton>
                <NeButton
                    type="submit"
                    kind="primary"
                    size="lg"
                    :disabled="form.processing"
                    :loading="form.processing"
                >
                    {{ user ? $t('common.save') : $t('common.create') }}
                </NeButton>
            </div>
        </form>
    </NeSideDrawer>
</template>
