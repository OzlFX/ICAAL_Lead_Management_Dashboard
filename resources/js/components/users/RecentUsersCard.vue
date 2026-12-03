<script setup>
import { onMounted, ref } from 'vue';
import { usersApi } from '@/api/usersApi';
import { useRequest } from '@/composables/useRequest';
import { describeAccess } from '@/utils/describeAccess';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';

/**
 * Dashboard card: the first 10 other users (alphabetically) this manager may
 * see, never their own account, with a button to the Users page. Only shown to users who may manage users
 * (PortalDashboard checks the "manage-users" ability); the server decides
 * which users, exactly as on the Users page.
 */
const props = defineProps({
    portal: { type: String, required: true },
});

const SHOWN = 10;

const users = ref([]);
const { loading, error, run } = useRequest();

onMounted(async () => {
    users.value = (await run(() => usersApi.list(props.portal, { limit: SHOWN, others: true })))?.data ?? [];
});
</script>

<template>
    <section class="panel dashboard-card">
        <div class="dashboard-card-header">
            <h2>Users</h2>
            <RouterLink :to="{ name: `${portal}-users` }" class="button">View all users</RouterLink>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !users.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!users.length" message="No users to show yet." />
        <ul v-else class="card-list">
            <li v-for="user in users" :key="user.id" class="card-list-item">
                <div>
                    <strong>{{ user.email }}</strong>
                    <span class="muted small">{{ describeAccess(user) }}</span>
                </div>
            </li>
        </ul>
    </section>
</template>
