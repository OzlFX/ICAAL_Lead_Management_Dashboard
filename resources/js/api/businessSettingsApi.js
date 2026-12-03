import { httpClient } from './httpClient';

/**
 * The installer's own business: /api/installer/business, always the
 * signed-in user's. Every installer with a business may get it (dashboard
 * card); only its admins may update it (Business settings page).
 */
export const businessSettingsApi = {
    get: async () => (await httpClient.get('/installer/business')).data,
    update: async ({ leadEmail }) => (await httpClient.put('/installer/business', { leadEmail })).data,
    /**
     * Emails this business sent to leads' customers, newest first. Pass { limit: 10 } for just
     * the newest few. Resolves to [{ id, leadId, to, from, subject, message, sentBy, sentAt }].
     */
    sentEmails: async ({ limit } = {}) =>
        (await httpClient.get(`/installer/business/emails${limit ? `?limit=${Number(limit)}` : ''}`)).data,
};
