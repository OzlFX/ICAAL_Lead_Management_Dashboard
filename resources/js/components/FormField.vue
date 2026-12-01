<script setup>
/**
 * Labelled text input (or textarea, with `multiline`) with error display.
 * Extra attributes (autocomplete, readonly, required, rows, …) are passed
 * straight to the <input>/<textarea>.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    multiline: { type: Boolean, default: false },
    hint: { type: String, default: '' },
    errors: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="field">
        <label :for="id">{{ label }}</label>
        <!-- Two branches on purpose: v-model on <component :is> binds as a
             component (modelValue), not as a native input. -->
        <textarea
            v-if="multiline"
            :id="id"
            v-model="model"
            v-bind="$attrs"
            :aria-invalid="errors.length > 0"
            :aria-describedby="errors.length ? `${id}-error` : hint ? `${id}-hint` : undefined"
        />
        <input
            v-else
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
