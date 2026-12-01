<script setup>
/**
 * A set of radio buttons (pick exactly one) with a legend and error display.
 * Inside an accent section the radios and labels are white.
 *
 * @prop options  [{ value: 'management', label: 'Management' }, ...]
 */
const model = defineModel({ type: String, default: '' });

defineProps({
    name: { type: String, required: true },
    label: { type: String, required: true },
    options: { type: Array, required: true },
    errors: { type: Array, default: () => [] },
});
</script>

<template>
    <fieldset class="field field-choices" :aria-invalid="errors.length > 0">
        <legend>{{ label }}</legend>
        <div class="choices">
            <label v-for="option in options" :key="option.value" class="choice">
                <input v-model="model" type="radio" :name="name" :value="option.value" />
                {{ option.label }}
            </label>
        </div>
        <p v-if="errors.length" class="field-error">{{ errors[0] }}</p>
    </fieldset>
</template>
