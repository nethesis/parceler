<script setup lang="ts">
import { faCamera } from '@fortawesome/free-solid-svg-icons';
import { Head, router } from '@inertiajs/vue3';
import { NeEmptyState, NeHeading } from '@nethesis/vue-components';

import AppShell from '@/components/shell/AppShell.vue';
import SnapshotsTable, {
    type Snapshot,
} from '@/components/snapshots/SnapshotsTable.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    snapshots: {
        data: Snapshot[];
        total: number;
        current_page: number;
        per_page: number;
    };
}>();

function load(perPage: number, page: number) {
    router.get(
        '/snapshots',
        {
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function openSnapshot(snapshot: Snapshot) {
    router.get(`/snapshots/${snapshot.id}`);
}
</script>

<template>
    <div>
        <Head :title="$t('snapshots.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('snapshots.title') }}</NeHeading>
        <p class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('snapshots.description') }}
        </p>
        <NeEmptyState
            v-if="!props.snapshots.total"
            :icon="faCamera"
            :title="$t('snapshots.no_snapshots')"
            :description="$t('snapshots.no_snapshots_description')"
            class="bg-white dark:bg-gray-950"
        />
        <SnapshotsTable
            v-else
            :snapshots="props.snapshots.data"
            :total="props.snapshots.total"
            :current-page="props.snapshots.current_page"
            :page-size="props.snapshots.per_page"
            @details="openSnapshot"
            @select-page="(page) => load(props.snapshots.per_page, page)"
            @select-page-size="(pageSize) => load(pageSize, 1)"
        />
    </div>
</template>
