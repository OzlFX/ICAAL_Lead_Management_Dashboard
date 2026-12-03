import { httpClient } from './httpClient';

export const mailApi = {
    /** The newest caught emails; { limit: 10 } for just a few. */
    list: async ({ limit } = {}) =>
        (await httpClient.get(limit ? `/mail/inbox?limit=${Number(limit)}` : '/mail/inbox')).data,
    get: async (id) => (await httpClient.get(`/mail/inbox/${id}`)).data,
    clear: () => httpClient.delete('/mail/inbox'),
};
