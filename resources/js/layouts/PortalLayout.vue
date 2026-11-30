<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import AppFooter from '@/components/layout/AppFooter.vue';
import AppHeader from '@/components/layout/AppHeader.vue';
import SideNav from '@/components/layout/SideNav.vue';

/**
 * Shell for every portal: header (user + sign out), left navigation, footer.
 * The nav is built from this portal's child routes that have meta.nav.
 */
const route = useRoute();
const router = useRouter();
const { user, portal, logout } = useAuth();
const signingOut = ref(false);

const navItems = computed(() => {
    const portalRoute = route.matched[0];

    return router
        .getRoutes()
        .filter((r) => r.meta.nav && r.path.startsWith(`${portalRoute.path}/`))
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
        <AppHeader :subtitle="portal ? `${portal.label} portal` : ''">
            <span v-if="user" class="app-header-user">{{ user.name }}</span>
            <button type="button" class="button button-on-accent" :disabled="signingOut" @click="signOut">
                {{ signingOut ? 'Signing out…' : 'Sign out' }}
            </button>
        </AppHeader>

        <div class="portal">
            <SideNav :items="navItems" />
            <main class="portal-main">
                <RouterView />
            </main>
        </div>

        <AppFooter />
    </div>
</template>
