<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { authApi } from '@/api/authApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';

/**
 * Opened from the link in the reset email: /reset-password?token=…&email=…
 */
const route = useRoute();

const token = typeof route.query.token === 'string' ? route.query.token : '';
const email = typeof route.query.email === 'string' ? route.query.email : '';
const linkIsComplete = computed(() => token !== '' && email !== '');

const form = reactive({ password: '', passwordConfirmation: '' });
const doneMessage = ref('');

const { loading, error, fieldErrors, run } = useRequest({ visibleFields: ['password'] });

async function resetPassword() {
    const response = await run(() => authApi.resetPassword({ token, email, ...form }));

    if (response) {
        doneMessage.value = response.message;
    }

    form.password = '';
    form.passwordConfirmation = '';
}
</script>

<template>
    <div class="auth-card">
        <FormSection title="Choose A New Password">
            <AlertMessage v-if="!linkIsComplete" message="This reset link is incomplete. Please request a new one." />

            <template v-else-if="doneMessage">
                <AlertMessage tone="success" :message="doneMessage" />
                <RouterLink :to="{ name: 'login', query: { email } }" class="button button-block">Sign in</RouterLink>
            </template>

            <form v-else class="form-stack" novalidate @submit.prevent="resetPassword">
                <FormField id="reset-email" :model-value="email" label="Email" type="email" readonly autocomplete="username" />
                <FormField
                    id="reset-password"
                    v-model="form.password"
                    label="New password"
                    type="password"
                    autocomplete="new-password"
                    autofocus
                    hint="At least 8 characters, with letters and numbers."
                    :errors="fieldErrors.password"
                />
                <FormField
                    id="reset-password-confirmation"
                    v-model="form.passwordConfirmation"
                    label="Confirm new password"
                    type="password"
                    autocomplete="new-password"
                />

                <AlertMessage :message="error" />

                <button type="submit" class="button button-block" :disabled="loading">
                    {{ loading ? 'Saving…' : 'Reset password' }}
                </button>
            </form>

            <RouterLink v-if="!doneMessage" :to="{ name: 'forgot-password', query: email ? { email } : {} }" class="form-link">
                Request a new link
            </RouterLink>
        </FormSection>
    </div>
</template>
