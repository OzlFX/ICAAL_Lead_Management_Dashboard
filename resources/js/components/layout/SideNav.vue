<script setup>
/**
 * Left-hand portal navigation.
 *
 * @prop items  [{ label: 'Home', to: { name: 'management-home' } }, ...]
 */
defineProps({
    items: { type: Array, required: true },
});
</script>

<template>
    <nav class="side-nav" aria-label="Portal">
        <RouterLink
            v-for="item in items"
            :key="item.label"
            :to="item.to"
            class="side-nav-link"
            active-class="is-active"
        >
            {{ item.label }}
        </RouterLink>
    </nav>
</template>
