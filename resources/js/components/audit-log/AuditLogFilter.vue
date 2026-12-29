<script lang="ts">
export type AuditLogType = 'releases' | 'tickets' | 'users' | 'sign_ins';

export type AuditLogUser = {
    id: string;
    name: string;
};

export type AuditLogFilters = {
    search: string;
    types: AuditLogType[];
    /** The ids of the users, or 'automatic' for what no user did */
    users: string[];
    from: string | null;
    to: string | null;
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

import DateRangeFilter from '@/components/common/DateRangeFilter.vue';

const props = defineProps<{
    /** The users to filter by, deleted ones included */
    users: AuditLogUser[];
    filters: AuditLogFilters;
}>();

const emit = defineEmits<{
    filter: [filters: AuditLogFilters];
}>();

const { t } = useI18n();

const typeOptions = computed<NeDropdownFilterV2Option[]>(() => [
    { id: 'releases', label: t('releases.title') },
    { id: 'tickets', label: t('tickets.title') },
    { id: 'users', label: t('users.title') },
    { id: 'sign_ins', label: t('audit_log.sign_ins') },
]);
const userOptions = computed<NeDropdownFilterV2Option[]>(() => [
    { id: 'automatic', label: t('audit_log.automatic') },
    ...props.users.map(({ id, name }) => ({ id, label: name })),
]);

const search = ref('');
const typeFilter = ref<NeDropdownFilterV2Option[]>([]);
const userFilter = ref<NeDropdownFilterV2Option[]>([]);
const dateFilter = ref<[string, string] | null>(null);
let lastFilters = '';

const isFiltered = computed(
    () =>
        search.value !== '' ||
        typeFilter.value.length > 0 ||
        userFilter.value.length > 0 ||
        dateFilter.value !== null,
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
        typeFilter.value = typeOptions.value.filter(({ id }) =>
            filters.types.includes(id as AuditLogType),
        );
        userFilter.value = userOptions.value.filter(({ id }) =>
            filters.users.includes(id),
        );
        dateFilter.value =
            filters.from && filters.to ? [filters.from, filters.to] : null;
    },
    { immediate: true },
);

watchDebounced(search, applyFilters, { debounce: 300 });
watch([typeFilter, userFilter, dateFilter], applyFilters);

function applyFilters() {
    const filters: AuditLogFilters = {
        search: search.value,
        types: typeFilter.value.map(({ id }) => id as AuditLogType),
        users: userFilter.value.map(({ id }) => id),
        from: dateFilter.value?.[0] ?? null,
        to: dateFilter.value?.[1] ?? null,
    };
    if (JSON.stringify(filters) !== lastFilters) {
        lastFilters = JSON.stringify(filters);
        emit('filter', filters);
    }
}

function resetFilters() {
    search.value = '';
    typeFilter.value = [];
    userFilter.value = [];
    dateFilter.value = null;
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-4">
        <NeTextInput
            v-model.trim="search"
            is-search
            :placeholder="$t('audit_log.filter_events')"
            :aria-label="$t('audit_log.filter_events')"
            :clear-search-label="$t('common.clear_search')"
            class="max-w-48 sm:max-w-sm"
        />
        <NeDropdownFilterV2
            v-model="typeFilter"
            kind="checkbox"
            :label="$t('audit_log.event')"
            :options="typeOptions"
            :clear-filter-label="$t('common.clear_selection')"
            :open-menu-aria-label="$t('common.open_filter')"
            :no-options-label="$t('common.no_options')"
            :more-options-hidden-label="$t('common.more_options_hidden')"
            :clear-search-label="$t('common.clear_search')"
        />
        <NeDropdownFilterV2
            v-model="userFilter"
            kind="checkbox"
            :label="$t('audit_log.user')"
            :options="userOptions"
            :clear-filter-label="$t('common.clear_selection')"
            :open-menu-aria-label="$t('common.open_filter')"
            :no-options-label="$t('common.no_options')"
            :more-options-hidden-label="$t('common.more_options_hidden')"
            :clear-search-label="$t('common.clear_search')"
        />
        <DateRangeFilter v-model="dateFilter" :label="$t('audit_log.date')" />
        <NeButton kind="tertiary" :disabled="!isFiltered" @click="resetFilters">
            {{ $t('common.reset_filters') }}
        </NeButton>
    </div>
</template>
