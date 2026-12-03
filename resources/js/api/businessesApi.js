import { httpClient } from './httpClient';

/**
 * Installers page: /api/management/businesses/... (Management Super Admins and Admins).
 *
 * Details are { businessName, primaryContactName, primaryContactEmail, phone, address, postcode, typeId }.
 */
const BASE = '/management/businesses';

export const businessesApi = {
    /**
     * Resolves to { data: [businesses], meta: { types: [{ id, name }] } }, by name. Archived ones are
     * left out. Pass { limit: 10 } for just the first few.
     */
    list: ({ limit } = {}) => httpClient.get(limit ? `${BASE}?limit=${Number(limit)}` : BASE),
    /** Archived businesses, most recently archived first. */
    archived: async () => (await httpClient.get(`${BASE}/archived`)).data,
    create: async (details) => (await httpClient.post(BASE, details)).data,
    update: async (id, details) => (await httpClient.put(`${BASE}/${id}`, details)).data,
    /**
     * "Delete": archives the business, unassigns its leads and archives its accounts.
     * Resolves to { unassignedLeads, archivedAccounts, removedAccess }.
     */
    archive: async (id) => (await httpClient.delete(`${BASE}/${id}`)).data,
    /** Brings an archived business back. Its accounts stay disabled until enabled. */
    restore: async (id) => (await httpClient.post(`${BASE}/${id}/restore`)).data,

    /** The leads assigned to a business, newest first (same shape as the Leads page's). */
    leads: async (id) => (await httpClient.get(`${BASE}/${id}/leads`)).data,

    /**
     * A business's users. Resolves to { data: [users], meta: { roles, available } }
     * (available: the accounts Add user can choose, with Installer access and no business); each
     * user has { id, email, name, role, disabled, managementAccess, canManage }.
     */
    users: (id) => httpClient.get(`${BASE}/${id}/users`),
    /** { user_id, role }: assigns an account from meta.available to the business. */
    addUser: async (id, details) => (await httpClient.post(`${BASE}/${id}/users`, details)).data,
    /** Takes the user out of the business; an installer-only account keeps Installer access with no business. */
    removeUser: (id, userId) => httpClient.delete(`${BASE}/${id}/users/${userId}`),
    disableUser: async (id, userId) => (await httpClient.post(`${BASE}/${id}/users/${userId}/disable`)).data,
    enableUser: async (id, userId) => (await httpClient.post(`${BASE}/${id}/users/${userId}/enable`)).data,
};
