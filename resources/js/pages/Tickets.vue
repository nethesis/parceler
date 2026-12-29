<script setup lang="ts">
import {
    faCirclePlus,
    faMagnifyingGlass,
    faServer,
    faTicket,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, router } from '@inertiajs/vue3';
import { NeButton, NeEmptyState, NeHeading } from '@nethesis/vue-components';
import { computed, ref } from 'vue';

import AppShell from '@/components/shell/AppShell.vue';
import DeleteTicketModal from '@/components/tickets/DeleteTicketModal.vue';
import SystemLookupDrawer from '@/components/tickets/SystemLookupDrawer.vue';
import TicketDrawer from '@/components/tickets/TicketDrawer.vue';
import TicketsFilter, {
    type TicketFilters,
} from '@/components/tickets/TicketsFilter.vue';
import TicketsTable, {
    type Ticket,
} from '@/components/tickets/TicketsTable.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    tickets: {
        data: Ticket[];
        total: number;
        current_page: number;
        per_page: number;
    };
    /** The companies of the tickets, to filter by */
    organizations: string[];
    filters: TicketFilters;
    /** The system to look up, from the URL */
    system: string | null;
    rolloutPercentage: number | null;
}>();

const selectedTicket = ref<Ticket | null>(null);
const newTicketSystemKey = ref<string>();
const isDrawerShown = ref(false);
const isLookupOpen = ref(props.system !== null);
const isDeleteModalShown = ref(false);

const isFiltered = computed(
    () => props.filters.search !== '' || props.filters.organizations.length > 0,
);

function load(filters: TicketFilters, perPage: number, page: number) {
    router.get(
        '/tickets',
        {
            search: filters.search || undefined,
            organizations: filters.organizations,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function setSystem(system: string | null) {
    const url = new URL(window.location.href);
    if (system) {
        url.searchParams.set('system', system);
    } else {
        url.searchParams.delete('system');
    }
    router.replace({
        url: url.pathname + url.search,
        props: (current) => ({ ...current, system }),
        preserveState: true,
        preserveScroll: true,
    });
}

function openDrawer(ticket: Ticket | null, systemKey?: string) {
    selectedTicket.value = ticket;
    newTicketSystemKey.value = systemKey;
    isDrawerShown.value = true;
}

function openDeleteModal(ticket: Ticket) {
    selectedTicket.value = ticket;
    isDeleteModalShown.value = true;
}
</script>

<template>
    <div>
        <Head :title="$t('tickets.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('tickets.title') }}</NeHeading>
        <div class="mb-8 flex flex-wrap items-start justify-between gap-6">
            <p class="max-w-2xl text-tertiary-neutral">
                {{ $t('tickets.description') }}
            </p>
            <div class="flex flex-wrap gap-4">
                <NeButton size="lg" @click="isLookupOpen = true">
                    <template #prefix>
                        <FontAwesomeIcon
                            :icon="faMagnifyingGlass"
                            aria-hidden="true"
                        />
                    </template>
                    {{ $t('tickets.system_lookup') }}
                </NeButton>
                <NeButton size="lg" @click="router.visit('/tickets/systems')">
                    <template #prefix>
                        <FontAwesomeIcon :icon="faServer" aria-hidden="true" />
                    </template>
                    {{ $t('tickets.add_from_my') }}
                </NeButton>
                <NeButton
                    v-if="props.tickets.total || isFiltered"
                    kind="primary"
                    size="lg"
                    @click="openDrawer(null)"
                >
                    <template #prefix>
                        <FontAwesomeIcon
                            :icon="faCirclePlus"
                            aria-hidden="true"
                        />
                    </template>
                    {{ $t('tickets.create_ticket') }}
                </NeButton>
            </div>
        </div>
        <NeEmptyState
            v-if="!props.tickets.total && !isFiltered"
            :icon="faTicket"
            :title="$t('tickets.no_tickets')"
            :description="$t('tickets.no_tickets_description')"
            class="bg-white dark:bg-gray-950"
        >
            <NeButton kind="primary" size="lg" @click="openDrawer(null)">
                <template #prefix>
                    <FontAwesomeIcon :icon="faCirclePlus" aria-hidden="true" />
                </template>
                {{ $t('tickets.create_ticket') }}
            </NeButton>
        </NeEmptyState>
        <div v-else>
            <TicketsFilter
                :organizations="props.organizations"
                :filters="props.filters"
                class="mb-6"
                @filter="(filters) => load(filters, props.tickets.per_page, 1)"
            />
            <NeEmptyState
                v-if="!props.tickets.total"
                :icon="faMagnifyingGlass"
                :title="$t('tickets.no_tickets_found')"
                :description="$t('common.try_changing_filters')"
                class="bg-white dark:bg-gray-950"
            >
                <NeButton
                    kind="tertiary"
                    size="lg"
                    @click="
                        load(
                            { search: '', organizations: [] },
                            props.tickets.per_page,
                            1,
                        )
                    "
                >
                    {{ $t('common.reset_filters') }}
                </NeButton>
            </NeEmptyState>
            <TicketsTable
                v-else
                :tickets="props.tickets.data"
                :total="props.tickets.total"
                :current-page="props.tickets.current_page"
                :page-size="props.tickets.per_page"
                :rollout-percentage="props.rolloutPercentage"
                @edit="(ticket) => openDrawer(ticket)"
                @delete="openDeleteModal"
                @select-page="
                    (page) => load(props.filters, props.tickets.per_page, page)
                "
                @select-page-size="
                    (pageSize) => load(props.filters, pageSize, 1)
                "
            />
        </div>
        <SystemLookupDrawer
            v-model:is-shown="isLookupOpen"
            :system="props.system"
            @update:system="setSystem"
            @create-ticket="(systemKey) => openDrawer(null, systemKey)"
            @edit-ticket="(ticket) => openDrawer(ticket)"
        />
        <TicketDrawer
            :is-shown="isDrawerShown"
            :ticket="selectedTicket"
            :initial-system-key="newTicketSystemKey"
            :rollout-percentage="props.rolloutPercentage"
            @close="isDrawerShown = false"
        />
        <DeleteTicketModal
            :is-shown="isDeleteModalShown"
            :ticket="selectedTicket"
            @close="isDeleteModalShown = false"
        />
    </div>
</template>
