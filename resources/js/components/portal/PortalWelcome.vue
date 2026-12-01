<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { portalApi } from '@/api/portalApi';
import { useAuth } from '@/composables/useAuth';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';

/**
 * Shared top of every portal's Home page. Loads /api/{portal}/home, which the
 * server only serves to users with a permission for that portal.
 */
const props = defineProps({
    portal: { type: String, required: true },
});

const router = useRouter();
const auth = useAuth();
const session = ref(null);
const { loading, error, failure, run } = useRequest();

const access = computed(() => (session.value ? auth.portalAccess(session.value, props.portal) : null));

onMounted(async () => {
    session.value = await run(() => portalApi.home(props.portal));

    // Server says this isn't one of the user's portals: go to the one it names.
    const redirectTo = failure.value?.status === 403 ? failure.value.payload?.redirectTo : null;

    if (redirectTo) {
        router.replace(redirectTo);
    }
});
</script>

<template>
    <AlertMessage :message="error" />
    <p v-if="loading" class="muted">Loading…</p>
    <div v-else-if="session && access" class="welcome">
        <h1>Welcome back</h1>
        <p class="muted">
            You're signed in to the {{ access.label }} portal as {{ session.user.email }}, with the
            {{ access.role.label }} role.
        </p>
    </div>
</template>
