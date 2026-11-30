<script setup>
import { onMounted, reactive, ref } from 'vue';
import { usersApi } from '@/api/usersApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';

const users = ref([]);
const form = reactive({ name: '', email: '' });
const notice = ref('');

const listRequest = useRequest();
const createRequest = useRequest();

async function loadUsers() {
    users.value = (await listRequest.run(() => usersApi.list())) ?? [];
}

async function createUser() {
    notice.value = '';
    const user = await createRequest.run(() => usersApi.create(form));

    if (user) {
        users.value.push(user);
        notice.value = `${user.name} was added. A welcome email is waiting in the mail inbox.`;
        form.name = '';
        form.email = '';
    }
}

onMounted(loadUsers);
</script>

<template>
    <PageHeader title="Users" subtitle="Example of the Controller → Service → Mapper → Doctrine flow." />

    <section class="card">
        <h2>Add a user</h2>
        <form class="form-row" novalidate @submit.prevent="createUser">
            <FormField
                id="user-name"
                v-model="form.name"
                label="Name"
                :errors="createRequest.fieldErrors.value.name"
            />
            <FormField
                id="user-email"
                v-model="form.email"
                label="Email"
                type="email"
                :errors="createRequest.fieldErrors.value.email"
            />
            <button type="submit" class="button" :disabled="createRequest.loading.value">
                {{ createRequest.loading.value ? 'Saving…' : 'Add user' }}
            </button>
        </form>
        <AlertMessage :message="notice" tone="success" />
        <AlertMessage
            v-if="!Object.keys(createRequest.fieldErrors.value).length"
            :message="createRequest.error.value"
        />
    </section>

    <section class="card">
        <AlertMessage :message="listRequest.error.value" />
        <p v-if="listRequest.loading.value" class="muted">Loading…</p>
        <EmptyState v-else-if="!users.length" message="No users yet. Add one above." />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Created</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users" :key="user.id">
                    <td>{{ user.id }}</td>
                    <td>{{ user.name }}</td>
                    <td>{{ user.email }}</td>
                    <td>{{ formatDate(user.createdAt) }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
