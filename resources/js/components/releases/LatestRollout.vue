<script lang="ts">
export type Rollout = {
    pulled_at: string;
    status: 'rolling' | 'held' | 'complete' | 'rolled_back';
    percentage: number;
    steps: { percentage: number; reached_at: string | null }[];
};
</script>

<script setup lang="ts">
import { NeCard } from '@nethesis/vue-components';
import VisAxis from '@unovis/vue/components/axis';
import VisStackedBar from '@unovis/vue/components/stacked-bar';
import VisXYContainer from '@unovis/vue/containers/xy-container';

const props = defineProps<{
    rollout: Rollout;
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
        ? new Date(step.reached_at).toLocaleDateString('en-GB', {
              day: 'numeric',
              month: 'short',
          })
        : '-';
    return `${percentage}%\n${day}`;
}

function formatDate(date: string) {
    return new Date(date).toLocaleString('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <NeCard
        :title="$t('releases.latest_rollout')"
        :description="
            $t('releases.latest_rollout_description', {
                date: formatDate(rollout.pulled_at),
            })
        "
    >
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
    </NeCard>
</template>
