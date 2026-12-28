<script lang="ts">
export type FileChange = 'added' | 'changed' | 'unchanged' | 'removed';

export type SnapshotFile = {
    path: string;
    size: number | null;
    change: FileChange;
};
</script>

<script setup lang="ts">
import {
    faCircleMinus,
    faCirclePlus,
    faEquals,
    faPenToSquare,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    byteFormat1024,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';

const props = defineProps<{
    files: SnapshotFile[];
    total: number;
    currentPage: number;
    pageSize: number;
}>();

const emit = defineEmits<{
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

const changeIcons = {
    added: {
        icon: faCirclePlus,
        color: 'text-green-700 dark:text-green-500',
    },
    changed: {
        icon: faPenToSquare,
        color: 'text-amber-700 dark:text-amber-500',
    },
    unchanged: { icon: faEquals, color: 'text-tertiary-neutral' },
    removed: {
        icon: faCircleMinus,
        color: 'text-rose-700 dark:text-rose-500',
    },
};

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('snapshots.files')" card-breakpoint="md">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('snapshots.path') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('snapshots.size') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('snapshots.change') }}</NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="file in files" :key="file.path">
                <NeTableCell
                    :data-label="$t('snapshots.path')"
                    class="break-all"
                >
                    {{ file.path }}
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('snapshots.size')"
                    class="whitespace-nowrap"
                >
                    {{ file.size === null ? '-' : byteFormat1024(file.size) }}
                </NeTableCell>
                <NeTableCell :data-label="$t('snapshots.change')">
                    <span class="inline-flex items-center gap-2">
                        <FontAwesomeIcon
                            :icon="changeIcons[file.change].icon"
                            :class="[
                                'size-4 shrink-0',
                                changeIcons[file.change].color,
                            ]"
                            aria-hidden="true"
                        />
                        {{ $t(`snapshots.change_${file.change}`) }}
                    </span>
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
