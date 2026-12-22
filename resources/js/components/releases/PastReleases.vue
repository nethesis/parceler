<script lang="ts">
export type PastReleaseStatus =
    'complete' | 'rolled_back' | 'overridden' | 'replaced';

export type PastRelease = {
    id: number;
    pulled_at: string;
    status: PastReleaseStatus;
    percentage: number | null;
    ended_at: string | null;
};

export type PastReleaseFilters = {
    statuses: PastReleaseStatus[];
    from: string | null;
    to: string | null;
};
</script>

<script setup lang="ts">
import {
    faArrowRotateLeft,
    faBoxesStacked,
    faCircleCheck,
    faForwardStep,
    faMagnifyingGlass,
    faRightLeft,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    NeButton,
    NeDateRangeFilter,
    NeDropdownFilterV2,
    type NeDropdownFilterV2Option,
    NeEmptyState,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    releases: PastRelease[];
    total: number;
    currentPage: number;
    pageSize: number;
    filters: PastReleaseFilters;
}>();

const emit = defineEmits<{
    filter: [filters: PastReleaseFilters];
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

const { t } = useI18n();

const statusIcons = {
    complete: {
        icon: faCircleCheck,
        color: 'text-green-700 dark:text-green-500',
    },
    rolled_back: {
        icon: faArrowRotateLeft,
        color: 'text-amber-700 dark:text-amber-500',
    },
    overridden: {
        icon: faRightLeft,
        color: 'text-amber-700 dark:text-amber-500',
    },
    replaced: {
        icon: faForwardStep,
        color: 'text-tertiary-neutral',
    },
};

const statusOptions = computed<NeDropdownFilterV2Option[]>(() => [
    { id: 'complete', label: t('releases.status_complete') },
    { id: 'rolled_back', label: t('releases.status_rolled_back') },
    { id: 'overridden', label: t('releases.status_overridden') },
    { id: 'replaced', label: t('releases.status_replaced') },
]);

const statusFilter = ref(
    statusOptions.value.filter((option) =>
        props.filters.statuses.includes(option.id as PastReleaseStatus),
    ),
);
const pullDateFilter = ref<[string, string] | null>(
    props.filters.from && props.filters.to
        ? [props.filters.from, props.filters.to]
        : null,
);
const isFiltered = computed(
    () => statusFilter.value.length > 0 || pullDateFilter.value !== null,
);

watch([statusFilter, pullDateFilter], () => {
    emit('filter', {
        statuses: statusFilter.value.map(
            (option) => option.id as PastReleaseStatus,
        ),
        from: pullDateFilter.value?.[0] ?? null,
        to: pullDateFilter.value?.[1] ?? null,
    });
});

const pullDatePresets = computed(() => [
    { label: t('releases.last_7_days'), value: () => lastDays(7) },
    { label: t('releases.last_30_days'), value: () => lastDays(30) },
]);

function lastDays(days: number): [string, string] {
    const first = new Date();
    first.setDate(first.getDate() - days + 1);
    return [toDay(first), toDay(new Date())];
}

function toDay(date: Date) {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${date.getFullYear()}-${month}-${day}`;
}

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

function resetFilters() {
    statusFilter.value = [];
    pullDateFilter.value = null;
}
</script>

<template>
    <NeEmptyState
        v-if="!total && !isFiltered"
        :icon="faBoxesStacked"
        :title="$t('releases.no_past_releases')"
        :description="$t('releases.no_past_releases_description')"
        class="bg-white dark:bg-gray-950"
    />
    <div v-else>
        <div class="mb-6 flex flex-wrap items-center gap-4">
            <NeDropdownFilterV2
                v-model="statusFilter"
                kind="checkbox"
                :label="$t('releases.status')"
                :options="statusOptions"
                :clear-filter-label="$t('common.clear_selection')"
                :open-menu-aria-label="$t('common.open_filter')"
                :no-options-label="$t('common.no_options')"
                :more-options-hidden-label="$t('common.more_options_hidden')"
                :clear-search-label="$t('common.clear_search')"
            />
            <NeDateRangeFilter
                v-model="pullDateFilter"
                :label="$t('releases.pull_date')"
                :presets="pullDatePresets"
                :max="toDay(new Date())"
                locale="en-GB"
            />
            <NeButton
                kind="tertiary"
                :disabled="!isFiltered"
                @click="resetFilters"
            >
                {{ $t('common.reset_filters') }}
            </NeButton>
        </div>
        <NeEmptyState
            v-if="!total"
            :icon="faMagnifyingGlass"
            :title="$t('releases.no_past_releases_found')"
            :description="$t('common.try_changing_filters')"
            class="bg-white dark:bg-gray-950"
        >
            <NeButton kind="tertiary" size="lg" @click="resetFilters">
                {{ $t('common.reset_filters') }}
            </NeButton>
        </NeEmptyState>
        <NeTable
            v-else
            :aria-label="$t('releases.past_releases')"
            card-breakpoint="md"
        >
            <NeTableHead>
                <NeTableHeadCell>
                    {{ $t('releases.pull_date') }}
                </NeTableHeadCell>
                <NeTableHeadCell>{{ $t('releases.status') }}</NeTableHeadCell>
                <NeTableHeadCell>
                    {{ $t('releases.machines_reached') }}
                </NeTableHeadCell>
                <NeTableHeadCell>{{ $t('releases.ended') }}</NeTableHeadCell>
            </NeTableHead>
            <NeTableBody>
                <NeTableRow v-for="release in releases" :key="release.id">
                    <NeTableCell :data-label="$t('releases.pull_date')">
                        {{ formatDate(release.pulled_at) }}
                    </NeTableCell>
                    <NeTableCell :data-label="$t('releases.status')">
                        <span class="inline-flex items-center gap-2">
                            <FontAwesomeIcon
                                :icon="statusIcons[release.status].icon"
                                :class="[
                                    'size-4 shrink-0',
                                    statusIcons[release.status].color,
                                ]"
                                aria-hidden="true"
                            />
                            {{ $t(`releases.status_${release.status}`) }}
                        </span>
                    </NeTableCell>
                    <NeTableCell :data-label="$t('releases.machines_reached')">
                        {{
                            release.percentage === null
                                ? '-'
                                : `${release.percentage}%`
                        }}
                    </NeTableCell>
                    <NeTableCell :data-label="$t('releases.ended')">
                        {{
                            release.ended_at
                                ? formatDate(release.ended_at)
                                : '-'
                        }}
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
    </div>
</template>
