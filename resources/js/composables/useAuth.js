import { computed, reactive } from 'vue';
import { authApi } from '@/api/authApi';

/**
 * Shared sign-in state for the whole app (one instance, module scope).
 *
 *   const auth = useAuth();
 *   await auth.load();          // fetch once, cached afterwards
 *   auth.user.value?.name
 *   auth.portal.value?.homePath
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

async function logout() {
    try {
        await authApi.logout();
    } finally {
        clear();
    }
}

function clear() {
    state.session = null;
    state.loaded = true;
}

/**
 * Where to send a user after sign-in. Honours a requested path only if it is
 * inside their own portal (prevents open redirects and cross-portal hops).
 */
function landingPath(session, requested) {
    const home = session.portal.homePath;
    const portalPrefix = `/${session.portal.type}/`;

    return typeof requested === 'string' && requested.startsWith(portalPrefix) ? requested : home;
}

export function useAuth() {
    return {
        session: computed(() => state.session),
        user: computed(() => state.session?.user ?? null),
        portal: computed(() => state.session?.portal ?? null),
        load,
        login,
        logout,
        clear,
        landingPath,
    };
}
