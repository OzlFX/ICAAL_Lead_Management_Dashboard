import { computed, reactive } from 'vue';
import { authApi } from '@/api/authApi';

/**
 * Shared sign-in state for the whole app (one instance, module scope).
 *
 *   const auth = useAuth();
 *   await auth.load();          // fetch once, cached afterwards
 *   auth.user.value?.email
 *   auth.portal.value?.homePath // where the user lands after sign-in
 *   auth.portals.value          // every portal they may use, with their role
 */
const state = reactive({
    session: null,
    loaded: false,
});

let pendingLoad = null;

async function load({ force = false } = {}) {
    if (state.loaded && !force) {
        return state.session;
    }

    pendingLoad ??= authApi
        .session()
        .catch(() => null)
        .then((session) => {
            state.session = session;
            state.loaded = true;

            return session;
        })
        .finally(() => {
            pendingLoad = null;
        });

    return pendingLoad;
}

async function login(email, password) {
    state.session = await authApi.login({ email, password });
    state.loaded = true;

    return state.session;
}

/**
 * Always ends the local session, even if the server says there was none to
 * end (e.g. a 401 because the user was removed meanwhile).
 */
async function logout() {
    try {
        await authApi.logout();
    } catch {
        // Already signed out on the server: nothing else to do.
    } finally {
        clear();
    }
}

function clear() {
    state.session = null;
    state.loaded = true;
}

/**
 * The user's access to one portal ({ type, label, homePath, role }), or null
 * if they have none.
 */
function portalAccess(session, type) {
    return session?.portals.find((portal) => portal.type === type) ?? null;
}

/**
 * Whether a portal access entry grants a route's meta.ability (none required
 * → always true). Abilities come from the server; this only decides what to
 * show, the server checks again on every request.
 */
function hasAbility(access, ability) {
    return !ability || Boolean(access?.abilities.includes(ability));
}

/**
 * Where to send a user after sign-in. Honours a requested path only if it is
 * inside one of their own portals (prevents open redirects and hops into a
 * portal they can't use).
 */
function landingPath(session, requested) {
    const allowed =
        typeof requested === 'string' && session.portals.some((portal) => requested.startsWith(`/${portal.type}/`));

    return allowed ? requested : session.portal.homePath;
}

export function useAuth() {
    return {
        session: computed(() => state.session),
        user: computed(() => state.session?.user ?? null),
        portal: computed(() => state.session?.portal ?? null),
        portals: computed(() => state.session?.portals ?? []),
        load,
        login,
        logout,
        clear,
        portalAccess,
        hasAbility,
        landingPath,
    };
}
