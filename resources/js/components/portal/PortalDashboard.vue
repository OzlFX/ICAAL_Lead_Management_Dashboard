<script setup>
import { computed } from 'vue';
import { config } from '@/config';
import { useAuth } from '@/composables/useAuth';
import InstallersCard from '@/components/businesses/InstallersCard.vue';
import OwnBusinessCard from '@/components/businesses/OwnBusinessCard.vue';
import SentEmailsCard from '@/components/businesses/SentEmailsCard.vue';
import RecentLeadsCard from '@/components/leads/RecentLeadsCard.vue';
import InboxEmailsCard from '@/components/mail/InboxEmailsCard.vue';
import RecentUsersCard from '@/components/users/RecentUsersCard.vue';

/**
 * The cards on every portal's Home page:
 * - on top, the installer's own business ("view-own-business": installers
 *   with a business), with a Business settings button for its admins;
 * - Leads on the left (everyone), Users beside it for those whose
 *   permission in this portal grants "manage-users". Without the Users
 *   card, Leads takes the full width;
 * - below them, the emails the installer's business sent to its leads'
 *   customers ("view-own-business");
 * - in the Management portal, below them: Emails on the left (the mail
 *   inbox's newest, only while the development inbox is enabled) and
 *   Installers beside it ("manage-businesses"). Either takes the full width
 *   on its own.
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
const showEmails = computed(() => props.portal === 'management' && config.mailInboxEnabled);
const showInstallers = computed(() => can('manage-businesses'));
</script>

<template>
    <OwnBusinessCard v-if="canViewBusiness" :can-edit="canManageBusiness" />

    <div :class="['dashboard-grid', { 'dashboard-grid-single': !canManageUsers }]">
        <RecentLeadsCard :portal="portal" />
        <RecentUsersCard v-if="canManageUsers" :portal="portal" />
    </div>

    <SentEmailsCard v-if="canViewBusiness" class="dashboard-below" />

    <div
        v-if="showEmails || showInstallers"
        :class="['dashboard-grid', 'dashboard-below', { 'dashboard-grid-single': !(showEmails && showInstallers) }]"
    >
        <InboxEmailsCard v-if="showEmails" />
        <InstallersCard v-if="showInstallers" />
    </div>
</template>
