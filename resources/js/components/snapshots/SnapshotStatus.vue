<script lang="ts">
export type SnapshotState = 'pulling' | 'ready' | 'unreachable' | 'deleted';
</script>

<script setup lang="ts">
import {
    faCircleArrowDown,
    faCircleCheck,
    faCircleXmark,
    faTrash,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

defineProps<{
    state: SnapshotState;
}>();

const icons = {
    pulling: { icon: faCircleArrowDown, color: 'text-tertiary-neutral' },
    ready: {
        icon: faCircleCheck,
        color: 'text-green-700 dark:text-green-500',
    },
    unreachable: { icon: faCircleXmark, color: 'text-tertiary-neutral' },
    deleted: { icon: faTrash, color: 'text-tertiary-neutral' },
};
</script>

<template>
    <span class="inline-flex items-center gap-2">
        <FontAwesomeIcon
            :icon="icons[state].icon"
            :class="['size-4 shrink-0', icons[state].color]"
            aria-hidden="true"
        />
        {{ $t(`snapshots.status_${state}`) }}
    </span>
</template>
