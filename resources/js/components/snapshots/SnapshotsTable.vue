<script lang="ts">
export type Snapshot = {
    id: number;
    repository: string;
    pulled_at: string;
    state: SnapshotState;
};
</script>

<script setup lang="ts">
import { faEye } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    NeButton,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';

import SnapshotStatus, {
    type SnapshotState,
} from '@/components/snapshots/SnapshotStatus.vue';

const props = defineProps<{
    snapshots: Snapshot[];
    total: number;
    currentPage: number;
    pageSize: number;
}>();

const emit = defineEmits<{
    details: [snapshot: Snapshot];
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

function formatDate(date: string) {
    return new Date(date).toLocaleString('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('snapshots.title')" card-breakpoint="md">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('snapshots.pull_date') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('snapshots.repository') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('snapshots.status') }}</NeTableHeadCell>
            <NeTableHeadCell>
                <!-- no header for actions -->
            </NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="snapshot in snapshots" :key="snapshot.id">
                <NeTableCell :data-label="$t('snapshots.pull_date')">
                    {{ formatDate(snapshot.pulled_at) }}
                </NeTableCell>
                <NeTableCell :data-label="$t('snapshots.repository')">
                    {{ snapshot.repository }}
                </NeTableCell>
                <NeTableCell :data-label="$t('snapshots.status')">
                    <SnapshotStatus :state="snapshot.state" />
                </NeTableCell>
                <NeTableCell :data-label="$t('common.actions')">
                    <div class="-ml-2.5 flex md:ml-0 md:justify-end">
                        <NeButton
                            kind="tertiary"
                            @click="emit('details', snapshot)"
                        >
                            <template #prefix>
                                <FontAwesomeIcon
                                    :icon="faEye"
                                    aria-hidden="true"
                                />
                            </template>
                            {{ $t('common.details') }}
                        </NeButton>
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
