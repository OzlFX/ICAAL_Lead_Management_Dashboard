import { httpClient } from './httpClient';

/**
 * Leads page: /api/{portal}/leads. The server returns, and lets you email,
 * only the enquiries the signed-in user may see (Management: all;
 * Installer: their business's type).
 */
export const leadsApi = {
    /** Resolves to { data: [leads], meta: { seesEverything, business, homeImprovement, replyTo } }. */
    list: (portal) => httpClient.get(`/${portal}/leads`),
    /** Emails the lead's client. Resolves to { message }. */
    email: (portal, id, message) => httpClient.post(`/${portal}/leads/${id}/email`, { message }),
};
