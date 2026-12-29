<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { NeModal } from '@nethesis/vue-components';

import DateTime from '@/components/common/DateTime.vue';
import type {
    Rollout,
    WaitingRelease,
} from '@/components/releases/LatestRollout.vue';

const props = defineProps<{
    isShown: boolean;
    rollout: Rollout;
    waiting: WaitingRelease | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = useForm({});

function close() {
    if (!form.processing) {
        emit('close');
    }
}

function rollBack() {
    form.post(`/releases/${props.rollout.repository}/rollback`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="warning"
        :title="$t('releases.rollback_release')"
        :primary-label="$t('releases.rollback')"
        primary-button-kind="danger"
        :primary-button-disabled="form.processing"
        :primary-button-loading="form.processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @close="close"
        @primary-click="rollBack"
    >
        <i18n-t
            keypath="releases.rollback_release_description"
            tag="p"
            scope="global"
        >
            <template #date><DateTime :date="rollout.pulled_at" /></template>
        </i18n-t>
        <i18n-t
            v-if="waiting"
            keypath="releases.rollback_starts_waiting"
            tag="p"
            scope="global"
            class="mt-4"
        >
            <template #date><DateTime :date="waiting.pulled_at" /></template>
        </i18n-t>
    </NeModal>
</template>
