<script setup lang="ts">
import { faHouse } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    currentUrl: string;
}>();

const isDashboardCurrent = computed(() =>
    props.currentUrl.startsWith('/dashboard'),
);
</script>

<template>
    <li>
        <Link
            href="/dashboard"
            :aria-current="isDashboardCurrent ? 'page' : undefined"
            :class="[
                isDashboardCurrent
                    ? 'border-primary-700 bg-gray-100 text-gray-900 dark:border-primary-500 dark:bg-gray-800 dark:text-gray-50'
                    : 'border-transparent text-tertiary-neutral hover:text-gray-900 dark:hover:text-gray-50',
                'group flex items-center gap-x-3 rounded-md border-l-4 px-3 py-2 text-sm leading-6 font-medium transition-colors duration-(--duration-small) hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:hover:bg-gray-800 dark:focus-visible:ring-primary-300',
            ]"
        >
            <FontAwesomeIcon
                :icon="faHouse"
                class="h-6 w-8 shrink-0"
                aria-hidden="true"
            />
            {{ $t('dashboard.title') }}
        </Link>
    </li>
</template>
