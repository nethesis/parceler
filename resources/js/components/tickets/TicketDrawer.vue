<script lang="ts">
export type TicketValues = {
    system_id: string;
    ticket: string;
    description: string;
};
</script>

<script setup lang="ts">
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
    /** What the server refused */
    errors: Partial<TicketValues>;
    processing: boolean;
}>();

const emit = defineEmits<{
    close: [];
    save: [values: TicketValues];
}>();

const { t } = useI18n();

const systemKeyRef = ref<InstanceType<typeof NeTextInput>>();
const ticketRef = ref<InstanceType<typeof NeTextInput>>();
const descriptionRef = ref<InstanceType<typeof NeTextInput>>();

const systemKey = ref('');
const ticketNumber = ref('');
const description = ref('');
const systemKeyError = ref('');
const ticketError = ref('');

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            systemKey.value =
                props.ticket?.system_id ?? props.initialSystemKey ?? '';
            ticketNumber.value = props.ticket
                ? String(props.ticket.ticket)
                : '';
            description.value = props.ticket?.description ?? '';
            systemKeyError.value = '';
            ticketError.value = '';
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
        if (props.errors.system_id) {
            focusElement(systemKeyRef);
        } else if (props.errors.ticket) {
            focusElement(ticketRef);
        } else if (props.errors.description) {
            focusElement(descriptionRef);
        }
    },
    { flush: 'post' },
);

function focusFirstField() {
    focusElement(
        props.ticket || props.initialSystemKey ? ticketRef : systemKeyRef,
    );
}

function save() {
    systemKeyError.value = systemKey.value ? '' : t('tickets.enter_system_key');
    ticketError.value = /^\d{1,2}$/.test(ticketNumber.value)
        ? ''
        : t('tickets.enter_ticket', { min: 0, max: 99 });

    if (systemKeyError.value) {
        focusElement(systemKeyRef);
        return;
    }
    if (ticketError.value) {
        focusElement(ticketRef);
        return;
    }

    emit('save', {
        system_id: systemKey.value,
        ticket: ticketNumber.value,
        description: description.value,
    });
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
        @close="emit('close')"
    >
        <form novalidate @submit.prevent="save">
            <div class="space-y-6">
                <NeTextInput
                    ref="systemKeyRef"
                    v-model.trim="systemKey"
                    :label="$t('tickets.system_key')"
                    :invalid-message="systemKeyError || errors.system_id"
                    :disabled="ticket !== null || processing"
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
                    v-model.trim="ticketNumber"
                    inputmode="numeric"
                    :label="$t('tickets.ticket')"
                    :helper-text="
                        $t('tickets.ticket_helper', { min: 0, max: 99 })
                    "
                    :invalid-message="ticketError || errors.ticket"
                    :disabled="processing"
                />
                <NeTextInput
                    ref="descriptionRef"
                    v-model.trim="description"
                    optional
                    :optional-label="$t('common.optional')"
                    :label="$t('tickets.ticket_description')"
                    :invalid-message="errors.description"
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
                    {{ ticket ? $t('common.save') : $t('common.create') }}
                </NeButton>
            </div>
        </form>
    </NeSideDrawer>
</template>
