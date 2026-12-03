<script setup>
import { reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { authApi } from '@/api/authApi';
import { config } from '@/config';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';

const route = useRoute();

const form = reactive({
    email: typeof route.query.email === 'string' ? route.query.email : '',
});
const sentMessage = ref('');

const { loading, error, fieldErrors, run } = useRequest({ visibleFields: ['email'] });

async function sendLink() {
    const response = await run(() => authApi.forgotPassword(form));

    if (response) {
        sentMessage.value = response.message;
    }
}
</script>

<template>
    <div class="auth-card">
        <FormSection
            title="Forgot Your Password?"
            description="Enter your email address and we'll email you a link to reset your password."
        >
            <AlertMessage v-if="sentMessage" tone="success" :message="sentMessage">
                <p v-if="config.mailInboxEnabled" class="alert-detail">
                    Local development: emails are caught, not sent.
                    <RouterLink :to="{ name: 'inbox' }">Open the mail inbox</RouterLink>
                </p>
            </AlertMessage>

            <form v-else class="form-stack" novalidate @submit.prevent="sendLink">
                <FormField
                    id="forgot-email"
                    v-model="form.email"
                    label="Email"
                    type="email"
                    autocomplete="username"
                    autofocus
                    :errors="fieldErrors.email"
                />

                <AlertMessage :message="error" />

                <button type="submit" class="button button-block" :disabled="loading">
                    {{ loading ? 'Sending…' : 'Email me a reset link' }}
                </button>
            </form>

            <RouterLink :to="{ name: 'login', query: form.email ? { email: form.email } : {} }" class="form-link">
                Back to sign in
            </RouterLink>
        </FormSection>
    </div>
</template>
