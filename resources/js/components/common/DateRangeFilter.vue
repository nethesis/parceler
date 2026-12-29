<script setup lang="ts">
import { NeDateRangeFilter } from '@nethesis/vue-components';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps<{
    label: string;
}>();

/** The first and last day, as yyyy-MM-dd */
const range = defineModel<[string, string] | null>({ required: true });

const { t } = useI18n();

const presets = computed(() => [
    { label: t('common.last_7_days'), value: () => lastDays(7) },
    { label: t('common.last_30_days'), value: () => lastDays(30) },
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
</script>

<template>
    <NeDateRangeFilter
        v-model="range"
        :label="label"
        :presets="presets"
        :max="toDay(new Date())"
    />
</template>
