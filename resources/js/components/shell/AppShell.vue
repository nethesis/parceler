<script setup lang="ts">
import { faXmark } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import {
    Dialog,
    DialogPanel,
    TransitionChild,
    TransitionRoot,
} from '@headlessui/vue';
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import SideMenu from '@/components/shell/SideMenu.vue';
import ToastNotifications from '@/components/shell/ToastNotifications.vue';
import TopBar from '@/components/shell/TopBar.vue';

const page = usePage();

const user = computed(() => page.props.auth.user);

const sidebarOpen = ref(false);

function signOut() {
    router.post('/logout');
}
</script>

<template>
    <div>
        <!-- sidebar for mobile -->
        <TransitionRoot as="template" :show="sidebarOpen">
            <Dialog
                as="div"
                class="relative z-50 lg:hidden"
                @close="sidebarOpen = false"
            >
                <TransitionChild
                    as="template"
                    enter="transition-opacity ease-linear duration-(--duration-large-enter)"
                    enter-from="opacity-0"
                    enter-to="opacity-100"
                    leave="transition-opacity ease-linear duration-(--duration-large-leave)"
                    leave-from="opacity-100"
                    leave-to="opacity-0"
                >
                    <div class="fixed inset-0 bg-gray-900/80" />
                </TransitionChild>

                <div class="fixed inset-0 flex">
                    <TransitionChild
                        as="template"
                        enter="transition ease-in-out transform duration-(--duration-large-enter)"
                        enter-from="-translate-x-full"
                        enter-to="translate-x-0"
                        leave="transition ease-in-out transform duration-(--duration-large-leave)"
                        leave-from="translate-x-0"
                        leave-to="-translate-x-full"
                    >
                        <DialogPanel
                            class="relative mr-16 flex w-full max-w-xs flex-1"
                        >
                            <TransitionChild
                                as="template"
                                enter="ease-in-out duration-(--duration-large-enter)"
                                enter-from="opacity-0"
                                enter-to="opacity-100"
                                leave="ease-in-out duration-(--duration-large-leave)"
                                leave-from="opacity-100"
                                leave-to="opacity-0"
                            >
                                <div
                                    class="absolute top-0 left-full flex w-16 justify-center pt-5"
                                >
                                    <button
                                        type="button"
                                        class="-m-2.5 rounded-full p-2.5 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:focus-visible:ring-primary-300"
                                        @click="sidebarOpen = false"
                                    >
                                        <span class="sr-only">
                                            {{ $t('shell.close_menu') }}
                                        </span>
                                        <FontAwesomeIcon
                                            :icon="faXmark"
                                            class="size-6 text-white"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </TransitionChild>
                            <div
                                class="flex grow flex-col gap-y-5 overflow-y-auto elevation-0 px-2 pb-4"
                            >
                                <div
                                    class="flex h-16 shrink-0 items-center px-3 text-xl font-medium"
                                >
                                    {{ $t('common.product_name') }}
                                </div>
                                <nav class="flex flex-1 flex-col">
                                    <ul role="list" class="space-y-2">
                                        <SideMenu :current-url="page.url" />
                                    </ul>
                                </nav>
                            </div>
                        </DialogPanel>
                    </TransitionChild>
                </div>
            </Dialog>
        </TransitionRoot>

        <!-- static sidebar for desktop -->
        <div
            class="hidden lg:fixed lg:z-50 lg:flex lg:h-screen lg:w-72 lg:flex-col"
        >
            <div
                class="flex grow flex-col gap-y-5 overflow-y-auto border-r border-gray-200 elevation-0 px-2 pb-4 dark:border-gray-700"
            >
                <div
                    class="flex h-16 shrink-0 items-center px-3 text-xl font-medium"
                >
                    {{ $t('common.product_name') }}
                </div>
                <nav class="flex flex-1 flex-col">
                    <ul role="list" class="space-y-2">
                        <SideMenu :current-url="page.url" />
                    </ul>
                </nav>
            </div>
        </div>

        <div class="lg:pl-72">
            <TopBar
                v-if="user"
                :name="user.name"
                :email="user.email"
                @open-sidebar="sidebarOpen = true"
                @open-account="router.get('/account')"
                @sign-out="signOut"
            />
            <main class="py-10">
                <div class="px-4 sm:px-6 lg:px-8">
                    <slot />
                </div>
            </main>
        </div>
        <ToastNotifications />
    </div>
</template>
