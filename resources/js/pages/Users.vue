<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { NeHeading } from '@nethesis/vue-components';
import { ref } from 'vue';

import AppShell from '@/components/shell/AppShell.vue';
import DeleteUserModal from '@/components/users/DeleteUserModal.vue';
import UserDrawer, { type UserValues } from '@/components/users/UserDrawer.vue';
import UsersTable, { type User } from '@/components/users/UsersTable.vue';

defineOptions({ layout: AppShell });

const props = defineProps<{
    users: {
        data: User[];
        total: number;
        current_page: number;
        per_page: number;
    };
}>();

const selectedUser = ref<User | null>(null);
const isDrawerShown = ref(false);
const isDeleteModalShown = ref(false);

const saveForm = useForm<UserValues>({ name: '', email: '' });
const deleteForm = useForm({});

function load(perPage: number, page: number) {
    router.get(
        '/users',
        {
            per_page: perPage === 10 ? undefined : perPage,
            page: page === 1 ? undefined : page,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function openDrawer(user: User) {
    selectedUser.value = user;
    saveForm.clearErrors();
    isDrawerShown.value = true;
}

function openDeleteModal(user: User) {
    selectedUser.value = user;
    isDeleteModalShown.value = true;
}

function closeDrawer() {
    if (!saveForm.processing) {
        isDrawerShown.value = false;
    }
}

function closeDeleteModal() {
    if (!deleteForm.processing) {
        isDeleteModalShown.value = false;
    }
}

function saveUser(values: UserValues) {
    Object.assign(saveForm, values);
    saveForm.put(`/users/${selectedUser.value?.id}`, {
        preserveScroll: true,
        onSuccess: () => (isDrawerShown.value = false),
    });
}

function deleteUser() {
    deleteForm.delete(`/users/${selectedUser.value?.id}`, {
        preserveScroll: true,
        onSuccess: () => (isDeleteModalShown.value = false),
    });
}
</script>

<template>
    <div>
        <Head :title="$t('users.title')" />
        <NeHeading tag="h3" class="mb-2">{{ $t('users.title') }}</NeHeading>
        <p class="mb-8 max-w-2xl text-tertiary-neutral">
            {{ $t('users.description') }}
        </p>
        <UsersTable
            :users="props.users.data"
            :total="props.users.total"
            :current-page="props.users.current_page"
            :page-size="props.users.per_page"
            @edit="openDrawer"
            @delete="openDeleteModal"
            @select-page="(page) => load(props.users.per_page, page)"
            @select-page-size="(pageSize) => load(pageSize, 1)"
        />
        <UserDrawer
            :is-shown="isDrawerShown"
            :user="selectedUser"
            :errors="saveForm.errors"
            :processing="saveForm.processing"
            @close="closeDrawer"
            @save="saveUser"
        />
        <DeleteUserModal
            :is-shown="isDeleteModalShown"
            :user="selectedUser"
            :processing="deleteForm.processing"
            @close="closeDeleteModal"
            @delete="deleteUser"
        />
    </div>
</template>
