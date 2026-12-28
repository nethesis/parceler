<script lang="ts">
export type User = {
    id: number;
    name: string;
    email: string;
    /** True for the signed in user */
    is_current: boolean;
};
</script>

<script setup lang="ts">
import {
    faKey,
    faPenToSquare,
    faTrash,
} from '@fortawesome/free-solid-svg-icons';
import {
    NeDropdown,
    type NeDropdownItem,
    NePaginator,
    NeTable,
    NeTableBody,
    NeTableCell,
    NeTableHead,
    NeTableHeadCell,
    NeTableRow,
} from '@nethesis/vue-components';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    users: User[];
    total: number;
    currentPage: number;
    pageSize: number;
}>();

const emit = defineEmits<{
    edit: [user: User];
    createPasswordLink: [user: User];
    delete: [user: User];
    selectPage: [page: number];
    selectPageSize: [pageSize: number];
}>();

const { t } = useI18n();

function menuItems(user: User): NeDropdownItem[] {
    return [
        {
            id: 'edit',
            label: t('common.edit'),
            icon: faPenToSquare,
            action: () => emit('edit', user),
        },
        {
            id: 'createPasswordLink',
            label: t('users.create_password_link'),
            icon: faKey,
            action: () => emit('createPasswordLink', user),
        },
        {
            id: 'delete',
            label: t('common.delete'),
            icon: faTrash,
            danger: true,
            disabled: user.is_current,
            action: () => emit('delete', user),
        },
    ];
}

// TODO: Remove this check once NePaginator stops emitting selectPageSize on mount
function selectPageSize(pageSize: number) {
    if (pageSize !== props.pageSize) {
        emit('selectPageSize', pageSize);
    }
}
</script>

<template>
    <NeTable :aria-label="$t('users.title')" card-breakpoint="md">
        <NeTableHead>
            <NeTableHeadCell>{{ $t('users.name') }}</NeTableHeadCell>
            <NeTableHeadCell>{{ $t('users.email') }}</NeTableHeadCell>
            <NeTableHeadCell>
                <!-- no header for actions -->
            </NeTableHeadCell>
        </NeTableHead>
        <NeTableBody>
            <NeTableRow v-for="user in users" :key="user.id">
                <NeTableCell
                    :data-label="$t('users.name')"
                    class="wrap-anywhere"
                >
                    {{
                        user.is_current
                            ? $t('users.current_user', { name: user.name })
                            : user.name
                    }}
                </NeTableCell>
                <NeTableCell :data-label="$t('users.email')" class="break-all">
                    {{ user.email }}
                </NeTableCell>
                <NeTableCell :data-label="$t('common.actions')">
                    <div class="-ml-2.5 flex md:ml-0 md:justify-end">
                        <NeDropdown
                            :items="menuItems(user)"
                            align-to-right
                            :open-menu-aria-label="$t('common.open_menu')"
                        />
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
