<script lang="ts">
export type Rollout = {
    repository: string;
    pulled_at: string;
    status: 'rolling' | 'held' | 'complete' | 'rolled_back';
    percentage: number;
    steps: { percentage: number; reached_at: string | null }[];
};
</script>

<script setup lang="ts">
import { faCirclePause, faCirclePlay } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { NeButton, NeCard } from '@nethesis/vue-components';
import VisAxis from '@unovis/vue/components/axis';
import VisStackedBar from '@unovis/vue/components/stacked-bar';
import VisXYContainer from '@unovis/vue/containers/xy-container';

import DateTime from '@/components/common/DateTime.vue';

const props = defineProps<{
    rollout: Rollout;
    processing: boolean;
}>();

const emit = defineEmits<{
    hold: [];
    resume: [];
}>();

const reachedAndLeft = [
    (rollout: Rollout) => rollout.percentage,
    (rollout: Rollout) => 100 - rollout.percentage,
];

function formatStep(percentage: number | Date) {
    const step = props.rollout.steps.find(
        (step) => step.percentage === percentage,
    );
    const day = step?.reached_at
        ? new Intl.DateTimeFormat(navigator.language, {
              day: 'numeric',
              month: 'short',
          }).format(new Date(step.reached_at))
        : '-';
    return `${percentage}%\n${day}`;
}
</script>

<template>
    <NeCard :title="$t('releases.latest_rollout')">
        <i18n-t
            keypath="releases.latest_rollout_description"
            tag="p"
            scope="global"
            class="mb-3 text-tertiary-neutral"
        >
            <template #date><DateTime :date="rollout.pulled_at" /></template>
        </i18n-t>
        <p class="mb-3 flex items-baseline gap-2">
            <span class="text-3xl font-medium text-primary-neutral">
                {{ rollout.percentage }}%
            </span>
            {{ $t(`releases.status_${rollout.status}`) }}
        </p>
        <VisXYContainer
            class="chart"
            :data="[rollout]"
            :height="64"
            :x-domain="[0, 100]"
            :aria-label="$t('releases.latest_rollout')"
        >
            <VisStackedBar
                orientation="horizontal"
                :x="0"
                :y="reachedAndLeft"
                :color="['var(--vis-color0)', 'var(--chart-track-color)']"
                :bar-width="16"
                :rounded-corners="4"
            />
            <VisAxis
                type="x"
                :grid-line="false"
                :domain-line="false"
                :tick-values="rollout.steps.map((step) => step.percentage)"
                :tick-format="formatStep"
                tick-text-hide-overlapping
            />
        </VisXYContainer>
        <NeButton
            v-if="rollout.status === 'rolling'"
            class="mt-4"
            :loading="processing"
            :disabled="processing"
            @click="emit('hold')"
        >
            <template #prefix>
                <FontAwesomeIcon :icon="faCirclePause" aria-hidden="true" />
            </template>
            {{ $t('releases.hold_release') }}
        </NeButton>
        <NeButton
            v-else-if="rollout.status === 'held'"
            class="mt-4"
            :loading="processing"
            :disabled="processing"
            @click="emit('resume')"
        >
            <template #prefix>
                <FontAwesomeIcon :icon="faCirclePlay" aria-hidden="true" />
            </template>
            {{ $t('releases.resume_release') }}
        </NeButton>
    </NeCard>
</template>
