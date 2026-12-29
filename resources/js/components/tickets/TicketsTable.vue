<script lang="ts">
export type Ticket = {
    id: number;
    system_id: string;
    /** From My, null when the ticket was typed by hand or the system has none */
    fqdn: string | null;
    organization: string | null;
    ticket: number;
    description: string | null;
};
</script>

<script setup lang="ts">
import {
    faCircleCheck,
    faCircleXmark,
    faPenToSquare,
    faTrash,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    NeDropdown,
    type NeDropdownItem,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    tickets: Ticket[];
    total: number;
    currentPage: number;
    pageSize: number;
    rolloutPercentage: number | null;
}>();

const emit = defineEmits<{
    edit: [ticket: Ticket];
    delete: [ticket: Ticket];
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

const { t } = useI18n();

function menuItems(ticket: Ticket): NeDropdownItem[] {
    return [
        {
            id: 'edit',
            label: t('common.edit'),
            icon: faPenToSquare,
            action: () => emit('edit', ticket),
        },
        {
            id: 'delete',
            label: t('common.delete'),
            icon: faTrash,
            danger: true,
            action: () => emit('delete', ticket),
        },
    ];
}

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('tickets.title')" card-breakpoint="xl">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('tickets.system_key') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.fqdn') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.organization') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.ticket') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.rollout') }}</NeTableHeadCell>
            <NeTableHeadCell>
                {{ $t('tickets.ticket_description') }}
            </NeTableHeadCell>
            <NeTableHeadCell>
                <!-- no header for actions -->
            </NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="ticket in tickets" :key="ticket.id">
                <NeTableCell
                    :data-label="$t('tickets.system_key')"
                    class="break-all"
                >
                    {{ ticket.system_id }}
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('tickets.fqdn')"
                    class="wrap-anywhere"
                >
                    {{ ticket.fqdn ?? '-' }}
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('tickets.organization')"
                    class="wrap-anywhere"
                >
                    {{ ticket.organization ?? '-' }}
                </NeTableCell>
                <NeTableCell :data-label="$t('tickets.ticket')">
                    {{ ticket.ticket }}
                </NeTableCell>
                <NeTableCell :data-label="$t('tickets.rollout')">
                    <template v-if="rolloutPercentage === null">-</template>
                    <span
                        v-else-if="ticket.ticket <= rolloutPercentage"
                        class="inline-flex items-center gap-2"
                    >
                        <FontAwesomeIcon
                            :icon="faCircleCheck"
                            class="size-4 shrink-0 text-green-700 dark:text-green-500"
                            aria-hidden="true"
                        />
                        {{ $t('tickets.reached') }}
                    </span>
                    <span v-else class="inline-flex items-center gap-2">
                        <FontAwesomeIcon
                            :icon="faCircleXmark"
                            class="size-4 shrink-0 text-tertiary-neutral"
                            aria-hidden="true"
                        />
                        {{ $t('tickets.not_reached') }}
                    </span>
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('tickets.ticket_description')"
                    class="wrap-anywhere"
                >
                    {{ ticket.description ?? '-' }}
                </NeTableCell>
                <NeTableCell :data-label="$t('common.actions')">
                    <div class="-ml-2.5 flex xl:ml-0 xl:justify-end">
                        <NeDropdown
                            :items="menuItems(ticket)"
                            align-to-right
                            :open-menu-aria-label="$t('common.open_menu')"
                        />
                    </div>
                </NeTableCell>
            </NeTableRow>
        </NeTableBody>
        <template #paginator>
            <NePaginator
                :current-page="currentPage"
                :total-rows="total"
                :page-size="pageSize"
                :page-sizes="[5, 10, 25, 50, 100]"
                :previous-label="$t('common.previous_page')"
                :next-label="$t('common.next_page')"
                :nav-pagination-label="$t('common.pagination')"
                :range-of-total-label="$t('common.range_of_total')"
                :page-size-label="$t('common.page_size')"
                @select-page="(page) => emit('selectPage', page)"
                @select-page-size="selectPageSize"
            />
        </template>
    </NeTable>
</template>
