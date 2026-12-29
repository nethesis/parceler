<script lang="ts">
export type Rollout = {
    repository: string;
    pulled_at: string;
    status: 'rolling' | 'held' | 'complete' | 'rolled_back';
    percentage: number;
    steps: { percentage: number; reached_at: string | null }[];
};

export type WaitingRelease = {
    pulled_at: string;
    /** The percentage its rollout starts from */
    first_step: number;
};
</script>

<script setup lang="ts">
import {
    faBackward,
    faCirclePause,
    faCirclePlay,
    faForward,
    faShuffle,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    NeButton,
    NeCard,
    NeDropdown,
    type NeDropdownItem,
} from '@nethesis/vue-components';
import VisAxis from '@unovis/vue/components/axis';
import VisStackedBar from '@unovis/vue/components/stacked-bar';
import VisXYContainer from '@unovis/vue/containers/xy-container';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

import DateTime from '@/components/common/DateTime.vue';

const props = defineProps<{
    rollout: Rollout;
    waiting: WaitingRelease | null;
    processing: boolean;
}>();

const emit = defineEmits<{
    hold: [];
    resume: [];
    push: [];
    rollback: [];
    override: [];
}>();

const { t } = useI18n();

const menuItems = computed<NeDropdownItem[]>(() => [
    {
        id: 'override',
        label: t('releases.override'),
        icon: faShuffle,
        disabled: !props.waiting || props.processing,
        action: () => emit('override'),
    },
    {
        id: 'rollback',
        label: t('releases.rollback'),
        icon: faBackward,
        danger: true,
        disabled: props.processing,
        action: () => emit('rollback'),
    },
]);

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
        <div
            v-if="rollout.status === 'rolling' || rollout.status === 'held'"
            class="mt-4 flex flex-wrap items-center gap-3"
        >
            <NeButton
                v-if="rollout.status === 'rolling'"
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
                v-else
                :loading="processing"
                :disabled="processing"
                @click="emit('resume')"
            >
                <template #prefix>
                    <FontAwesomeIcon :icon="faCirclePlay" aria-hidden="true" />
                </template>
                {{ $t('releases.resume_release') }}
            </NeButton>
            <NeButton :disabled="processing" @click="emit('push')">
                <template #prefix>
                    <FontAwesomeIcon :icon="faForward" aria-hidden="true" />
                </template>
                {{ $t('releases.push_release') }}
            </NeButton>
            <NeDropdown
                :items="menuItems"
                :open-menu-aria-label="$t('common.open_menu')"
            />
        </div>
    </NeCard>
</template>
