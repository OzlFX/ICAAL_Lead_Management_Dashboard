<script setup>
/**
 * Accent-coloured panel for any section that contains form inputs
 * (white text, white inputs). Use it for every form so they look the same.
 */
defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
</script>

<template>
    <section class="form-section">
        <h2 v-if="title" class="form-section-title">{{ title }}</h2>
        <p v-if="description" class="form-section-description">{{ description }}</p>
        <slot />
    </section>
</template>
