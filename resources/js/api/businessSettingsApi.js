import { httpClient } from './httpClient';

/**
 * Business settings: /api/installer/business, always the signed-in admin's
 * own business.
 */
export const businessSettingsApi = {
    get: async () => (await httpClient.get('/installer/business')).data,
    update: async ({ leadEmail }) => (await httpClient.put('/installer/business', { leadEmail })).data,
};
