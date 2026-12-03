<script setup>
import { onMounted, ref, useId, watch } from 'vue';

/**
 * Popup used by every "Add …" and "Edit …" button: the details to fill in
 * or change go in the default slot. The body is accent-coloured like
 * <FormSection>, because it holds form inputs.
 *
 *   <AppModal :open="editing" title="Edit user" @close="editing = false">…</AppModal>
 *
 * Closes on Escape, the × button, or a click outside the box. size="wide"
 * makes it much wider, for popups that show a table (e.g. an installer's
 * details and leads).
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    size: { type: String, default: 'default', validator: (size) => ['default', 'wide'].includes(size) },
});

const emit = defineEmits(['close']);
const dialog = ref(null);
const titleId = useId();

function sync(open) {
    if (!dialog.value) {
        return;
    }

    if (open && !dialog.value.open) {
        dialog.value.showModal();
    } else if (!open && dialog.value.open) {
        dialog.value.close();
    }
}

watch(() => props.open, sync, { flush: 'post' });
onMounted(() => sync(props.open));
</script>

<template>
    <dialog
        ref="dialog"
        :class="['modal', { 'modal-wide': size === 'wide' }]"
        :aria-labelledby="titleId"
        @close="emit('close')"
        @click.self="emit('close')"
    >
        <div class="modal-body form-section">
            <div class="modal-header">
                <h2 :id="titleId" class="form-section-title">{{ title }}</h2>
                <button type="button" class="modal-close" aria-label="Close" @click="emit('close')">×</button>
            </div>
            <p v-if="description" class="form-section-description">{{ description }}</p>
            <slot v-if="open" />
        </div>
    </dialog>
</template>
