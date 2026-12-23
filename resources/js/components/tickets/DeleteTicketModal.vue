<script setup lang="ts">
import { NeModal } from '@nethesis/vue-components';

import type { Ticket } from '@/components/tickets/TicketsTable.vue';

defineProps<{
    isShown: boolean;
    ticket: Ticket | null;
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
        :title="$t('tickets.delete_ticket')"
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
                $t('tickets.delete_ticket_description', {
                    systemKey: ticket?.system_id,
                })
            }}
        </p>
    </NeModal>
</template>
