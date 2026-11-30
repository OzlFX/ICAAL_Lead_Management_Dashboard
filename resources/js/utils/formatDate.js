const formatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * One date format for the whole UI.
 *
 * @param {string|null} iso
 */
export function formatDate(iso) {
    return iso ? formatter.format(new Date(iso)) : '';
}
