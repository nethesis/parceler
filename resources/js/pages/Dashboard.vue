<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { NeHeading } from '@nethesis/vue-components';

import AppShell from '../components/shell/AppShell.vue';

defineOptions({ layout: AppShell });
</script>

<template>
    <div>
        <Head :title="$t('dashboard.title')" />
        <NeHeading tag="h3">{{ $t('dashboard.title') }}</NeHeading>
    </div>
</template>
