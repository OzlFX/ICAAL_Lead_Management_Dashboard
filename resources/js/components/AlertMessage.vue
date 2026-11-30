<script setup>
defineProps({
    message: { type: String, default: '' },
    tone: { type: String, default: 'error', validator: (v) => ['error', 'success'].includes(v) },
});
</script>

<template>
    <p v-if="message" :class="['alert', `alert-${tone}`]" role="status">{{ message }}</p>
</template>
