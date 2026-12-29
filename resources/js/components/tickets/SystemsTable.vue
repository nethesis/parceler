<script lang="ts">
export type MySystem = {
    system_key: string;
    name: string;
    fqdn: string | null;
    organization: string;
    version: string;
    /** The fixed ticket it already has */
    ticket: number | null;
};
</script>

<script setup lang="ts">
import {
    NeCheckbox,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';

const props = defineProps<{
    systems: MySystem[];
    total: number;
    currentPage: number;
    pageSize: number;
}>();

const emit = defineEmits<{
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

/** The selected systems, the ones of the other pages included */
const selected = defineModel<MySystem[]>('selected', { required: true });

function isSelected(system: MySystem) {
    return selected.value.some(
        ({ system_key }) => system_key === system.system_key,
    );
}

function select(system: MySystem, isChecked: boolean) {
    selected.value = isChecked
        ? [...selected.value, system]
        : selected.value.filter(
              ({ system_key }) => system_key !== system.system_key,
          );
}

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('systems.title')" card-breakpoint="xl">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('tickets.fqdn') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.organization') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.system_key') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('systems.version') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('tickets.ticket') }}</NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="system in systems" :key="system.system_key">
                <NeTableCell
                    :data-label="$t('tickets.fqdn')"
                    class="wrap-anywhere"
                >
                    <NeCheckbox
                        :label="system.fqdn ?? system.name"
                        :model-value="isSelected(system)"
                        :disabled="system.ticket !== null"
                        @update:model-value="
                            (isChecked: boolean) => select(system, isChecked)
                        "
                    />
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('tickets.organization')"
                    class="wrap-anywhere"
                >
                    {{ system.organization }}
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('tickets.system_key')"
                    class="break-all"
                >
                    {{ system.system_key }}
                </NeTableCell>
                <NeTableCell :data-label="$t('systems.version')">
                    {{ system.version || '-' }}
                </NeTableCell>
                <NeTableCell :data-label="$t('tickets.ticket')">
                    {{ system.ticket ?? '-' }}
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
