<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { NeModal } from '@nethesis/vue-components';

import type { User } from '@/components/users/UsersTable.vue';

const props = defineProps<{
    isShown: boolean;
    user: User | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm({});

function close() {
    if (!form.processing) {
        emit('close');
    }
}

function deleteUser() {
    form.delete(`/users/${props.user?.id}`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="warning"
        :title="$t('users.delete_user')"
        :primary-label="$t('common.delete')"
        primary-button-kind="danger"
        :primary-button-disabled="form.processing"
        :primary-button-loading="form.processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @close="close"
        @primary-click="deleteUser"
    >
        <p class="wrap-anywhere">
            {{
                $t('users.delete_user_description', {
                    name: user?.name,
                })
            }}
        </p>
    </NeModal>
</template>
