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

function override() {
    form.post(`/releases/${props.rollout.repository}/override`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="warning"
        :title="$t('releases.override_release')"
        :primary-label="$t('releases.override')"
        primary-button-kind="danger"
        :primary-button-disabled="form.processing"
        :primary-button-loading="form.processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @close="close"
        @primary-click="override"
    >
        <template v-if="waiting">
            <i18n-t
                keypath="releases.override_release_description"
                tag="p"
                scope="global"
            >
                <template #waitingDate>
                    <DateTime :date="waiting.pulled_at" />
                </template>
                <template #date>
                    <DateTime :date="rollout.pulled_at" />
                </template>
                <template #percentage>{{ waiting.first_step }}</template>
            </i18n-t>
            <p v-if="rollout.status === 'held'" class="mt-4">
                {{ $t('releases.override_resumes') }}
            </p>
        </template>
    </NeModal>
</template>
