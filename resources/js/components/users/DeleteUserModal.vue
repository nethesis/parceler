<script setup lang="ts">
import { NeModal } from '@nethesis/vue-components';

import type { User } from '@/components/users/UsersTable.vue';

defineProps<{
    isShown: boolean;
    user: User | null;
    processing: boolean;
}>();

const emit = defineEmits<{
    close: [];
    delete: [];
}>();
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="warning"
        :title="$t('users.delete_user')"
        :primary-label="$t('common.delete')"
        primary-button-kind="danger"
        :primary-button-disabled="processing"
        :primary-button-loading="processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @close="emit('close')"
        @primary-click="emit('delete')"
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
