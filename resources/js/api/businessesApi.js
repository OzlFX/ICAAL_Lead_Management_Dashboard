import { httpClient } from './httpClient';

/**
 * Businesses page: /api/management/businesses/... (Management Super Admins only).
 *
 * Details are { businessName, primaryContactName, primaryContactEmail, phone, address, postcode, typeId }.
 */
const BASE = '/management/businesses';

export const businessesApi = {
    /** Resolves to { data: [businesses], meta: { types: [{ id, name }] } }. */
    list: () => httpClient.get(BASE),
    create: async (details) => (await httpClient.post(BASE, details)).data,
    update: async (id, details) => (await httpClient.put(`${BASE}/${id}`, details)).data,
};
