<script lang="ts">
/** Formats a UTC date in the language and timezone of the browser, or in the given timezone */
export function formatDate(date: string, timeZone?: string) {
    return new Intl.DateTimeFormat(navigator.language, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
    }).format(new Date(date));
}
</script>

<script setup lang="ts">
import { NeTooltip } from '@nethesis/vue-components';

defineProps<{
    date: string;
}>();
</script>

<template>
    <NeTooltip trigger-event="mouseenter focus" :interactive="false">
        <template #trigger>
            <time
                :datetime="date"
                tabindex="0"
                class="rounded-xs focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:focus-visible:ring-primary-300"
            >
                {{ formatDate(date) }}
            </time>
        </template>
        <template #content>
            {{ $t('common.utc_date', { date: formatDate(date, 'UTC') }) }}
        </template>
    </NeTooltip>
</template>
