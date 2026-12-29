<script lang="ts">
export type TicketFilters = {
    search: string;
    organizations: string[];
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

const props = defineProps<{
    organizations: string[];
    filters: TicketFilters;
}>();

const emit = defineEmits<{
    filter: [filters: TicketFilters];
}>();

const organizationOptions = computed(() => toOptions(props.organizations));

const search = ref('');
const organizationFilter = ref<NeDropdownFilterV2Option[]>([]);
let lastFilters = '';

const isFiltered = computed(
    () => search.value !== '' || organizationFilter.value.length > 0,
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
        organizationFilter.value = toOptions(filters.organizations);
    },
    { immediate: true },
);

watchDebounced(search, applyFilters, { debounce: 300 });
watch(organizationFilter, applyFilters);

function toOptions(organizations: string[]): NeDropdownFilterV2Option[] {
    return organizations.map((name) => ({ id: name, label: name }));
}

function applyFilters() {
    const filters: TicketFilters = {
        search: search.value,
        organizations: organizationFilter.value.map(({ id }) => id),
    };
    if (JSON.stringify(filters) !== lastFilters) {
        lastFilters = JSON.stringify(filters);
        emit('filter', filters);
    }
}

function resetFilters() {
    search.value = '';
    organizationFilter.value = [];
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-4">
        <NeTextInput
            v-model.trim="search"
            is-search
            :placeholder="$t('tickets.filter_tickets')"
            :aria-label="$t('tickets.filter_tickets')"
            :clear-search-label="$t('common.clear_search')"
            class="max-w-48 sm:max-w-sm"
        />
        <NeDropdownFilterV2
            v-model="organizationFilter"
            kind="checkbox"
            :label="$t('tickets.organization')"
            :options="organizationOptions"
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
