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
import { Link, useHttp } from '@inertiajs/vue3';
import {
    focusElement,
    NeButton,
    NeInlineNotification,
    NeLink,
    NeSideDrawer,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import DateTime from '@/components/common/DateTime.vue';
import type { Ticket } from '@/components/tickets/TicketsTable.vue';

const isShown = defineModel<boolean>('isShown', { required: true });
/** The system being looked up, null when there is none */
const system = defineModel<string | null>('system', { required: true });

/** Both are emitted once the drawer is gone, or it would take the focus back from the next one */
const emit = defineEmits<{
    createTicket: [systemKey: string];
    editTicket: [ticket: Ticket];
}>();

const { t } = useI18n();

const systemKeyRef = ref<InstanceType<typeof NeTextInput>>();
const lookup = useHttp<{ system: string }, SystemLookupResult>({
    system: system.value ?? '',
});
const hasFailed = ref(false);
let afterClose: (() => void) | null = null;

if (system.value) {
    fetchResult();
}

watch(
    isShown,
    () => {
        if (isShown.value) {
            focusSystemKey();
        }
    },
    { immediate: true },
);

function focusSystemKey() {
    focusElement(systemKeyRef);
}

function lookUp() {
    if (!lookup.system) {
        lookup.setError('system', t('tickets.enter_system_key'));
        focusSystemKey();
        return;
    }
    system.value = lookup.system;
    fetchResult();
}

function fetchResult() {
    hasFailed.value = false;
    lookup.get('/tickets/lookup').catch(() => (hasFailed.value = true));
}

function close() {
    if (lookup.processing) {
        return;
    }
    isShown.value = false;
    system.value = null;
}

function createTicket(systemKey: string) {
    afterClose = () => emit('createTicket', systemKey);
    close();
}

function editTicket(ticket: Ticket) {
    afterClose = () => emit('editTicket', ticket);
    close();
}

function onClosed() {
    lookup.system = '';
    lookup.response = null;
    lookup.clearErrors();
    hasFailed.value = false;
    afterClose?.();
    afterClose = null;
}
</script>

<template>
    <NeSideDrawer
        :is-shown="isShown"
        :title="$t('tickets.system_lookup')"
        :close-aria-label="$t('common.close')"
        @close="close"
    >
        <p class="mb-6 text-tertiary-neutral" @vue:unmounted="onClosed">
            {{ $t('tickets.system_lookup_description') }}
        </p>
        <form class="space-y-6" novalidate @submit.prevent="lookUp">
            <NeTextInput
                ref="systemKeyRef"
                v-model.trim="lookup.system"
                maxlength="255"
                :label="$t('tickets.system_key')"
                :invalid-message="lookup.errors.system"
            />
            <NeButton
                type="submit"
                kind="primary"
                size="lg"
                :loading="lookup.processing"
                :disabled="lookup.processing"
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
        <NeInlineNotification
            v-if="hasFailed"
            kind="error"
            class="mt-6"
            :title="$t('tickets.cannot_look_up_system')"
            :description="$t('tickets.cannot_look_up_system_description')"
        />
        <div
            v-if="lookup.response"
            class="mt-8 border-t border-gray-200 pt-8 dark:border-gray-700"
            role="status"
        >
            <dl class="space-y-4 wrap-anywhere">
                <div>
                    <dt class="font-medium">{{ $t('tickets.system_key') }}</dt>
                    <dd>{{ lookup.response.system_key }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ $t('tickets.ticket') }}</dt>
                    <dd v-if="lookup.response.ticket_override">
                        {{
                            $t('tickets.fixed_ticket', {
                                ticket: lookup.response.ticket,
                            })
                        }}
                    </dd>
                    <dd v-else-if="lookup.response.ticket !== null">
                        {{
                            $t('tickets.picked_ticket', {
                                ticket: lookup.response.ticket,
                            })
                        }}
                    </dd>
                    <dd v-else>{{ $t('tickets.no_ticket_yet') }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ $t('tickets.release') }}</dt>
                    <dd v-if="lookup.response.snapshot">
                        <p>
                            {{
                                $t(`tickets.${lookup.response.release}_release`)
                            }}
                        </p>
                        <i18n-t
                            keypath="tickets.release_pulled_on"
                            tag="p"
                            scope="global"
                        >
                            <template #date>
                                <DateTime
                                    :date="lookup.response.snapshot.pulled_at"
                                />
                            </template>
                        </i18n-t>
                        <Link
                            :as="NeLink"
                            :href="`/snapshots/${lookup.response.snapshot.id}`"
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
                v-if="lookup.response.ticket_override"
                size="lg"
                class="mt-6"
                :disabled="lookup.processing"
                @click="editTicket(lookup.response.ticket_override)"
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
                :disabled="lookup.processing"
                @click="createTicket(lookup.response.system_key)"
            >
                <template #prefix>
                    <FontAwesomeIcon :icon="faCirclePlus" aria-hidden="true" />
                </template>
                {{ $t('tickets.create_fixed_ticket') }}
            </NeButton>
        </div>
    </NeSideDrawer>
</template>
