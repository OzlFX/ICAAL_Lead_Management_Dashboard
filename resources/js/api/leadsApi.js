import { httpClient } from './httpClient';

/**
 * Leads page: /api/{portal}/leads. The server returns, and lets you email,
 * only the enquiries the signed-in user may see (Management: all;
 * Installer: those allocated to their business).
 */
export const leadsApi = {
    /**
     * Resolves to { data: [leads], meta: { seesEverything, business, sender, canAllocate, businesses,
     * canManageLeads, homeImprovements, canUpdateStatus, statusChoices, lockedStatuses, statusFilters, sourceFilters } }.
     * Pass { limit: 5 } for just the newest few, and { status: 'won' } / { source: 'form/site' }
     * for the leads with one status or source.
     */
    list: (portal, { limit, status, source } = {}) => {
        const query = new URLSearchParams();

        if (limit) {
            query.set('limit', String(Number(limit)));
        }

        if (status) {
            query.set('status', status);
        }

        if (source) {
            query.set('source', source);
        }

        const search = query.toString();

        return httpClient.get(`/${portal}/leads${search ? `?${search}` : ''}`);
    },
    /**
     * The lead's status history, oldest first. Resolves to
     * [{ id, status: { slug, label }, business: { id, name } | null, changedBy, changedAt }].
     */
    history: async (portal, id) => (await httpClient.get(`/${portal}/leads/${id}/history`)).data,
    /**
     * The lead's notes, oldest first (installers: only their business's). Resolves to
     * [{ id, body, author, business: { id, name }, createdAt }].
     */
    notes: async (portal, id) => (await httpClient.get(`/${portal}/leads/${id}/notes`)).data,
    /** Installer business: add a note to its lead. Resolves to the new note. */
    addNote: async (portal, id, body) => (await httpClient.post(`/${portal}/leads/${id}/notes`, { body })).data,
    /** The author changes their note. Resolves to the updated note. */
    updateNote: async (portal, id, noteId, body) =>
        (await httpClient.put(`/${portal}/leads/${id}/notes/${noteId}`, { body })).data,
    /** The author deletes their note, for good. */
    deleteNote: (portal, id, noteId) => httpClient.delete(`/${portal}/leads/${id}/notes/${noteId}`),
    /** Emails the lead's client. Resolves to { message }. */
    email: (portal, id, message) => httpClient.post(`/${portal}/leads/${id}/email`, { message }),
    /**
     * Management only: add a lead. Details are { name, email, phone, address, postcode,
     * homeImprovementId, source, details, business_id }. Resolves to the new lead.
     */
    create: async (details) => (await httpClient.post('/management/leads', details)).data,
    /** Management only: change a lead's details (as create, without business_id). Resolves to the updated lead. */
    update: async (id, details) => (await httpClient.put(`/management/leads/${id}`, details)).data,
    /** Management only: delete a lead for good, with its history, notes and sent-email records. */
    remove: (id) => httpClient.delete(`/management/leads/${id}`),
    /** Management only: give the lead to a business (or null to take it away). Resolves to the updated lead. */
    allocate: async (id, businessId) =>
        (await httpClient.put(`/management/leads/${id}/allocation`, { business_id: businessId })).data,
    /**
     * Change the lead's status (a slug from meta.statusChoices: Management 'rejected';
     * installer business 'in-progress', 'won', 'lost'). Resolves to the updated lead.
     */
    updateStatus: async (portal, id, status) =>
        (await httpClient.put(`/${portal}/leads/${id}/status`, { status })).data,
};
