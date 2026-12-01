<script setup>
/**
 * Labelled <select> with error display, styled like FormField.
 *
 * @prop options  [{ value: 'staff', label: 'Staff' }, ...]
 */
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    options: { type: Array, required: true },
    placeholder: { type: String, default: '' },
    errors: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="field">
        <label :for="id">{{ label }}</label>
        <select
            :id="id"
            v-model="model"
            v-bind="$attrs"
            :aria-invalid="errors.length > 0"
            :aria-describedby="errors.length ? `${id}-error` : undefined"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <p v-if="errors.length" :id="`${id}-error`" class="field-error">{{ errors[0] }}</p>
    </div>
</template>
