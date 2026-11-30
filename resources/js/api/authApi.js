import { httpClient } from './httpClient';

/**
 * A "session" is { user, portal: { type, label, homePath } }, or null for guests.
 */
export const authApi = {
    session: async () => (await httpClient.get('/auth/session')).data,
    login: async ({ email, password }) => (await httpClient.post('/auth/login', { email, password })).data,
    logout: () => httpClient.post('/auth/logout'),
    forgotPassword: ({ email }) => httpClient.post('/auth/forgot-password', { email }),
    resetPassword: ({ token, email, password, passwordConfirmation }) =>
        httpClient.post('/auth/reset-password', {
            token,
            email,
            password,
            password_confirmation: passwordConfirmation,
        }),
};
