import { httpClient } from './httpClient';

/**
 * Leads page: /api/{portal}/leads. The server returns only the enquiries the
 * signed-in user may see (Management: all; Installer: their business's type).
 */
export const leadsApi = {
    /** Resolves to { data: [leads], meta: { seesEverything, business, homeImprovement } }. */
    list: (portal) => httpClient.get(`/${portal}/leads`),
};
