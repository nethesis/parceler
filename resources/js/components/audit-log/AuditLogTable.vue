<script lang="ts">
export type AuditLogChange = {
    field: string;
    /** Missing when the object has just been created */
    old?: string | number | null;
    /** Missing when the object has been deleted */
    new?: string | number | null;
};

export type AuditLogEvent = {
    id: number;
    date: string;
    /** Null for the scheduler, the pulls, the CLI and the failed sign-ins */
    user: string | null;
    event: string;
    /** The system key, the user, or the email of a failed sign-in */
    subject: string | null;
    changes: AuditLogChange[];
};
</script>

<script setup lang="ts">
import {
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';
import { useI18n } from 'vue-i18n';

import DateTime from '@/components/common/DateTime.vue';

const props = defineProps<{
    events: AuditLogEvent[];
    total: number;
    currentPage: number;
    pageSize: number;
}>();

const emit = defineEmits<{
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

const { t } = useI18n();

function userName({ user, event }: AuditLogEvent) {
    if (event === 'sign_in_failed') {
        return '-';
    }
    return user ?? t('audit_log.automatic');
}

function changeText(change: AuditLogChange) {
    const field = t(`audit_log.field_${change.field}`);
    if (change.old === undefined || change.new === undefined) {
        const value = formatValue(change.field, change.new ?? change.old);
        return t('audit_log.value', { field, value });
    }
    return t('audit_log.changed_value', {
        field,
        old: formatValue(change.field, change.old),
        new: formatValue(change.field, change.new),
    });
}

function formatValue(field: string, value?: string | number | null) {
    if (value === null || value === undefined) {
        return '-';
    }
    if (field === 'state') {
        return t(`releases.status_${value}`);
    }
    return field === 'percentage' ? `${value}%` : value;
}

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('audit_log.title')" card-breakpoint="md">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('audit_log.date') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('audit_log.user') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('audit_log.event') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('common.details') }}</NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="event in events" :key="event.id">
                <NeTableCell :data-label="$t('audit_log.date')">
                    <DateTime :date="event.date" />
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('audit_log.user')"
                    class="wrap-anywhere"
                >
                    {{ userName(event) }}
                </NeTableCell>
                <NeTableCell :data-label="$t('audit_log.event')">
                    {{ $t(`audit_log.event_${event.event}`) }}
                </NeTableCell>
                <NeTableCell
                    :data-label="$t('common.details')"
                    class="wrap-anywhere"
                >
                    <div>
                        <p v-if="event.subject">{{ event.subject }}</p>
                        <ul v-if="event.changes.length">
                            <li
                                v-for="change in event.changes"
                                :key="change.field"
                                class="text-tertiary-neutral"
                            >
                                {{ changeText(change) }}
                            </li>
                        </ul>
                        <template
                            v-if="!event.subject && !event.changes.length"
                        >
                            -
                        </template>
                    </div>
                </NeTableCell>
            </NeTableRow>
        </NeTableBody>
        <template #paginator>
            <NePaginator
                :current-page="currentPage"
                :total-rows="total"
                :page-size="pageSize"
                :page-sizes="[5, 10, 25, 50, 100]"
                :previous-label="$t('common.previous_page')"
                :next-label="$t('common.next_page')"
                :nav-pagination-label="$t('common.pagination')"
                :range-of-total-label="$t('common.range_of_total')"
                :page-size-label="$t('common.page_size')"
                @select-page="(page) => emit('selectPage', page)"
                @select-page-size="selectPageSize"
            />
        </template>
    </NeTable>
</template>
