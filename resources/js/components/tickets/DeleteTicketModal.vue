<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { NeModal } from '@nethesis/vue-components';

import type { Ticket } from '@/components/tickets/TicketsTable.vue';

const props = defineProps<{
    isShown: boolean;
    ticket: Ticket | null;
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

function deleteTicket() {
    form.delete(`/tickets/${props.ticket?.id}`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="warning"
        :title="$t('tickets.delete_ticket')"
        :primary-label="$t('common.delete')"
        primary-button-kind="danger"
        :primary-button-disabled="form.processing"
        :primary-button-loading="form.processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @close="close"
        @primary-click="deleteTicket"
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
