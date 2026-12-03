<script setup>
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';

/**
 * Fields of Management's Add lead / Edit lead popup (Leads page): the
 * customer's contact details, the home improvement, where the lead came
 * from, its message and, when adding, the business to assign it to.
 *
 * v-model is { name, email, phone, address, postcode, homeImprovementId,
 * source, details, businessId }. The options come from the server
 * (GET /api/management/leads → meta).
 *
 * There's one customer per email, so the email field explains what happens
 * when it's already known (the server decides: EnquiryService).
 */
const MAX_DETAILS = 2000;

const form = defineModel({ type: Object, required: true });

const props = defineProps({
    homeImprovements: { type: Array, required: true }, // [{ id, name }]
    sources: { type: Array, default: () => [] }, // existing sources, suggested for the Source field
    businesses: { type: Array, default: () => [] }, // [{ id, name, type }]
    showBusiness: { type: Boolean, default: false }, // only when adding
    errors: { type: Object, default: () => ({}) },
});

const emailHint = computed(() =>
    props.showBusiness
        ? 'If a customer already has this email, the lead is added to them and their details are updated.'
        : "Contact details belong to the customer, so changes apply to all of their leads. Another customer's email moves this lead to them.",
);
const improvementOptions = computed(() => props.homeImprovements.map((h) => ({ value: String(h.id), label: h.name })));
const businessOptions = computed(() => [
    { value: '', label: 'Not assigned' },
    ...props.businesses.map((b) => ({ value: b.id, label: `${b.name} (${b.type})` })),
]);
</script>

<template>
    <FormField id="lead-name" v-model="form.name" label="Customer name" autocomplete="off" :errors="errors.name" />
    <FormField
        id="lead-email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="off"
        :hint="emailHint"
        :errors="errors.email"
    />
    <FormField id="lead-phone" v-model="form.phone" label="Phone number" type="tel" autocomplete="off" :errors="errors.phone" />
    <FormField id="lead-address" v-model="form.address" label="Address" multiline rows="3" :errors="errors.address" />
    <FormField id="lead-postcode" v-model="form.postcode" label="Postcode" autocomplete="off" :errors="errors.postcode" />
    <FormSelect
        id="lead-improvement"
        v-model="form.homeImprovementId"
        label="Home improvement"
        placeholder="Choose a home improvement"
        :options="improvementOptions"
        :errors="errors.homeImprovementId"
    />
    <FormField
        id="lead-source"
        v-model="form.source"
        label="Source"
        list="lead-source-options"
        autocomplete="off"
        hint="Where the lead came from, e.g. phone. Pick an existing source or type a new one."
        :errors="errors.source"
    />
    <datalist id="lead-source-options">
        <option v-for="source in sources" :key="source" :value="source" />
    </datalist>
    <FormField
        id="lead-details"
        v-model="form.details"
        label="Message (optional)"
        multiline
        rows="4"
        :maxlength="MAX_DETAILS"
        :errors="errors.details"
    />
    <FormSelect
        v-if="showBusiness"
        id="lead-business"
        v-model="form.businessId"
        label="Assign to"
        :options="businessOptions"
        :errors="errors.business_id"
    />
</template>
