<script setup>
import { computed } from 'vue';
import { useAuth } from '@/composables/useAuth';
import OwnBusinessCard from '@/components/businesses/OwnBusinessCard.vue';
import SentEmailsCard from '@/components/businesses/SentEmailsCard.vue';
import RecentLeadsCard from '@/components/leads/RecentLeadsCard.vue';
import RecentUsersCard from '@/components/users/RecentUsersCard.vue';

/**
 * The cards on every portal's Home page:
 * - on top, the installer's own business ("view-own-business": installers
 *   with a business), with a Business settings button for its admins;
 * - Leads on the left (everyone), Users beside it for those whose
 *   permission in this portal grants "manage-users". Without the Users
 *   card, Leads takes the full width;
 * - below them, the emails the installer's business sent to its leads'
 *   customers ("view-own-business").
 *
 * Abilities come from the server's session; each API checks them again.
 */
const props = defineProps({
    portal: { type: String, required: true },
});

const auth = useAuth();
const access = computed(() => auth.portalAccess(auth.session.value, props.portal));

const can = (ability) => auth.hasAbility(access.value, ability);
const canManageUsers = computed(() => can('manage-users'));
const canViewBusiness = computed(() => can('view-own-business'));
const canManageBusiness = computed(() => can('manage-own-business'));
</script>

<template>
    <OwnBusinessCard v-if="canViewBusiness" :can-edit="canManageBusiness" />

    <div :class="['dashboard-grid', { 'dashboard-grid-single': !canManageUsers }]">
        <RecentLeadsCard :portal="portal" />
        <RecentUsersCard v-if="canManageUsers" :portal="portal" />
    </div>

    <SentEmailsCard v-if="canViewBusiness" class="dashboard-below" />
</template>
