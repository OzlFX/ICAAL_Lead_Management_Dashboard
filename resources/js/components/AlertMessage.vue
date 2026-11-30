<script setup>
defineProps({
    message: { type: String, default: '' },
    tone: { type: String, default: 'error', validator: (v) => ['error', 'success'].includes(v) },
});
</script>

<template>
    <div v-if="message || $slots.default" :class="['alert', `alert-${tone}`]" :role="tone === 'error' ? 'alert' : 'status'">
        {{ message }}
        <slot />
    </div>
</template>
