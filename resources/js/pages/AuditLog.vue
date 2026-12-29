<script setup lang="ts">
import { faList, faMagnifyingGlass } from '@fortawesome/free-solid-svg-icons';
import { Head, router } from '@inertiajs/vue3';
import { NeButton, NeEmptyState, NeHeading } from '@nethesis/vue-components';
import { computed } from 'vue';

import AuditLogFilter, {
    type AuditLogFilters,
    type AuditLogUser,
} from '@/components/audit-log/AuditLogFilter.vue';
import AuditLogTable, {
    type AuditLogEvent,
} from '@/components/audit-log/AuditLogTable.vue';
import AppShell from '@/components/shell/AppShell.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    events: {
        data: AuditLogEvent[];
        total: number;
        current_page: number;
        per_page: number;
    };
    /** The users to filter by, deleted ones included */
    users: AuditLogUser[];
    filters: AuditLogFilters;
}>();

const isFiltered = computed(
    () =>
        props.filters.search !== '' ||
        props.filters.types.length > 0 ||
        props.filters.users.length > 0 ||
        props.filters.from !== null ||
        props.filters.to !== null,
);

function load(filters: AuditLogFilters, perPage: number, page: number) {
    router.get(
        '/audit-log',
        {
            search: filters.search || undefined,
            types: filters.types,
            users: filters.users,
            from: filters.from ?? undefined,
            to: filters.to ?? undefined,
            timezone: filters.from
                ? Intl.DateTimeFormat().resolvedOptions().timeZone
                : undefined,
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <div>
        <Head :title="$t('audit_log.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('audit_log.title') }}</NeHeading>
        <p class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('audit_log.description') }}
        </p>
        <NeEmptyState
            v-if="!props.events.total && !isFiltered"
            :icon="faList"
            :title="$t('audit_log.no_events')"
            class="bg-white dark:bg-gray-950"
        />
        <div v-else>
            <AuditLogFilter
                :users="props.users"
                :filters="props.filters"
                class="mb-6"
                @filter="(filters) => load(filters, props.events.per_page, 1)"
            />
            <NeEmptyState
                v-if="!props.events.total"
                :icon="faMagnifyingGlass"
                :title="$t('audit_log.no_events_found')"
                :description="$t('common.try_changing_filters')"
                class="bg-white dark:bg-gray-950"
            >
                <NeButton
                    kind="tertiary"
                    size="lg"
                    @click="
                        load(
                            {
                                search: '',
                                types: [],
                                users: [],
                                from: null,
                                to: null,
                            },
                            props.events.per_page,
                            1,
                        )
                    "
                >
                    {{ $t('common.reset_filters') }}
                </NeButton>
            </NeEmptyState>
            <AuditLogTable
                v-else
                :events="props.events.data"
                :total="props.events.total"
                :current-page="props.events.current_page"
                :page-size="props.events.per_page"
                @select-page="
                    (page) => load(props.filters, props.events.per_page, page)
                "
                @select-page-size="
                    (pageSize) => load(props.filters, pageSize, 1)
                "
            />
        </div>
    </div>
</template>
