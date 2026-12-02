<script setup>
/**
 * A lead's status as a small coloured label.
 *
 * @prop status  { slug: 'allocated', label: 'Allocated' }
 */
defineProps({
    status: { type: Object, required: true },
});
</script>

<template>
    <span :class="['status-badge', `status-${status.slug}`]">{{ status.label }}</span>
</template>
