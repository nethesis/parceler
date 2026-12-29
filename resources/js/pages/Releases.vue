<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { NeHeading } from '@nethesis/vue-components';
import { ref } from 'vue';

import LatestRollout, {
    type Rollout,
    type WaitingRelease,
} from '@/components/releases/LatestRollout.vue';
import OverrideReleaseModal from '@/components/releases/OverrideReleaseModal.vue';
import PastReleases, {
    type PastRelease,
    type PastReleaseFilters,
} from '@/components/releases/PastReleases.vue';
import PushReleaseModal from '@/components/releases/PushReleaseModal.vue';
import RollbackReleaseModal from '@/components/releases/RollbackReleaseModal.vue';
import AppShell from '@/components/shell/AppShell.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    releases: {
        data: PastRelease[];
        total: number;
        current_page: number;
        per_page: number;
    };
    filters: PastReleaseFilters;
    rollout: Rollout | null;
    waiting: WaitingRelease | null;
}>();

const rolloutForm = useForm({});
const openModal = ref<'push' | 'rollback' | 'override' | null>(null);

function load(filters: PastReleaseFilters, perPage: number, page: number) {
    router.get(
        '/releases',
        {
            statuses: filters.statuses,
            from: filters.from ?? undefined,
            to: filters.to ?? undefined,
            timezone: filters.from
                ? Intl.DateTimeFormat().resolvedOptions().timeZone
                : undefined,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function holdRelease() {
    rolloutForm.post(`/releases/${props.rollout?.repository}/hold`, {
        preserveScroll: true,
    });
}

function resumeRelease() {
    rolloutForm.post(`/releases/${props.rollout?.repository}/resume`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <div>
        <Head :title="$t('releases.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('releases.title') }}</NeHeading>
        <p class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('releases.description') }}
        </p>
        <LatestRollout
            v-if="props.rollout"
            :rollout="props.rollout"
            :waiting="props.waiting"
            :processing="rolloutForm.processing"
            class="mb-6"
            @hold="holdRelease"
            @resume="resumeRelease"
            @push="openModal = 'push'"
            @rollback="openModal = 'rollback'"
            @override="openModal = 'override'"
        />
        <PastReleases
            :releases="props.releases.data"
            :total="props.releases.total"
            :current-page="props.releases.current_page"
            :page-size="props.releases.per_page"
            :filters="props.filters"
            @filter="(filters) => load(filters, props.releases.per_page, 1)"
            @select-page="
                (page) => load(props.filters, props.releases.per_page, page)
            "
            @select-page-size="(pageSize) => load(props.filters, pageSize, 1)"
        />
        <template v-if="props.rollout">
            <PushReleaseModal
                :is-shown="openModal === 'push'"
                :rollout="props.rollout"
                @close="openModal = null"
            />
            <RollbackReleaseModal
                :is-shown="openModal === 'rollback'"
                :rollout="props.rollout"
                :waiting="props.waiting"
                @close="openModal = null"
            />
            <OverrideReleaseModal
                :is-shown="openModal === 'override'"
                :rollout="props.rollout"
                :waiting="props.waiting"
                @close="openModal = null"
            />
        </template>
    </div>
</template>
