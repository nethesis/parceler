<script setup lang="ts">
import { faGithub } from '@fortawesome/free-brands-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
</script>

<template>
    <main class="flex min-h-screen flex-col items-center justify-center gap-4">
        <h1 class="text-7xl font-medium">Parceler</h1>
        <a
            href="https://github.com/nethesis/parceler"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="GitHub"
            title="GitHub"
            class="rounded-xs text-3xl focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-hidden dark:focus-visible:ring-primary-300"
        >
            <FontAwesomeIcon :icon="faGithub" aria-hidden="true" />
        </a>
    </main>
</template>
