<script setup lang="ts">
import {
    faArrowRightFromBracket,
    faBars,
    faChevronDown,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { router, usePage } from '@inertiajs/vue3';
import { NeAvatar, NeDropdown, NeTooltip } from '@nethesis/vue-components';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const emit = defineEmits(['openSidebar']);

const { t } = useI18n();
const page = usePage();

const user = computed(() => page.props.auth.user);

const topBarButtonClasses =
    'flex rounded-full p-2.5 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-50 transition-colors duration-(--duration-small) focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:focus-visible:ring-primary-300';

const accountMenuOptions = computed(() => [
    {
        id: 'signOut',
        label: t('shell.sign_out'),
        icon: faArrowRightFromBracket,
        action: () => router.post('/logout'),
    },
]);
</script>

<template>
    <div
        class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-x-4 border-b border-gray-200 elevation-0 px-4 sm:gap-x-6 sm:px-6 lg:px-8 dark:border-gray-700"
    >
        <button
            type="button"
            class="-mx-2.5 rounded-full p-2.5 text-tertiary-neutral transition-colors duration-(--duration-small) hover:bg-gray-100 hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden lg:hidden dark:hover:bg-gray-800 dark:hover:text-gray-50 dark:focus-visible:ring-primary-300"
            @click="emit('openSidebar')"
        >
            <span class="sr-only">{{ $t('shell.open_menu') }}</span>
            <FontAwesomeIcon
                :icon="faBars"
                class="size-6 shrink-0"
                aria-hidden="true"
            />
        </button>

        <!-- separator -->
        <div
            class="h-6 w-px bg-gray-200 lg:hidden dark:bg-gray-700"
            aria-hidden="true"
        />

        <div class="flex flex-1 items-center justify-end">
            <div class="-mr-2.5 flex items-center gap-x-1">
                <!-- account dropdown -->
                <NeTooltip
                    trigger-event="mouseenter focus"
                    placement="bottom"
                    class="flex"
                >
                    <template #trigger>
                        <NeDropdown
                            :items="accountMenuOptions"
                            :align-to-right="true"
                            :open-menu-aria-label="
                                $t('shell.open_account_menu')
                            "
                            class="relative"
                        >
                            <template #button>
                                <button
                                    type="button"
                                    :class="topBarButtonClasses"
                                >
                                    <span class="sr-only">{{
                                        $t('shell.account')
                                    }}</span>
                                    <div class="flex items-center gap-2">
                                        <NeAvatar
                                            size="sm"
                                            :initials="user?.name.charAt(0)"
                                            aria-hidden="true"
                                        />
                                        <FontAwesomeIcon
                                            :icon="faChevronDown"
                                            class="size-3 shrink-0"
                                            aria-hidden="true"
                                        />
                                    </div>
                                </button>
                            </template>
                            <template #menuHeader>
                                <div
                                    class="flex flex-col gap-1 px-4 py-2 text-sm"
                                >
                                    <div
                                        class="font-medium text-gray-900 dark:text-gray-100"
                                    >
                                        {{ user?.name }}
                                    </div>
                                    <div
                                        class="mb-1 text-gray-500 dark:text-gray-400"
                                    >
                                        {{ user?.email }}
                                    </div>
                                </div>
                                <hr
                                    class="my-1 border-gray-200 dark:border-gray-700"
                                />
                            </template>
                        </NeDropdown>
                    </template>
                    <template #content>
                        {{ $t('shell.account') }}
                    </template>
                </NeTooltip>
            </div>
        </div>
    </div>
</template>
