<script lang="ts">
export type SystemFilters = {
    search: string;
    organizations: { id: string; name: string }[];
};

export type Organization = {
    id: string;
    name: string;
    type: 'distributor' | 'reseller' | 'customer';
};
</script>

<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    NeButton,
    NeDropdownFilterV2,
    type NeDropdownFilterV2Option,
    NeTextInput,
} from '@nethesis/vue-components';
import { useDebounceFn, watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    filters: SystemFilters;
}>();

const emit = defineEmits<{
    filter: [filters: SystemFilters];
}>();

const { t } = useI18n();

const search = ref('');
const organizationFilter = ref<NeDropdownFilterV2Option[]>([]);
let lastFilters = '';

const organizations = useHttp<{ search: string }, Organization[]>({
    search: '',
});
const haveOrganizationsFailed = ref(false);
const organizationOptions = computed<NeDropdownFilterV2Option[]>(() =>
    (organizations.response ?? []).map(({ id, name, type }) => ({
        id,
        label: name,
        description: t(`systems.organization_${type}`),
    })),
);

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
        organizationFilter.value = filters.organizations.map(
            ({ id, name }) => ({ id, label: name }),
        );
    },
    { immediate: true },
);

watchDebounced(search, applyFilters, { debounce: 300 });
watch(organizationFilter, applyFilters);

const searchOrganizations = useDebounceFn(fetchOrganizations, 300);
fetchOrganizations('');

function fetchOrganizations(text: string) {
    organizations.cancel();
    organizations.search = text;
    haveOrganizationsFailed.value = false;
    organizations
        .get('/tickets/systems/organizations', {
            onHttpException: failOrganizations,
            onNetworkError: failOrganizations,
        })
        // the failures are handled above, a request cancelled by the next one isn't one
        .catch(() => {});
}

function failOrganizations() {
    organizations.response = null;
    haveOrganizationsFailed.value = true;
}

function applyFilters() {
    const filters: SystemFilters = {
        search: search.value,
        organizations: organizationFilter.value.map(({ id, label }) => ({
            id,
            name: label,
        })),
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
            :placeholder="$t('systems.search_systems')"
            :aria-label="$t('systems.search_systems')"
            :clear-search-label="$t('common.clear_search')"
            class="max-w-48 sm:max-w-sm"
        />
        <NeDropdownFilterV2
            v-model="organizationFilter"
            kind="checkbox"
            :label="$t('tickets.organization')"
            :options="organizationOptions"
            show-options-filter
            external-filter
            :loading-options="organizations.processing"
            :clear-filter-label="$t('common.clear_selection')"
            :open-menu-aria-label="$t('common.open_filter')"
            :no-options-label="
                haveOrganizationsFailed
                    ? $t('systems.cannot_retrieve_organizations')
                    : $t('common.no_options')
            "
            :more-options-hidden-label="$t('common.more_options_hidden')"
            :clear-search-label="$t('common.clear_search')"
            @search="searchOrganizations"
        />
        <NeButton kind="tertiary" :disabled="!isFiltered" @click="resetFilters">
            {{ $t('common.reset_filters') }}
        </NeButton>
    </div>
</template>
