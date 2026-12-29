<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeInlineNotification,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { MySystem } from '@/components/tickets/SystemsTable.vue';

const props = defineProps<{
    isShown: boolean;
    /** The systems that get the ticket */
    systems: MySystem[];
    rolloutPercentage: number | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t } = useI18n();

const ticketRef = ref<InstanceType<typeof NeTextInput>>();
const descriptionRef = ref<InstanceType<typeof NeTextInput>>();

const form = useForm({ ticket: '', description: '' });

// the errors of the systems come as systems, or as systems.0.system_key
const systemsError = computed(
    () =>
        Object.entries(form.errors).find(([field]) =>
            field.startsWith('systems'),
        )?.[1],
);

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            form.ticket = '';
            form.description = '';
            form.clearErrors();
        }
    },
);

function focusTicket() {
    focusElement(ticketRef);
}

function focusFirstError() {
    if (form.errors.ticket) {
        focusTicket();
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
    if (!/^\d{1,2}$/.test(form.ticket)) {
        form.setError('ticket', t('tickets.enter_ticket', { min: 0, max: 99 }));
        focusFirstError();
        return;
    }

    form.transform((data) => ({ ...data, systems: props.systems })).post(
        '/tickets/systems',
        {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            // the fields are disabled while saving, so they take the focus only once it ends
            onFinish: focusFirstError,
        },
    );
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="$t('systems.create_tickets')"
        :close-aria-label="$t('common.close')"
        @show="focusTicket"
        @close="close"
    >
        <form novalidate @submit.prevent="save">
            <div class="space-y-6">
                <NeInlineNotification
                    v-if="systemsError"
                    kind="error"
                    :title="$t('systems.cannot_create_tickets')"
                    :description="systemsError"
                />
                <div class="text-sm">
                    <p class="mb-2 font-medium">
                        {{ $t('systems.selected', { count: systems.length }) }}
                    </p>
                    <ul
                        class="max-h-48 space-y-2 overflow-y-auto wrap-anywhere text-tertiary-neutral"
                        tabindex="0"
                        :aria-label="$t('systems.selected_systems')"
                    >
                        <li v-for="system in systems" :key="system.system_key">
                            <p class="text-gray-900 dark:text-gray-50">
                                {{ system.fqdn ?? system.name }}
                            </p>
                            <p>{{ system.organization }}</p>
                        </li>
                    </ul>
                </div>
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
                    {{ $t('common.create') }}
                </NeButton>
            </div>
        </form>
    </NeSideDrawer>
</template>
