<script setup lang="ts">
import {
    faAngleRight,
    faCamera,
    faMagnifyingGlass,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    NeButton,
    NeEmptyState,
    NeHeading,
    NeLink,
} from '@nethesis/vue-components';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

import DateTime, { formatDate } from '@/components/common/DateTime.vue';
import AppShell from '@/components/shell/AppShell.vue';
import SnapshotFilesFilter, {
    type SnapshotFileFilters,
} from '@/components/snapshots/SnapshotFilesFilter.vue';
import SnapshotFilesTable, {
    type SnapshotFile,
} from '@/components/snapshots/SnapshotFilesTable.vue';
import type { Snapshot } from '@/components/snapshots/SnapshotsTable.vue';
import SnapshotStatus from '@/components/snapshots/SnapshotStatus.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    snapshot: Snapshot;
    previousPulledAt: string | null;
    files: {
        data: SnapshotFile[];
        total: number;
        current_page: number;
        per_page: number;
    };
    versions: string[];
    filters: SnapshotFileFilters;
}>();

const { t } = useI18n();

const name = computed(() =>
    t('snapshots.snapshot_name', {
        repository: props.snapshot.repository,
        date: formatDate(props.snapshot.pulled_at),
    }),
);
const isFiltered = computed(
    () =>
        props.filters.search !== '' ||
        props.filters.versions.length > 0 ||
        props.filters.changes.length > 0,
);

function load(filters: SnapshotFileFilters, perPage: number, page: number) {
    router.get(
        `/snapshots/${props.snapshot.id}`,
        {
            search: filters.search || undefined,
            versions: filters.versions,
            changes: filters.changes,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters() {
    load({ search: '', versions: [], changes: [] }, props.files.per_page, 1);
}
</script>

<template>
    <div>
        <Head :title="name" />
        <nav
            :aria-label="$t('common.breadcrumb')"
            class="mb-7 flex items-center gap-2 text-xs"
        >
            <Link :as="NeLink" href="/snapshots" class="text-xs">
                {{ $t('snapshots.title') }}
            </Link>
            <FontAwesomeIcon
                :icon="faAngleRight"
                class="text-tertiary-neutral"
                aria-hidden="true"
            />
            <span aria-current="page" class="text-tertiary-neutral">
                {{ name }}
            </span>
        </nav>
        <NeHeading tag="h3" class="mb-2">
            <i18n-t keypath="snapshots.snapshot_name" scope="global">
                <template #repository>{{ snapshot.repository }}</template>
                <template #date>
                    <DateTime :date="snapshot.pulled_at" />
                </template>
            </i18n-t>
        </NeHeading>
        <p class="mb-2 text-sm"><SnapshotStatus :state="snapshot.state" /></p>
        <i18n-t
            v-if="previousPulledAt"
            keypath="snapshots.compared_with"
            tag="p"
            scope="global"
            class="mb-8 max-w-2xl text-tertiary-neutral"
        >
            <template #date><DateTime :date="previousPulledAt" /></template>
        </i18n-t>
        <p v-else class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('snapshots.first_snapshot') }}
        </p>
        <NeEmptyState
            v-if="!files.total && !isFiltered"
            :icon="faCamera"
            :title="$t('snapshots.no_files')"
            :description="$t('snapshots.no_files_description')"
            class="bg-white dark:bg-gray-950"
        />
        <div v-else>
            <SnapshotFilesFilter
                :versions="versions"
                :filters="filters"
                class="mb-6"
                @filter="(filters) => load(filters, files.per_page, 1)"
            />
            <NeEmptyState
                v-if="!files.total"
                :icon="faMagnifyingGlass"
                :title="$t('snapshots.no_files_found')"
                :description="$t('common.try_changing_filters')"
                class="bg-white dark:bg-gray-950"
            >
                <NeButton kind="tertiary" size="lg" @click="resetFilters">
                    {{ $t('common.reset_filters') }}
                </NeButton>
            </NeEmptyState>
            <SnapshotFilesTable
                v-else
                :files="files.data"
                :total="files.total"
                :current-page="files.current_page"
                :page-size="files.per_page"
                @select-page="(page) => load(filters, files.per_page, page)"
                @select-page-size="(pageSize) => load(filters, pageSize, 1)"
            />
        </div>
    </div>
</template>
