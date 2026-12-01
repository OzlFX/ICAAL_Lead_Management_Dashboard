import { httpClient } from './httpClient';

/**
 * Users page: /api/{portal}/users/... The server only lets in managers of
 * that portal and only returns or changes users within their scope.
 *
 * Details are { email, portal, role, business_id }.
 */
export const usersApi = {
    /** Resolves to { data: [users], meta: { portals, roles, businesses, businessFixed } }. */
    list: (portal) => httpClient.get(`/${portal}/users`),
    create: async (portal, details) => (await httpClient.post(`/${portal}/users`, details)).data,
    update: async (portal, id, details) => (await httpClient.put(`/${portal}/users/${id}`, details)).data,
    remove: (portal, id) => httpClient.delete(`/${portal}/users/${id}`),
};
