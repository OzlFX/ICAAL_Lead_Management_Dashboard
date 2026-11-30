<script setup>
/**
 * Labelled text input with error display. Extra attributes (autocomplete,
 * readonly, required, …) are passed straight to the <input>.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    hint: { type: String, default: '' },
    errors: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="field">
        <label :for="id">{{ label }}</label>
        <input
            :id="id"
            v-model="model"
            v-bind="$attrs"
            :type="type"
            :aria-invalid="errors.length > 0"
            :aria-describedby="errors.length ? `${id}-error` : hint ? `${id}-hint` : undefined"
        />
        <p v-if="errors.length" :id="`${id}-error`" class="field-error">{{ errors[0] }}</p>
        <p v-else-if="hint" :id="`${id}-hint`" class="field-hint">{{ hint }}</p>
    </div>
</template>
