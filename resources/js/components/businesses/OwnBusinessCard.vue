<script setup>
import { onMounted, ref } from 'vue';
import { businessSettingsApi } from '@/api/businessSettingsApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import BusinessDetails from '@/components/businesses/BusinessDetails.vue';

/**
 * Installer dashboard card: every detail of the signed-in user's own
 * business. Shown to installers whose permission has a business
 * ("view-own-business", checked by PortalDashboard and again by the
 * server). Its admins also get a button to Business settings.
 *
 * @prop canEdit  show the Business settings button ("manage-own-business")
 */
defineProps({
    canEdit: { type: Boolean, default: false },
});

const business = ref(null);
const { loading, error, run } = useRequest();

onMounted(async () => {
    business.value = (await run(() => businessSettingsApi.get())) ?? null;
});
</script>

<template>
    <section class="panel dashboard-card business-card">
        <div class="dashboard-card-header">
            <h2>{{ business?.businessName ?? 'Your Business' }}</h2>
            <RouterLink v-if="canEdit" :to="{ name: 'installer-business' }" class="button">Business Settings</RouterLink>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !business" class="muted">Loading…</p>
        <BusinessDetails v-else-if="business" :business="business" />
    </section>
</template>
