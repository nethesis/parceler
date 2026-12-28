<script lang="ts">
export type PasswordLink = {
    name: string;
    url: string;
    expires_at: string;
};
</script>

<script setup lang="ts">
import { faCheck, faCopy } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { NeButton, NeModal, NeTextInput } from '@nethesis/vue-components';
import { ref } from 'vue';

import DateTime from '@/components/common/DateTime.vue';

defineProps<{
    isShown: boolean;
    link: PasswordLink | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

// browsers have no clipboard over plain HTTP, there the link can only be selected
const canCopy = 'clipboard' in navigator;
const copied = ref(false);

async function copyLink(url: string) {
    await navigator.clipboard.writeText(url);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <NeModal
        :visible="isShown"
        kind="info"
        :title="$t('users.password_link')"
        :primary-label="$t('common.close')"
        :close-aria-label="$t('common.close')"
        @close="emit('close')"
        @primary-click="emit('close')"
    >
        <template v-if="link">
            <i18n-t
                keypath="users.password_link_description"
                tag="p"
                scope="global"
                class="mb-4 wrap-anywhere"
            >
                <template #name>{{ link.name }}</template>
                <template #date><DateTime :date="link.expires_at" /></template>
            </i18n-t>
            <NeTextInput
                :model-value="link.url"
                readonly
                :label="$t('users.password_link')"
            />
            <NeButton v-if="canCopy" class="mt-4" @click="copyLink(link.url)">
                <template #prefix>
                    <FontAwesomeIcon
                        :icon="copied ? faCheck : faCopy"
                        aria-hidden="true"
                    />
                </template>
                {{ copied ? $t('users.link_copied') : $t('users.copy_link') }}
            </NeButton>
        </template>
    </NeModal>
</template>
