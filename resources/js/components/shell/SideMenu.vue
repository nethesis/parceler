<script setup lang="ts">
import {
    faBoxesStacked,
    faCamera,
    faHouse,
    faList,
    faTicket,
    faUserGroup,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    currentUrl: string;
}>();

const { t } = useI18n();

const items = computed(() => [
    { href: '/dashboard', label: t('dashboard.title'), icon: faHouse },
    { href: '/releases', label: t('releases.title'), icon: faBoxesStacked },
    { href: '/snapshots', label: t('snapshots.title'), icon: faCamera },
    { href: '/tickets', label: t('tickets.title'), icon: faTicket },
    { href: '/users', label: t('users.title'), icon: faUserGroup },
    { href: '/audit-log', label: t('audit_log.title'), icon: faList },
]);
</script>

<template>
    <li v-for="item in items" :key="item.href">
        <Link
            :href="item.href"
            :aria-current="
                props.currentUrl.startsWith(item.href) ? 'page' : undefined
            "
            :class="[
                props.currentUrl.startsWith(item.href)
                    ? 'border-primary-700 bg-gray-100 text-gray-900 dark:border-primary-500 dark:bg-gray-800 dark:text-gray-50'
                    : 'border-transparent text-tertiary-neutral hover:text-gray-900 dark:hover:text-gray-50',
                'group flex items-center gap-x-3 rounded-md border-l-4 px-3 py-2 text-sm leading-6 font-medium transition-colors duration-(--duration-small) hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:hover:bg-gray-800 dark:focus-visible:ring-primary-300',
            ]"
        >
            <FontAwesomeIcon
                :icon="item.icon"
                class="h-6 w-8 shrink-0"
                aria-hidden="true"
            />
            {{ item.label }}
        </Link>
    </li>
</template>
