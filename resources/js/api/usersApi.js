import { httpClient } from './httpClient';

export const usersApi = {
    list: async () => (await httpClient.get('/users')).data,
    get: async (id) => (await httpClient.get(`/users/${id}`)).data,
    create: async ({ name, email }) => (await httpClient.post('/users', { name, email })).data,
};
