import { httpClient } from './httpClient';

/**
 * Portal-scoped endpoints: /api/{portal}/... Only users of that portal's
 * type are let through by the server.
 */
export const portalApi = {
    home: async (portal) => (await httpClient.get(`/${portal}/home`)).data,
};
