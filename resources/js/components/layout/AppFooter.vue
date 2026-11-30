<script setup>
import { config } from '@/config';

const year = new Date().getFullYear();
</script>

<template>
    <footer class="app-footer">
        <span>&copy; {{ year }} {{ config.appName }}</span>
        <slot />
    </footer>
</template>
