import { httpClient } from './httpClient';

/**
 * The public enquiry form (no sign-in): /api/enquiries/...
 *
 * Details are { name, email, phone, homeImprovementId, details }.
 */
export const enquiriesApi = {
    /** The dropdown's options: [{ id, name }]. */
    options: async () => (await httpClient.get('/enquiries/options')).data,
    submit: (details) => httpClient.post('/enquiries', details),
};
