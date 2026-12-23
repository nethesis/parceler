<script setup lang="ts">
import { NeTextInput } from '@nethesis/vue-components';
import { watchDebounced } from '@vueuse/core';
import { ref, watch } from 'vue';

const props = defineProps<{
    search: string;
}>();

const emit = defineEmits<{
    filter: [search: string];
}>();

const text = ref(props.search);
let lastSearch = props.search;

watchDebounced(
    text,
    (value) => {
        if (value !== lastSearch) {
            lastSearch = value;
            emit('filter', value);
        }
    },
    { debounce: 300 },
);

watch(
    () => props.search,
    (search) => {
        // the answer to our own search must not overwrite what is typed meanwhile
        if (search !== lastSearch) {
            lastSearch = search;
            text.value = search;
        }
    },
);
</script>

<template>
    <NeTextInput
        v-model.trim="text"
        is-search
        :placeholder="$t('tickets.filter_tickets')"
        :aria-label="$t('tickets.filter_tickets')"
        :clear-search-label="$t('common.clear_search')"
        class="max-w-48 sm:max-w-sm"
    />
</template>
