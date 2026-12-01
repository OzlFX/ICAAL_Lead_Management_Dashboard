/**
 * Runtime settings rendered by the server into <meta> tags
 * (resources/views/app.blade.php), so they reflect .env without a rebuild.
 */
function meta(name) {
    return document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') ?? '';
}

export const config = Object.freeze({
    appName: meta('app-name') || 'ICAAL',
    mailInboxEnabled: meta('mail-inbox-enabled') === 'true',
});
