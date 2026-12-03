<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { businessesApi } from '@/api/businessesApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import FormSelect from '@/components/FormSelect.vue';

/**
 * A business's users, in its details popup on the Installers page (accent
 * background). The server decides who is listed and which rows the
 * manager may change (each user's canManage).
 *
 * - "Add user" opens a popup: choose an account from the list (only those
 *   with Installer access and no business, from meta.available) and a role.
 * - "Remove" takes them out of the business. An installer-only account
 *   keeps its Installer access with no business, so it's back on the list.
 * - "Disable" stops the account signing in; "Enable" lets it in again.
 * Remove and Disable ask to confirm first.
 */
const props = defineProps({
    businessId: { type: String, required: true },
});

const users = ref([]);
const roles = ref([]);
const available = ref([]);
const notice = ref('');
const list = useRequest();

const form = reactive({ open: false, userId: '', role: '' });
const saving = useRequest({ visibleFields: ['user_id', 'role'] });
const roleOptions = computed(() => roles.value.map((r) => ({ value: r.slug, label: r.label })));
const userOptions = computed(() =>
    available.value.map((u) => ({ value: u.id, label: u.name ? `${u.name} (${u.email})` : u.email })),
);

// Remove or Disable, waiting for confirmation.
const pending = reactive({ open: false, action: null, user: null });
const acting = useRequest();

// The users and the Add A User list; reloaded after adding or removing, as both lists change.
async function load() {
    const result = await list.run(() => businessesApi.users(props.businessId));

    if (result) {
        users.value = result.data;
        roles.value = result.meta.roles;
        available.value = result.meta.available;
    }
}

watch(
    () => props.businessId,
    () => {
        users.value = [];
        notice.value = '';
        load();
    },
    { immediate: true },
);

// Choosing someone starts from the role they have now, if it can be given.
watch(
    () => form.userId,
    (id) => {
        const role = available.value.find((u) => u.id === id)?.role;

        if (roles.value.some((r) => r.slug === role)) {
            form.role = role;
        }
    },
);

function nameOf(user) {
    return user.name || user.email;
}

function openForm() {
    form.userId = '';
    form.role = roles.value.at(-1)?.slug ?? '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    notice.value = '';
    form.open = true;
}

function replace(saved) {
    const others = users.value.filter((user) => user.id !== saved.id);
    users.value = [...others, saved].sort((a, b) => a.email.localeCompare(b.email));
}

async function add() {
    const saved = await saving.run(() => businessesApi.addUser(props.businessId, { user_id: form.userId, role: form.role }));

    if (saved) {
        form.open = false;
        await load();
        notice.value = `${saved.email} was added.`;
    }
}

function confirm(action, user) {
    pending.action = action;
    pending.user = user;
    acting.error.value = null;
    notice.value = '';
    pending.open = true;
}

async function confirmPending() {
    const { action, user } = pending;
    const done = await acting.run(async () => {
        if (action === 'remove') {
            await businessesApi.removeUser(props.businessId, user.id);

            return true;
        }

        return businessesApi.disableUser(props.businessId, user.id);
    });

    if (!done) {
        return;
    }

    if (action === 'remove') {
        await load();
        notice.value = `${user.email} was removed from this business.`;
    } else {
        replace(done);
        notice.value = `${user.email} was disabled.`;
    }

    pending.open = false;
}

async function enable(user) {
    notice.value = '';
    const saved = await acting.run(() => businessesApi.enableUser(props.businessId, user.id));

    if (saved) {
        replace(saved);
        notice.value = `${user.email} was enabled.`;
    }
}
</script>

<template>
    <section class="business-users" aria-labelledby="business-users-title">
        <div class="business-users-header">
            <h3 id="business-users-title">Users</h3>
            <button type="button" class="button" @click="openForm">Add user</button>
        </div>
        <AlertMessage :message="notice" tone="success" />
        <AlertMessage :message="list.error.value || (!pending.open ? acting.error.value : null)" />
        <p v-if="list.loading.value && !users.length" class="status-history-note">Loading…</p>
        <p v-else-if="!list.error.value && !users.length" class="status-history-note">No users in this business yet.</p>
        <ul v-else class="business-users-list">
            <li v-for="user in users" :key="user.id" :class="{ 'is-disabled': user.disabled }">
                <div>
                    <strong>{{ nameOf(user) }}</strong>
                    <span v-if="user.disabled" class="badge">Disabled</span>
                    <p class="status-history-note">
                        <template v-if="user.name">{{ user.email }} · </template>{{ user.role?.label ?? 'No role' }}
                        <template v-if="user.managementAccess"> · also has Management access</template>
                    </p>
                </div>
                <div v-if="user.canManage" class="button-row">
                    <button
                        v-if="user.disabled"
                        type="button"
                        class="button button-small"
                        :disabled="acting.loading.value"
                        @click="enable(user)"
                    >
                        Enable
                    </button>
                    <button v-else type="button" class="button button-small" @click="confirm('disable', user)">Disable</button>
                    <button type="button" class="button button-small" @click="confirm('remove', user)">Remove</button>
                </div>
            </li>
        </ul>

        <AppModal
            :open="form.open"
            title="Add A User"
            description="Choose an account with Installer access that isn't in a business yet."
            @close="form.open = false"
        >
            <form class="form-stack" novalidate @submit.prevent="add">
                <FormSelect
                    :id="`business-user-${businessId}`"
                    v-model="form.userId"
                    label="User"
                    placeholder="Choose a user"
                    :options="userOptions"
                    :disabled="!userOptions.length"
                    :errors="saving.fieldErrors.value.user_id"
                />
                <p v-if="!userOptions.length" class="form-section-description">
                    There are no installer accounts without a business. Removing a user from their business
                    makes them available here.
                </p>
                <FormSelect
                    :id="`business-user-role-${businessId}`"
                    v-model="form.role"
                    label="Role"
                    :options="roleOptions"
                    :errors="saving.fieldErrors.value.role"
                />
                <AlertMessage :message="saving.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="saving.loading.value || !form.userId">
                        {{ saving.loading.value ? 'Adding…' : 'Add user' }}
                    </button>
                    <button type="button" class="button" @click="form.open = false">Cancel</button>
                </div>
            </form>
        </AppModal>

        <AppModal
            :open="pending.open"
            :title="pending.action === 'remove' ? 'Remove This User?' : 'Disable This Account?'"
            @close="pending.open = false"
        >
            <form v-if="pending.user" class="form-stack" novalidate @submit.prevent="confirmPending">
                <p>
                    <strong>{{ nameOf(pending.user) }}</strong>
                    <template v-if="pending.user.name"> ({{ pending.user.email }})</template>
                </p>
                <p v-if="pending.action === 'remove'">
                    They lose access to this business's leads. Their account stays, and can be added to a business
                    again from Add user.
                </p>
                <p v-else>They can't sign in until the account is enabled again. They stay one of this business's users.</p>
                <AlertMessage :message="acting.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="acting.loading.value">
                        <template v-if="acting.loading.value">Saving…</template>
                        <template v-else>{{ pending.action === 'remove' ? 'Remove user' : 'Disable account' }}</template>
                    </button>
                    <button type="button" class="button" @click="pending.open = false">Cancel</button>
                </div>
            </form>
        </AppModal>
    </section>
</template>
