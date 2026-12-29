<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    focusElement,
    NeInlineNotification,
    NeModal,
    NeTextInput,
} from '@nethesis/vue-components';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import DateTime from '@/components/common/DateTime.vue';
import type { Rollout } from '@/components/releases/LatestRollout.vue';

const props = defineProps<{
    isShown: boolean;
    rollout: Rollout;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t } = useI18n();

const percentageRef = ref<InstanceType<typeof NeTextInput>>();

const form = useForm({ percentage: '' });

watch(
    () => props.isShown,
    (isShown) => {
        if (isShown) {
            const nextStep = props.rollout.steps.find(
                (step) => step.percentage > props.rollout.percentage,
            );
            form.percentage = String(nextStep?.percentage ?? 100);
            form.clearErrors();
        }
    },
    { immediate: true },
);

function focusPercentage() {
    focusElement(percentageRef);
}

function close() {
    if (!form.processing) {
        emit('close');
    }
}

function push() {
    if (form.processing) {
        return;
    }
    form.clearErrors();
    const percentage = Number(form.percentage);
    if (
        !/^\d{1,3}$/.test(form.percentage) ||
        percentage <= props.rollout.percentage ||
        percentage > 100
    ) {
        form.setError(
            'percentage',
            t('releases.enter_percentage', {
                min: props.rollout.percentage + 1,
                max: 100,
            }),
        );
        focusPercentage();
        return;
    }
    form.post(`/releases/${props.rollout.repository}/push`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <NeModal
        :visible="isShown"
        :title="$t('releases.push_release')"
        :primary-label="$t('releases.push')"
        :primary-button-disabled="form.processing"
        :primary-button-loading="form.processing"
        :cancel-label="$t('common.cancel')"
        :close-aria-label="$t('common.close')"
        @show="focusPercentage"
        @close="close"
        @primary-click="push"
    >
        <form novalidate class="space-y-6" @submit.prevent="push">
            <i18n-t
                keypath="releases.push_release_description"
                tag="p"
                scope="global"
            >
                <template #date>
                    <DateTime :date="rollout.pulled_at" />
                </template>
                <template #percentage>{{ rollout.percentage }}</template>
            </i18n-t>
            <NeTextInput
                ref="percentageRef"
                v-model.trim="form.percentage"
                inputmode="numeric"
                :label="$t('releases.percentage')"
                :helper-text="
                    $t('releases.percentage_helper', {
                        min: rollout.percentage + 1,
                        max: 100,
                    })
                "
                :invalid-message="form.errors.percentage"
                :disabled="form.processing"
            />
            <NeInlineNotification
                v-if="form.percentage === '100'"
                kind="warning"
                :title="$t('releases.push_completes')"
                :description="$t('releases.push_completes_description')"
            />
            <NeInlineNotification
                v-else-if="rollout.status === 'held'"
                kind="info"
                :title="$t('releases.push_stays_held')"
                :description="$t('releases.push_stays_held_description')"
            />
        </form>
    </NeModal>
</template>
