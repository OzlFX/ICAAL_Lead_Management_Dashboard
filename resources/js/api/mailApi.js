import { httpClient } from './httpClient';

export const mailApi = {
    list: async () => (await httpClient.get('/mail/inbox')).data,
    get: async (id) => (await httpClient.get(`/mail/inbox/${id}`)).data,
    clear: () => httpClient.delete('/mail/inbox'),
};
