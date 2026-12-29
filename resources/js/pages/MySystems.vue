<script setup lang="ts">
import {
    faAngleRight,
    faCirclePlus,
    faMagnifyingGlass,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    NeButton,
    NeEmptyState,
    NeHeading,
    NeInlineNotification,
    NeLink,
} from '@nethesis/vue-components';
import { ref } from 'vue';

import AppShell from '@/components/shell/AppShell.vue';
import CreateTicketsDrawer from '@/components/tickets/CreateTicketsDrawer.vue';
import SystemsFilter, {
    type SystemFilters,
} from '@/components/tickets/SystemsFilter.vue';
import SystemsTable, {
    type MySystem,
} from '@/components/tickets/SystemsTable.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    /** Null when My can't be reached */
    systems: {
        data: MySystem[];
        total: number;
        current_page: number;
        per_page: number;
    } | null;
    filters: SystemFilters;
    rolloutPercentage: number | null;
}>();

const selected = ref<MySystem[]>([]);
const isDrawerShown = ref(false);

function load(filters: SystemFilters, perPage: number, page: number) {
    router.get(
        '/tickets/systems',
        {
            search: filters.search || undefined,
            organizations: filters.organizations,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            queryStringArrayFormat: 'indices',
        },
    );
}

function selectPage(systems: MySystem[]) {
    const selectedKeys = selected.value.map(({ system_key }) => system_key);
    selected.value = [
        ...selected.value,
        ...systems.filter(
            ({ system_key, ticket }) =>
                ticket === null && !selectedKeys.includes(system_key),
        ),
    ];
}
</script>

<template>
    <div>
        <Head :title="$t('systems.title')" />
        <nav
            :aria-label="$t('common.breadcrumb')"
            class="mb-7 flex items-center gap-2 text-xs"
        >
            <Link :as="NeLink" href="/tickets" class="text-xs">
                {{ $t('tickets.title') }}
            </Link>
            <FontAwesomeIcon
                :icon="faAngleRight"
                class="text-tertiary-neutral"
                aria-hidden="true"
            />
            <span aria-current="page" class="text-tertiary-neutral">
                {{ $t('systems.title') }}
            </span>
        </nav>
        <NeHeading tag="h3" class="mb-2">{{ $t('systems.title') }}</NeHeading>
        <p class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('systems.description') }}
        </p>
        <SystemsFilter
            :filters="props.filters"
            class="mb-6"
            @filter="
                (filters) => load(filters, props.systems?.per_page ?? 10, 1)
            "
        />
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <p role="status" class="text-sm">
                    {{ $t('systems.selected', { count: selected.length }) }}
                </p>
                <NeButton
                    v-if="selected.length"
                    kind="tertiary"
                    size="lg"
                    @click="selected = []"
                >
                    {{ $t('common.clear_selection') }}
                </NeButton>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <NeButton
                    v-if="props.systems?.data.length"
                    size="lg"
                    @click="selectPage(props.systems.data)"
                >
                    {{ $t('systems.select_page') }}
                </NeButton>
                <NeButton
                    kind="primary"
                    size="lg"
                    :disabled="!selected.length"
                    @click="isDrawerShown = true"
                >
                    <template #prefix>
                        <FontAwesomeIcon
                            :icon="faCirclePlus"
                            aria-hidden="true"
                        />
                    </template>
                    {{ $t('systems.create_tickets') }}
                </NeButton>
            </div>
        </div>
        <NeInlineNotification
            v-if="!props.systems"
            kind="error"
            :title="$t('systems.cannot_retrieve_systems')"
            :description="$t('systems.cannot_retrieve_systems_description')"
        />
        <NeEmptyState
            v-else-if="!props.systems.data.length"
            :icon="faMagnifyingGlass"
            :title="$t('systems.no_systems_found')"
            :description="$t('common.try_changing_filters')"
            class="bg-white dark:bg-gray-950"
        >
            <NeButton
                kind="tertiary"
                size="lg"
                @click="
                    load(
                        { search: '', organizations: [] },
                        props.systems.per_page,
                        1,
                    )
                "
            >
                {{ $t('common.reset_filters') }}
            </NeButton>
        </NeEmptyState>
        <SystemsTable
            v-else
            v-model:selected="selected"
            :systems="props.systems.data"
            :total="props.systems.total"
            :current-page="props.systems.current_page"
            :page-size="props.systems.per_page"
            @select-page="
                (page) => load(props.filters, props.systems!.per_page, page)
            "
            @select-page-size="(pageSize) => load(props.filters, pageSize, 1)"
        />
        <CreateTicketsDrawer
            :is-shown="isDrawerShown"
            :systems="selected"
            :rollout-percentage="props.rolloutPercentage"
            @close="isDrawerShown = false"
        />
    </div>
</template>
