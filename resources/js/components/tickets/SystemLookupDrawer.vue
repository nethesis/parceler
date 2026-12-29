<script lang="ts">
export type SystemLookupResult = {
    system_key: string;
    /** Null when nothing is rolling out and the system has no fixed ticket */
    ticket: number | null;
    ticket_override: Ticket | null;
    release: 'rolling' | 'complete' | null;
    snapshot: { id: number; pulled_at: string } | null;
};
</script>

<script setup lang="ts">
import {
    faCirclePlus,
    faMagnifyingGlass,
    faPenToSquare,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Link } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeLink,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import DateTime from '@/components/common/DateTime.vue';
import type { Ticket } from '@/components/tickets/TicketsTable.vue';

const props = defineProps<{
    isShown: boolean;
    result: SystemLookupResult | null;
    processing: boolean;
}>();

const emit = defineEmits<{
    lookUp: [systemKey: string];
    close: [];
    /** The drawer finished sliding out */
    closed: [];
    createTicket: [systemKey: string];
    editTicket: [ticket: Ticket];
}>();

const { t } = useI18n();

const systemKeyRef = ref<InstanceType<typeof NeTextInput>>();
const systemKey = ref('');
const systemKeyError = ref('');

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            systemKey.value = props.result?.system_key ?? '';
            systemKeyError.value = '';
            focusElement(systemKeyRef);
        }
    },
    { immediate: true },
);

function lookUp() {
    systemKeyError.value = systemKey.value ? '' : t('tickets.enter_system_key');
    if (systemKeyError.value) {
        focusElement(systemKeyRef);
        return;
    }
    emit('lookUp', systemKey.value);
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="$t('tickets.system_lookup')"
        :close-aria-label="$t('common.close')"
        @close="emit('close')"
    >
        <p class="mb-6 text-tertiary-neutral" @vue:unmounted="emit('closed')">
            {{ $t('tickets.system_lookup_description') }}
        </p>
        <form class="space-y-6" novalidate @submit.prevent="lookUp">
            <NeTextInput
                ref="systemKeyRef"
                v-model.trim="systemKey"
                maxlength="255"
                :label="$t('tickets.system_key')"
                :invalid-message="systemKeyError"
            />
            <NeButton
                type="submit"
                kind="primary"
                size="lg"
                :loading="processing"
                :disabled="processing"
            >
                <template #prefix>
                    <FontAwesomeIcon
                        :icon="faMagnifyingGlass"
                        aria-hidden="true"
                    />
                </template>
                {{ $t('tickets.look_up') }}
            </NeButton>
        </form>
        <div
            v-if="result"
            class="mt-8 border-t border-gray-200 pt-8 dark:border-gray-700"
            role="status"
        >
            <dl class="space-y-4 wrap-anywhere">
                <div>
                    <dt class="font-medium">{{ $t('tickets.system_key') }}</dt>
                    <dd>{{ result.system_key }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ $t('tickets.ticket') }}</dt>
                    <dd v-if="result.ticket_override">
                        {{
                            $t('tickets.fixed_ticket', {
                                ticket: result.ticket,
                            })
                        }}
                    </dd>
                    <dd v-else-if="result.ticket !== null">
                        {{
                            $t('tickets.picked_ticket', {
                                ticket: result.ticket,
                            })
                        }}
                    </dd>
                    <dd v-else>{{ $t('tickets.no_ticket_yet') }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ $t('tickets.release') }}</dt>
                    <dd v-if="result.snapshot">
                        <p>{{ $t(`tickets.${result.release}_release`) }}</p>
                        <i18n-t
                            keypath="tickets.release_pulled_on"
                            tag="p"
                            scope="global"
                        >
                            <template #date>
                                <DateTime :date="result.snapshot.pulled_at" />
                            </template>
                        </i18n-t>
                        <Link
                            :as="NeLink"
                            :href="`/snapshots/${result.snapshot.id}`"
                        >
                            {{ $t('tickets.go_to_snapshot') }}
                        </Link>
                    </dd>
                    <dd v-else>{{ $t('tickets.no_release') }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-tertiary-neutral">
                {{ $t('tickets.system_key_not_checked') }}
            </p>
            <NeButton
                v-if="result.ticket_override"
                size="lg"
                class="mt-6"
                @click="emit('editTicket', result.ticket_override)"
            >
                <template #prefix>
                    <FontAwesomeIcon :icon="faPenToSquare" aria-hidden="true" />
                </template>
                {{ $t('tickets.edit_ticket') }}
            </NeButton>
            <NeButton
                v-else
                size="lg"
                class="mt-6"
                @click="emit('createTicket', result.system_key)"
            >
                <template #prefix>
                    <FontAwesomeIcon :icon="faCirclePlus" aria-hidden="true" />
                </template>
                {{ $t('tickets.create_fixed_ticket') }}
            </NeButton>
        </div>
    </NeSideDrawer>
</template>
