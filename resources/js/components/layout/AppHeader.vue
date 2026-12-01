<script setup>
import { config } from '@/config';

defineProps({
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <header class="app-header">
        <div class="app-header-brand">
            <span class="app-header-name">{{ config.appName }}</span>
            <span v-if="subtitle" class="app-header-subtitle">{{ subtitle }}</span>
        </div>
        <div class="app-header-actions">
            <slot />
        </div>
    </header>
</template>
