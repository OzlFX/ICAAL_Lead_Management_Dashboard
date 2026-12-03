<script setup>
import { reactive, ref, watch } from 'vue';
import { profileApi } from '@/api/profileApi';
import { useAuth } from '@/composables/useAuth';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import FormField from '@/components/FormField.vue';
import UserAvatar from '@/components/UserAvatar.vue';

/**
 * "Your profile" popup, opened from the cog in the left nav. It shows the
 * signed-in user's "profiles" row: name and phone number (editable), portal
 * access, role and business (read-only, set by an administrator), plus their
 * profile picture. The email is shown but can't be changed here.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const auth = useAuth();
const form = reactive({ name: '', phone: '' });
const notice = ref('');
const fileInput = ref(null);

const saving = useRequest({ visibleFields: ['name', 'phone'] });
const picture = useRequest({ visibleFields: ['avatar'] });

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.name = auth.user.value?.name ?? '';
            form.phone = auth.user.value?.phone ?? '';
            notice.value = '';
            saving.error.value = null;
            saving.fieldErrors.value = {};
            picture.error.value = null;
            picture.fieldErrors.value = {};
        }
    },
    { immediate: true },
);

async function refreshSession(message) {
    await auth.load({ force: true });
    notice.value = message;
}

async function save() {
    if (await saving.run(() => profileApi.update(form))) {
        await refreshSession('Your details were saved.');
    }
}

async function upload(event) {
    const [file] = event.target.files;
    event.target.value = '';

    if (file && (await picture.run(() => profileApi.uploadAvatar(file)))) {
        await refreshSession('Your picture was updated.');
    }
}

async function removePicture() {
    if (await picture.run(() => profileApi.removeAvatar())) {
        await refreshSession('Your picture was removed.');
    }
}
</script>

<template>
    <AppModal :open="open" title="Your Profile" @close="emit('close')">
        <div class="form-stack">
            <AlertMessage :message="notice" tone="success" />

            <div v-if="auth.user.value" class="profile-picture">
                <UserAvatar :user="auth.user.value" size="lg" />
                <div class="profile-picture-actions">
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="visually-hidden"
                        aria-label="Choose a profile picture"
                        @change="upload"
                    />
                    <button type="button" class="button" :disabled="picture.loading.value" @click="fileInput.click()">
                        {{ picture.loading.value ? 'Uploading…' : auth.user.value.avatarUrl ? 'Change picture' : 'Add picture' }}
                    </button>
                    <button
                        v-if="auth.user.value.avatarUrl"
                        type="button"
                        class="button"
                        :disabled="picture.loading.value"
                        @click="removePicture"
                    >
                        Remove
                    </button>
                    <p class="field-hint">JPG, PNG or WebP, up to 2 MB.</p>
                    <p v-if="picture.fieldErrors.value.avatar" class="field-error">
                        {{ picture.fieldErrors.value.avatar[0] }}
                    </p>
                    <AlertMessage :message="picture.error.value" />
                </div>
            </div>

            <form class="form-stack" novalidate @submit.prevent="save">
                <FormField
                    id="profile-email"
                    :model-value="auth.user.value?.email ?? ''"
                    label="Email"
                    readonly
                    hint="Your email address can't be changed here."
                />
                <FormField
                    id="profile-name"
                    v-model="form.name"
                    label="Name"
                    autocomplete="name"
                    :errors="saving.fieldErrors.value.name"
                />
                <FormField
                    id="profile-phone"
                    v-model="form.phone"
                    label="Phone number"
                    type="tel"
                    autocomplete="tel"
                    :errors="saving.fieldErrors.value.phone"
                />
                <dl class="meta meta-on-accent">
                    <dt>Portal access</dt>
                    <dd>{{ auth.user.value?.portalAccess?.label ?? '—' }}</dd>
                    <dt>Role</dt>
                    <dd>{{ auth.user.value?.role?.label ?? '—' }}</dd>
                    <dt>Business</dt>
                    <dd>{{ auth.user.value?.business?.name ?? '—' }}</dd>
                </dl>
                <p class="field-hint">Your portal access, role and business are set by an administrator.</p>
                <AlertMessage :message="saving.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="saving.loading.value">
                        {{ saving.loading.value ? 'Saving…' : 'Save details' }}
                    </button>
                    <button type="button" class="button" @click="emit('close')">Close</button>
                </div>
            </form>
        </div>
    </AppModal>
</template>
