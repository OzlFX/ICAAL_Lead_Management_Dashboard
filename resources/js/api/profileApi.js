import { httpClient } from './httpClient';

/**
 * The signed-in user's own profile: /api/profile/... (never another user's).
 * Each call resolves to the updated profile { id, email, name, phone, avatarUrl, … }.
 */
export const profileApi = {
    update: async ({ name, phone }) => (await httpClient.put('/profile', { name, phone })).data,
    uploadAvatar: async (file) => {
        const form = new FormData();
        form.append('avatar', file);

        return (await httpClient.upload('/profile/avatar', form)).data;
    },
    removeAvatar: async () => (await httpClient.delete('/profile/avatar')).data,
};
