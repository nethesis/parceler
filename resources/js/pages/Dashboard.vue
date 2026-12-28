<script setup lang="ts">
import {
    faArrowRotateLeft,
    faBoxesStacked,
    faCircleCheck,
    faCirclePause,
    faCirclePlay,
    faClock,
    faStairs,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { NeCard, NeHeading, NeLink } from '@nethesis/vue-components';

import DateTime from '@/components/common/DateTime.vue';
import type { Rollout } from '@/components/releases/LatestRollout.vue';
import AppShell from '@/components/shell/AppShell.vue';

defineOptions({ layout: AppShell });

defineProps<{
    rollout: Omit<Rollout, 'repository' | 'steps'> | null;
    nextStep: { percentage: number; at: string } | null;
    waiting: { pulled_at: string } | null;
}>();

const page = usePage();

const statusIcons = {
    rolling: {
        icon: faCirclePlay,
        color: 'text-tertiary-neutral',
    },
    held: {
        icon: faCirclePause,
        color: 'text-amber-700 dark:text-amber-500',
    },
    complete: {
        icon: faCircleCheck,
        color: 'text-green-700 dark:text-green-500',
    },
    rolled_back: {
        icon: faArrowRotateLeft,
        color: 'text-amber-700 dark:text-amber-500',
    },
};
</script>

<template>
    <div>
        <Head :title="$t('dashboard.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('dashboard.title') }}</NeHeading>
        <p class="mb-8 text-tertiary-neutral">
            {{ $t('dashboard.welcome', { name: page.props.auth.user?.name }) }}
        </p>
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <NeCard>
                <template #title>
                    <span
                        class="flex items-center gap-2 text-base text-secondary-neutral"
                    >
                        <FontAwesomeIcon
                            :icon="faBoxesStacked"
                            aria-hidden="true"
                        />
                        {{ $t('releases.latest_rollout') }}
                    </span>
                </template>
                <template v-if="rollout">
                    <p class="flex items-center gap-2">
                        <span class="text-3xl font-medium text-primary-neutral">
                            {{ rollout.percentage }}%
                        </span>
                        <FontAwesomeIcon
                            :icon="statusIcons[rollout.status].icon"
                            :class="[
                                'size-4 shrink-0',
                                statusIcons[rollout.status].color,
                            ]"
                            aria-hidden="true"
                        />
                        {{ $t(`releases.status_${rollout.status}`) }}
                    </p>
                    <i18n-t
                        keypath="releases.latest_rollout_description"
                        tag="p"
                        scope="global"
                        class="mt-2"
                    >
                        <template #date>
                            <DateTime :date="rollout.pulled_at" />
                        </template>
                    </i18n-t>
                    <Link :as="NeLink" href="/releases" class="mt-4 block">
                        {{ $t('dashboard.go_to_releases') }}
                    </Link>
                </template>
                <p v-else>{{ $t('dashboard.no_releases') }}</p>
            </NeCard>
            <NeCard>
                <template #title>
                    <span
                        class="flex items-center gap-2 text-base text-secondary-neutral"
                    >
                        <FontAwesomeIcon :icon="faStairs" aria-hidden="true" />
                        {{ $t('dashboard.next_step') }}
                    </span>
                </template>
                <template v-if="nextStep">
                    <p class="text-3xl font-medium text-primary-neutral">
                        {{ nextStep.percentage }}%
                    </p>
                    <i18n-t
                        :keypath="
                            rollout?.status === 'rolling'
                                ? 'dashboard.next_step_description'
                                : 'dashboard.next_step_starts_waiting'
                        "
                        tag="p"
                        scope="global"
                        class="mt-2"
                    >
                        <template #date>
                            <DateTime :date="nextStep.at" />
                        </template>
                    </i18n-t>
                </template>
                <p v-else-if="rollout?.status === 'held'">
                    {{ $t('dashboard.next_step_held') }}
                </p>
                <p v-else>{{ $t('dashboard.no_next_step') }}</p>
            </NeCard>
            <NeCard>
                <template #title>
                    <span
                        class="flex items-center gap-2 text-base text-secondary-neutral"
                    >
                        <FontAwesomeIcon :icon="faClock" aria-hidden="true" />
                        {{ $t('dashboard.waiting_release') }}
                    </span>
                </template>
                <i18n-t
                    v-if="waiting"
                    keypath="dashboard.waiting_release_description"
                    tag="p"
                    scope="global"
                >
                    <template #date>
                        <DateTime :date="waiting.pulled_at" />
                    </template>
                </i18n-t>
                <p v-else>{{ $t('dashboard.no_waiting_release') }}</p>
            </NeCard>
        </div>
    </div>
</template>
