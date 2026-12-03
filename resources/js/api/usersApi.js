import { httpClient } from './httpClient';

/**
 * Users page: /api/{portal}/users/... The server only lets in managers of
 * that portal and only returns or changes users within their scope.
 *
 * Details are { email, portal, role, business_id }.
 */
export const usersApi = {
    /**
     * Resolves to { data: [users], meta: { portals, roles, businesses, businessFixed } },
     * alphabetically by email. Pass { limit: 5 } for just the first few, and
     * { others: true } to leave out the signed-in user.
     */
    list: (portal, { limit, others } = {}) => {
        const query = new URLSearchParams();

        if (limit) {
            query.set('limit', String(Number(limit)));
        }

        if (others) {
            query.set('others', '1');
        }

        const search = query.toString();

        return httpClient.get(`/${portal}/users${search ? `?${search}` : ''}`);
    },
    create: async (portal, details) => (await httpClient.post(`/${portal}/users`, details)).data,
    update: async (portal, id, details) => (await httpClient.put(`/${portal}/users/${id}`, details)).data,
    remove: (portal, id) => httpClient.delete(`/${portal}/users/${id}`),
};
