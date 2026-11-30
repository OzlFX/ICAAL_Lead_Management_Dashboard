<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { portalApi } from '@/api/portalApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';

/**
 * Shared top of every portal's Home page. Loads /api/{portal}/home, which the
 * server only serves to users of that portal.
 */
const props = defineProps({
    portal: { type: String, required: true },
});

const router = useRouter();
const session = ref(null);
const { loading, error, failure, run } = useRequest();

onMounted(async () => {
    session.value = await run(() => portalApi.home(props.portal));

    // Server says this isn't the user's portal: go to the one it names.
    const redirectTo = failure.value?.status === 403 ? failure.value.payload?.redirectTo : null;

    if (redirectTo) {
        router.replace(redirectTo);
    }
});
</script>

<template>
    <AlertMessage :message="error" />
    <p v-if="loading" class="muted">Loading…</p>
    <div v-else-if="session" class="welcome">
        <h1>Welcome back, {{ session.user.name }}</h1>
        <p class="muted">You're signed in to the {{ session.portal.label }} portal as {{ session.user.email }}.</p>
    </div>
</template>
