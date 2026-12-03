/**
 * A user's portal access in words, e.g. "Installer: Staff · Management: Admin".
 *
 * @param {{ portals: Array<{ label: string, role: { label: string } }> }} user
 */
export function describeAccess(user) {
    return user.portals.map((p) => `${p.label}: ${p.role.label}`).join(' · ') || 'No portal access';
}
