<script setup>
defineProps({
    message: { type: String, required: true },
});
</script>

<template>
    <p class="empty-state">{{ message }}</p>
</template>
