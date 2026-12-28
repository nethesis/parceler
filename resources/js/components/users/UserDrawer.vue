<script lang="ts">
export type UserValues = {
    name: string;
    email: string;
};
</script>

<script setup lang="ts">
import {
    focusElement,
    NeButton,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { User } from '@/components/users/UsersTable.vue';

const props = defineProps<{
    isShown: boolean;
    /** The user to edit, null to create one */
    user: User | null;
    /** What the server refused */
    errors: Partial<UserValues>;
    processing: boolean;
}>();

const emit = defineEmits<{
    close: [];
    save: [values: UserValues];
}>();

const { t } = useI18n();

const nameRef = ref<InstanceType<typeof NeTextInput>>();
const emailRef = ref<InstanceType<typeof NeTextInput>>();

const name = ref('');
const email = ref('');
const nameError = ref('');
const emailError = ref('');

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            name.value = props.user?.name ?? '';
            email.value = props.user?.email ?? '';
            nameError.value = '';
            emailError.value = '';
        }
    },
    { immediate: true },
);

// the fields are disabled while saving, so they take the focus only once it ends
watch(
    () => props.processing,
    (processing) => {
        if (processing) {
            return;
        }
        if (props.errors.name) {
            focusElement(nameRef);
        } else if (props.errors.email) {
            focusElement(emailRef);
        }
    },
    { flush: 'post' },
);

function focusFirstField() {
    focusElement(nameRef);
}

function save() {
    nameError.value = name.value ? '' : t('users.enter_name');
    emailError.value = email.value ? '' : t('users.enter_email');

    if (nameError.value) {
        focusElement(nameRef);
        return;
    }
    if (emailError.value) {
        focusElement(emailRef);
        return;
    }

    emit('save', { name: name.value, email: email.value });
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="user ? $t('users.edit_user') : $t('users.create_user')"
        :close-aria-label="$t('common.close')"
        @show="focusFirstField"
        @close="emit('close')"
    >
        <form novalidate @submit.prevent="save">
            <div class="space-y-6">
                <NeTextInput
                    ref="nameRef"
                    v-model.trim="name"
                    autocomplete="off"
                    :label="$t('users.name')"
                    :invalid-message="nameError || errors.name"
                    :disabled="processing"
                />
                <NeTextInput
                    ref="emailRef"
                    v-model.trim="email"
                    type="email"
                    autocomplete="off"
                    :label="$t('users.email')"
                    :invalid-message="emailError || errors.email"
                    :disabled="processing"
                />
            </div>
            <hr class="my-8 border-gray-200 dark:border-gray-700" />
            <div class="flex justify-end gap-3">
                <NeButton
                    kind="tertiary"
                    size="lg"
                    :disabled="processing"
                    @click="emit('close')"
                >
                    {{ $t('common.cancel') }}
                </NeButton>
                <NeButton
                    type="submit"
                    kind="primary"
                    size="lg"
                    :disabled="processing"
                    :loading="processing"
                >
                    {{ user ? $t('common.save') : $t('common.create') }}
                </NeButton>
            </div>
        </form>
    </NeSideDrawer>
</template>
