<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import AppFooter from '@/components/layout/AppFooter.vue';
import AppHeader from '@/components/layout/AppHeader.vue';
import SideNav from '@/components/layout/SideNav.vue';
import ProfileModal from '@/components/profile/ProfileModal.vue';

/**
 * Shell for every portal: header (user, portal switcher, sign out), left
 * navigation, footer. The nav is built from this portal's child routes that
 * have meta.nav.
 */
const route = useRoute();
const router = useRouter();
const auth = useAuth();
const { user, portals, logout } = auth;
const signingOut = ref(false);
const profileOpen = ref(false);

const currentPortal = computed(() => auth.portalAccess(auth.session.value, route.meta.portal));

// Users with access to more than one portal can jump between them.
const otherPortals = computed(() => portals.value.filter((portal) => portal.type !== route.meta.portal));

const navItems = computed(() => {
    const portalRoute = route.matched[0];

    return router
        .getRoutes()
        .filter((r) => r.meta.nav && r.path.startsWith(`${portalRoute.path}/`))
        .filter((r) => auth.hasAbility(currentPortal.value, r.meta.ability))
        .map((r) => ({ label: r.meta.nav, to: { name: r.name } }));
});

async function signOut() {
    signingOut.value = true;

    try {
        await logout();
    } finally {
        signingOut.value = false;
        router.replace({ name: 'login' });
    }
}
</script>

<template>
    <div class="layout">
        <AppHeader :subtitle="currentPortal ? `${currentPortal.label} portal` : ''">
            <span v-if="user" class="app-header-user">{{ user.email }}</span>
            <RouterLink
                v-for="portal in otherPortals"
                :key="portal.type"
                :to="portal.homePath"
                class="button button-on-accent"
            >
                {{ portal.label }} portal
            </RouterLink>
            <button type="button" class="button button-on-accent" :disabled="signingOut" @click="signOut">
                {{ signingOut ? 'Signing out…' : 'Sign out' }}
            </button>
        </AppHeader>

        <div class="portal">
            <SideNav :items="navItems" :user="user" @edit-profile="profileOpen = true" />
            <main class="portal-main">
                <RouterView />
            </main>
        </div>

        <AppFooter />

        <ProfileModal :open="profileOpen" @close="profileOpen = false" />
    </div>
</template>
