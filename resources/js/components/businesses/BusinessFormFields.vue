<script setup>
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';

/**
 * Fields of the Add business / Edit business popup.
 *
 * v-model is { businessName, primaryContactName, primaryContactEmail, phone, address, postcode, typeId }.
 * `types` are the home improvements a business can work on ([{ id, name }]):
 * a business sees the enquiries of its type as leads.
 */
const form = defineModel({ type: Object, required: true });

const props = defineProps({
    types: { type: Array, required: true },
    errors: { type: Object, default: () => ({}) },
});

const typeOptions = computed(() => props.types.map((t) => ({ value: String(t.id), label: t.name })));
</script>

<template>
    <FormField id="business-name" v-model="form.businessName" label="Business name" :errors="errors.businessName" />
    <FormSelect
        id="business-type"
        v-model="form.typeId"
        label="Type"
        placeholder="Choose what this business installs"
        :options="typeOptions"
        :errors="errors.typeId"
    />
    <FormField
        id="business-contact-name"
        v-model="form.primaryContactName"
        label="Primary contact name"
        autocomplete="off"
        :errors="errors.primaryContactName"
    />
    <FormField
        id="business-contact-email"
        v-model="form.primaryContactEmail"
        label="Primary contact email"
        type="email"
        autocomplete="off"
        :errors="errors.primaryContactEmail"
    />
    <FormField id="business-phone" v-model="form.phone" label="Phone" type="tel" :errors="errors.phone" />
    <FormField
        id="business-address"
        v-model="form.address"
        label="Address"
        multiline
        rows="3"
        :errors="errors.address"
    />
    <FormField id="business-postcode" v-model="form.postcode" label="Postcode" :errors="errors.postcode" />
</template>
