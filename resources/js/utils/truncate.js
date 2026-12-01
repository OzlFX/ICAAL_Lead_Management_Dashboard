/**
 * Shortens text to at most `max` characters (including the "…"), cutting at
 * the last space where possible. Empty text gives ''.
 *
 * @param {string|null} text
 * @param {number} max
 */
export function truncate(text, max) {
    const clean = (text ?? '').replace(/\s+/g, ' ').trim();

    if (clean.length <= max) {
        return clean;
    }

    const cut = clean.slice(0, max - 1);
    const lastSpace = cut.lastIndexOf(' ');

    return `${(lastSpace > max / 2 ? cut.slice(0, lastSpace) : cut).trimEnd()}…`;
}
