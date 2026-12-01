import { httpClient } from './httpClient';

/**
 * User management: /api/management/users/... (Management Super Admins only).
 *
 * "access" is a list of { portal: 'management', role: 'super-admin' }.
 */
const BASE = '/management/users';

export const usersApi = {
    /** Resolves to { data: [users], meta: { portals, roles } }. */
    list: () => httpClient.get(BASE),
    create: async ({ email, access }) => (await httpClient.post(BASE, { email, access })).data,
    updateAccess: async (id, access) => (await httpClient.put(`${BASE}/${id}/access`, { access })).data,
    remove: (id) => httpClient.delete(`${BASE}/${id}`),
};
