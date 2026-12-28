<script lang="ts">
export type SnapshotFileFilters = {
    search: string;
    versions: string[];
    changes: FileChange[];
};
</script>

<script setup lang="ts">
import {
    NeButton,
    NeDropdownFilterV2,
    type NeDropdownFilterV2Option,
    NeTextInput,
} from '@nethesis/vue-components';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { FileChange } from '@/components/snapshots/SnapshotFilesTable.vue';

const props = defineProps<{
    versions: string[];
    filters: SnapshotFileFilters;
}>();

const emit = defineEmits<{
    filter: [filters: SnapshotFileFilters];
}>();

const { t } = useI18n();

const versionOptions = computed<NeDropdownFilterV2Option[]>(() =>
    props.versions.map((version) => ({ id: version, label: version })),
);
const changeOptions = computed<NeDropdownFilterV2Option[]>(() => [
    { id: 'added', label: t('snapshots.change_added') },
    { id: 'changed', label: t('snapshots.change_changed') },
    { id: 'unchanged', label: t('snapshots.change_unchanged') },
    { id: 'removed', label: t('snapshots.change_removed') },
]);

const search = ref('');
const versionFilter = ref<NeDropdownFilterV2Option[]>([]);
const changeFilter = ref<NeDropdownFilterV2Option[]>([]);
let lastFilters = '';

const isFiltered = computed(
    () =>
        search.value !== '' ||
        versionFilter.value.length > 0 ||
        changeFilter.value.length > 0,
);

watch(
    () => props.filters,
    (filters) => {
        // the answer to our own filters must not overwrite what is typed meanwhile
        if (JSON.stringify(filters) === lastFilters) {
            return;
        }
        lastFilters = JSON.stringify(filters);
        search.value = filters.search;
        versionFilter.value = versionOptions.value.filter((option) =>
            filters.versions.includes(option.id),
        );
        changeFilter.value = changeOptions.value.filter((option) =>
            filters.changes.includes(option.id as FileChange),
        );
    },
    { immediate: true },
);

watchDebounced(search, applyFilters, { debounce: 300 });
watch([versionFilter, changeFilter], applyFilters);

function applyFilters() {
    const filters: SnapshotFileFilters = {
        search: search.value,
        versions: versionFilter.value.map((option) => option.id),
        changes: changeFilter.value.map((option) => option.id as FileChange),
    };
    if (JSON.stringify(filters) !== lastFilters) {
        lastFilters = JSON.stringify(filters);
        emit('filter', filters);
    }
}

function resetFilters() {
    search.value = '';
    versionFilter.value = [];
    changeFilter.value = [];
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-4">
        <NeTextInput
            v-model.trim="search"
            is-search
            :placeholder="$t('snapshots.filter_files')"
            :aria-label="$t('snapshots.filter_files')"
            :clear-search-label="$t('common.clear_search')"
            class="max-w-48 sm:max-w-sm"
        />
        <NeDropdownFilterV2
            v-model="versionFilter"
            kind="checkbox"
            :label="$t('snapshots.version')"
            :options="versionOptions"
            :clear-filter-label="$t('common.clear_selection')"
            :open-menu-aria-label="$t('common.open_filter')"
            :no-options-label="$t('common.no_options')"
            :more-options-hidden-label="$t('common.more_options_hidden')"
            :clear-search-label="$t('common.clear_search')"
        />
        <NeDropdownFilterV2
            v-model="changeFilter"
            kind="checkbox"
            :label="$t('snapshots.change')"
            :options="changeOptions"
            :clear-filter-label="$t('common.clear_selection')"
            :open-menu-aria-label="$t('common.open_filter')"
            :no-options-label="$t('common.no_options')"
            :more-options-hidden-label="$t('common.more_options_hidden')"
            :clear-search-label="$t('common.clear_search')"
        />
        <NeButton kind="tertiary" :disabled="!isFiltered" @click="resetFilters">
            {{ $t('common.reset_filters') }}
        </NeButton>
    </div>
</template>
