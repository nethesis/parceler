<script lang="ts">
export type TicketValues = {
    system_id: string;
    ticket: string;
    description: string;
};
</script>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeInlineNotification,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { Ticket } from '@/components/tickets/TicketsTable.vue';

const props = defineProps<{
    isShown: boolean;
    /** The ticket to edit, null to create one */
    ticket: Ticket | null;
    /** Fills in the system key of a new ticket */
    initialSystemKey?: string;
    rolloutPercentage: number | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t } = useI18n();

const systemKeyRef = ref<InstanceType<typeof NeTextInput>>();
const ticketRef = ref<InstanceType<typeof NeTextInput>>();
const descriptionRef = ref<InstanceType<typeof NeTextInput>>();

const form = useForm<TicketValues>({
    system_id: '',
    ticket: '',
    description: '',
});

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            form.system_id =
                props.ticket?.system_id ?? props.initialSystemKey ?? '';
            form.ticket = props.ticket ? String(props.ticket.ticket) : '';
            form.description = props.ticket?.description ?? '';
            form.clearErrors();
        }
    },
    { immediate: true },
);

function focusFirstField() {
    focusElement(
        props.ticket || props.initialSystemKey ? ticketRef : systemKeyRef,
    );
}

function focusFirstError() {
    if (form.errors.system_id) {
        focusElement(systemKeyRef);
    } else if (form.errors.ticket) {
        focusElement(ticketRef);
    } else if (form.errors.description) {
        focusElement(descriptionRef);
    }
}

function close() {
    if (!form.processing) {
        emit('close');
    }
}

function save() {
    form.clearErrors();
    if (!form.system_id) {
        form.setError('system_id', t('tickets.enter_system_key'));
    }
    if (!/^\d{1,2}$/.test(form.ticket)) {
        form.setError('ticket', t('tickets.enter_ticket', { min: 0, max: 99 }));
    }
    if (form.hasErrors) {
        focusFirstError();
        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
        // the fields are disabled while saving, so they take the focus only once it ends
        onFinish: focusFirstError,
    };
    if (props.ticket) {
        form.put(`/tickets/${props.ticket.id}`, options);
    } else {
        form.post('/tickets', options);
    }
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="
            ticket ? $t('tickets.edit_ticket') : $t('tickets.create_ticket')
        "
        :close-aria-label="$t('common.close')"
        @show="focusFirstField"
        @close="close"
    >
        <form novalidate @submit.prevent="save">
            <div class="space-y-6">
                <NeTextInput
                    ref="systemKeyRef"
                    v-model.trim="form.system_id"
                    :label="$t('tickets.system_key')"
                    :invalid-message="form.errors.system_id"
                    :disabled="ticket !== null || form.processing"
                />
                <NeInlineNotification
                    kind="info"
                    :title="
                        rolloutPercentage === null
                            ? $t('tickets.no_rollout')
                            : $t('tickets.current_rollout', {
                                  percentage: rolloutPercentage,
                              })
                    "
                    :description="$t('tickets.rollout_description')"
                />
                <NeTextInput
                    ref="ticketRef"
                    v-model.trim="form.ticket"
                    inputmode="numeric"
                    :label="$t('tickets.ticket')"
                    :helper-text="
                        $t('tickets.ticket_helper', { min: 0, max: 99 })
                    "
                    :invalid-message="form.errors.ticket"
                    :disabled="form.processing"
                />
                <NeInlineNotification
                    v-if="form.ticket === '0'"
                    kind="info"
                    :title="$t('tickets.early_access')"
                    :description="$t('tickets.early_access_description')"
                />
                <NeTextInput
                    ref="descriptionRef"
                    v-model.trim="form.description"
                    optional
                    :optional-label="$t('common.optional')"
                    :label="$t('tickets.ticket_description')"
                    :invalid-message="form.errors.description"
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
                    {{ ticket ? $t('common.save') : $t('common.create') }}
                </NeButton>
            </div>
        </form>
    </NeSideDrawer>
</template>
