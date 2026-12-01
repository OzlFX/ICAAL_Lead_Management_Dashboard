/**
 * Converting between the PortalAccessFields model and the API's lists.
 *
 *   model:  { management: 'super-admin', installer: null }
 *   access: [{ portal: 'management', role: 'super-admin' }]
 */

/** Model with every portal switched off. */
export function emptyAccess(portals) {
    return Object.fromEntries(portals.map((portal) => [portal.type, null]));
}

/** Model from a user's `portals` as returned by the API. */
export function accessFromUser(portals, user) {
    const model = emptyAccess(portals);

    for (const permission of user.portals) {
        model[permission.type] = permission.role.slug;
    }

    return model;
}

/** The API's "access" list from a model. */
export function toAccessList(model) {
    return Object.entries(model)
        .filter(([, role]) => role)
        .map(([portal, role]) => ({ portal, role }));
}
