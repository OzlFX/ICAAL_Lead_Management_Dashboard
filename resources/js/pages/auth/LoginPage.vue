<script setup>
import { reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';

/**
 * Single sign-in for every portal. The server says which portal the user
 * belongs to; we send them there.
 */
const route = useRoute();
const router = useRouter();
const auth = useAuth();

const form = reactive({
    email: typeof route.query.email === 'string' ? route.query.email : '',
    password: '',
});

const { loading, error, fieldErrors, run } = useRequest({ visibleFields: ['email', 'password'] });

async function signIn() {
    const session = await run(() => auth.login(form.email, form.password));

    if (session) {
        router.replace(auth.landingPath(session, route.query.redirect));
    } else {
        form.password = '';
    }
}
</script>

<template>
    <div class="auth-card">
        <FormSection title="Sign In" description="Use your ICAAL email address and password.">
            <form class="form-stack" novalidate @submit.prevent="signIn">
                <FormField
                    id="login-email"
                    v-model="form.email"
                    label="Email"
                    type="email"
                    autocomplete="username"
                    autofocus
                    :errors="fieldErrors.email"
                />
                <FormField
                    id="login-password"
                    v-model="form.password"
                    label="Password"
                    type="password"
                    autocomplete="current-password"
                    :errors="fieldErrors.password"
                />

                <RouterLink :to="{ name: 'forgot-password', query: form.email ? { email: form.email } : {} }" class="form-link">
                    Forgot password?
                </RouterLink>

                <AlertMessage :message="error" />

                <button type="submit" class="button button-block" :disabled="loading">
                    {{ loading ? 'Signing in…' : 'Sign in' }}
                </button>
            </form>
        </FormSection>
    </div>
</template>
