<script setup lang="ts">
import {
    faCirclePlus,
    faMagnifyingGlass,
    faTicket,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, router, useForm } from '@inertiajs/vue3';
import { NeButton, NeEmptyState, NeHeading } from '@nethesis/vue-components';
import { ref } from 'vue';

import AppShell from '@/components/shell/AppShell.vue';
import DeleteTicketModal from '@/components/tickets/DeleteTicketModal.vue';
import TicketDrawer, {
    type TicketValues,
} from '@/components/tickets/TicketDrawer.vue';
import TicketsFilter from '@/components/tickets/TicketsFilter.vue';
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
    search: string | null;
    rolloutPercentage: number | null;
}>();

const selectedTicket = ref<Ticket | null>(null);
const isDrawerShown = ref(false);
const isDeleteModalShown = ref(false);

const saveForm = useForm<TicketValues>({
    system_id: '',
    ticket: '',
    description: '',
});
const deleteForm = useForm({});

function load(search: string | null, perPage: number, page: number) {
    router.get(
        '/tickets',
        {
            search: search || undefined,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function openDrawer(ticket: Ticket | null) {
    selectedTicket.value = ticket;
    saveForm.clearErrors();
    isDrawerShown.value = true;
}

function openDeleteModal(ticket: Ticket) {
    selectedTicket.value = ticket;
    isDeleteModalShown.value = true;
}

function closeDrawer() {
    if (!saveForm.processing) {
        isDrawerShown.value = false;
    }
}

function closeDeleteModal() {
    if (!deleteForm.processing) {
        isDeleteModalShown.value = false;
    }
}

function saveTicket(values: TicketValues) {
    Object.assign(saveForm, values);

    if (selectedTicket.value) {
        saveForm.put(`/tickets/${selectedTicket.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (isDrawerShown.value = false),
        });
        return;
    }

    saveForm.post('/tickets', {
        preserveScroll: true,
        onSuccess: () => (isDrawerShown.value = false),
    });
}

function deleteTicket() {
    deleteForm.delete(`/tickets/${selectedTicket.value?.id}`, {
        preserveScroll: true,
        onSuccess: () => (isDeleteModalShown.value = false),
    });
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
            <NeButton
                v-if="props.tickets.total || props.search"
                kind="primary"
                size="lg"
                @click="openDrawer(null)"
            >
                <template #prefix>
                    <FontAwesomeIcon :icon="faCirclePlus" aria-hidden="true" />
                </template>
                {{ $t('tickets.create_ticket') }}
            </NeButton>
        </div>
        <NeEmptyState
            v-if="!props.tickets.total && !props.search"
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
                :search="props.search ?? ''"
                class="mb-6"
                @filter="(search) => load(search, props.tickets.per_page, 1)"
            />
            <NeEmptyState
                v-if="!props.tickets.total"
                :icon="faMagnifyingGlass"
                :title="$t('tickets.no_tickets_found')"
                :description="$t('common.try_different_words')"
                class="bg-white dark:bg-gray-950"
            >
                <NeButton
                    kind="tertiary"
                    size="lg"
                    @click="load(null, props.tickets.per_page, 1)"
                >
                    {{ $t('common.clear_filter') }}
                </NeButton>
            </NeEmptyState>
            <TicketsTable
                v-else
                :tickets="props.tickets.data"
                :total="props.tickets.total"
                :current-page="props.tickets.current_page"
                :page-size="props.tickets.per_page"
                :rollout-percentage="props.rolloutPercentage"
                @edit="openDrawer"
                @delete="openDeleteModal"
                @select-page="
                    (page) => load(props.search, props.tickets.per_page, page)
                "
                @select-page-size="
                    (pageSize) => load(props.search, pageSize, 1)
                "
            />
        </div>
        <TicketDrawer
            :is-shown="isDrawerShown"
            :ticket="selectedTicket"
            :rollout-percentage="props.rolloutPercentage"
            :errors="saveForm.errors"
            :processing="saveForm.processing"
            @close="closeDrawer"
            @save="saveTicket"
        />
        <DeleteTicketModal
            :is-shown="isDeleteModalShown"
            :ticket="selectedTicket"
            :processing="deleteForm.processing"
            @close="closeDeleteModal"
            @delete="deleteTicket"
        />
    </div>
</template>
