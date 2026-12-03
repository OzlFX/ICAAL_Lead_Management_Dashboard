<script setup>
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import FormRadioGroup from '@/components/FormRadioGroup.vue';
import FormSelect from '@/components/FormSelect.vue';

/**
 * Fields of the Add user / Edit user popup: email, portal (radio buttons),
 * role and, for Installer users, their business.
 *
 * v-model is { email, portal, role, businessId }. `options` comes from the
 * server (GET /api/{portal}/users → meta) and only lists what this manager
 * may give, so Super Admin is never offered.
 */
const form = defineModel({ type: Object, required: true });

const props = defineProps({
    options: { type: Object, required: true }, // { portals, roles, businesses, businessFixed }
    errors: { type: Object, default: () => ({}) },
});

const portalOptions = computed(() => props.options.portals.map((p) => ({ value: p.type, label: p.label })));
const roleOptions = computed(() => props.options.roles.map((r) => ({ value: r.slug, label: r.label })));
const businessOptions = computed(() => props.options.businesses.map((b) => ({ value: b.id, label: b.name })));
const needsBusiness = computed(() => form.value.portal === 'installer');
</script>

<template>
    <FormField
        id="user-email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="off"
        :errors="errors.email"
    />
    <FormRadioGroup
        v-model="form.portal"
        name="user-portal"
        label="Portal access"
        :options="portalOptions"
        :errors="errors.portal"
    />
    <FormSelect id="user-role" v-model="form.role" label="Role" :options="roleOptions" :errors="errors.role" />
    <FormSelect
        v-if="needsBusiness"
        id="user-business"
        v-model="form.businessId"
        label="Business"
        placeholder="Choose a business"
        :options="businessOptions"
        :disabled="options.businessFixed"
        :errors="errors.business_id"
    />
    <p v-if="needsBusiness && !businessOptions.length" class="form-section-description">
        There are no businesses yet. A Management Super Admin or Admin can add one on the Installers page.
    </p>
</template>
