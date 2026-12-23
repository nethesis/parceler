<script lang="ts">
export type Toast = {
    kind: 'success' | 'error';
    title: string;
    description: string;
    params?: Record<string, string | number>;
};
</script>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    type NeNotificationV2,
    NeToastNotificationV2,
} from '@nethesis/vue-components';
import { onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const notifications = ref<NeNotificationV2[]>([]);
let lastId = 0;

onUnmounted(
    router.on('flash', (event) => {
        const toast = event.detail.flash.toast;
        if (!toast) {
            return;
        }
        // an open modal or drawer is about to close, wait for its animation
        const delay = document.querySelector('[role=dialog]') ? 500 : 0;
        setTimeout(() => show(toast), delay);
    }),
);

function show(toast: Toast) {
    const id = String(++lastId);
    notifications.value.unshift({
        id,
        kind: toast.kind,
        title: t(toast.title),
        description: t(toast.description, toast.params ?? {}),
    });
    setTimeout(() => close(id), toast.kind === 'error' ? 10000 : 5000);
}

function close(id: string) {
    notifications.value = notifications.value.filter(
        (notification) => notification.id !== id,
    );
}

// a closing toast leaves the layout to let the others move, keep it where it was
function keepPosition(toast: Element) {
    const element = toast as HTMLElement;
    element.style.top = `${element.offsetTop}px`;
}
</script>

<template>
    <TransitionGroup
        tag="div"
        role="status"
        class="pointer-events-none fixed inset-x-4 top-20 z-50 flex flex-col items-end gap-4 sm:inset-x-6 lg:inset-x-8"
        enter-active-class="transition ease-out duration-(--duration-large-enter)"
        enter-from-class="translate-x-full opacity-0 motion-reduce:translate-x-0"
        leave-active-class="absolute transition-opacity ease-in duration-(--duration-large-leave)"
        leave-to-class="opacity-0"
        move-class="transition ease-out duration-(--duration-large-enter) motion-reduce:transition-none"
        @before-leave="keepPosition"
    >
        <NeToastNotificationV2
            v-for="notification in notifications"
            :key="notification.id"
            :notification="notification"
            show-close-button
            :sr-close-label="$t('common.close')"
            @close="close(notification.id)"
        />
    </TransitionGroup>
</template>
