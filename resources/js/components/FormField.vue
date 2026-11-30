<script setup>
const model = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    errors: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="field">
        <label :for="id">{{ label }}</label>
        <input
            :id="id"
            v-model="model"
            :type="type"
            :aria-invalid="errors.length > 0"
            :aria-describedby="errors.length ? `${id}-error` : undefined"
        />
        <p v-if="errors.length" :id="`${id}-error`" class="field-error">{{ errors[0] }}</p>
    </div>
</template>
