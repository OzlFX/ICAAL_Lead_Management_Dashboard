import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { config } from '@/config';

const SimpleLayout = () => import('@/layouts/SimpleLayout.vue');
const PortalLayout = () => import('@/layouts/PortalLayout.vue');
const LeadsPage = () => import('@/pages/portal/LeadsPage.vue');
const UsersPage = () => import('@/pages/management/UsersPage.vue');

/**
 * One entry per portal (App\Enums\PortalType on the server). Same nav (Home,
 * Leads) for each; the Home page component differs. Add a portal: add a line
 * to PORTALS. A user may have access to several portals (user_permissions).
 *
 * meta.portal is inherited by child routes and checked by the guard below
 * (the server enforces the same rule on /api/{portal}/...). meta.role limits
 * a page to users with that role in the portal: the guard sends others to the
 * portal's home and the left nav hides it (the server checks it too, with
 * the "portal.role" middleware).
 */
const PORTALS = [
    {
        type: 'management',
        home: () => import('@/pages/management/ManagementHomePage.vue'),
        // Management Super Admins only (API: /api/management/users).
        pages: [{ path: 'users', component: UsersPage, meta: { title: 'Users', nav: 'Users', role: 'super-admin' } }],
    },
    { type: 'installer', home: () => import('@/pages/installer/InstallerHomePage.vue') },
];

/**
 * Every portal gets Home and Leads; `pages` adds pages that only exist in
 * that portal (named `${type}-${path}`).
 */
function portalRoutes({ type, home, pages = [] }) {
    return {
        path: `/${type}`,
        component: PortalLayout,
        meta: { portal: type },
        children: [
            { path: '', redirect: { name: `${type}-home` } },
            { path: 'home', name: `${type}-home`, component: home, meta: { title: 'Home', nav: 'Home' } },
            { path: 'leads', name: `${type}-leads`, component: LeadsPage, meta: { title: 'Leads', nav: 'Leads' } },
            ...pages.map((page) => ({ ...page, name: `${type}-${page.path}` })),
        ],
    };
}

export const routes = [
    {
        // "/" goes to sign-in; signed-in users are bounced on to their portal.
        path: '/',
        component: SimpleLayout,
        meta: { guestOnly: true, centered: true },
        children: [
            { path: '', redirect: { name: 'login' } },
            { path: 'login', name: 'login', component: () => import('@/pages/auth/LoginPage.vue'), meta: { title: 'Sign in' } },
            {
                path: 'forgot-password',
                name: 'forgot-password',
                component: () => import('@/pages/auth/ForgotPasswordPage.vue'),
                meta: { title: 'Forgot password' },
            },
        ],
    },
    {
        // Reachable whether or not someone is signed in (link comes from email).
        path: '/reset-password',
        component: SimpleLayout,
        meta: { centered: true },
        children: [
            {
                path: '',
                name: 'reset-password',
                component: () => import('@/pages/auth/ResetPasswordPage.vue'),
                meta: { title: 'Reset password' },
            },
        ],
    },
    ...PORTALS.map(portalRoutes),
    ...(config.mailInboxEnabled
        ? [
              {
                  path: '/inbox',
                  component: SimpleLayout,
                  children: [
                      { path: '', name: 'inbox', component: () => import('@/pages/InboxPage.vue'), meta: { title: 'Mail inbox' } },
                  ],
              },
          ]
        : []),
    {
        path: '/:pathMatch(.*)*',
        component: SimpleLayout,
        meta: { centered: true },
        children: [{ path: '', name: 'not-found', component: () => import('@/pages/NotFoundPage.vue'), meta: { title: 'Page not found' } }],
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuth();
    const session = await auth.load();

    if (to.meta.guestOnly && session) {
        return auth.landingPath(session, to.query.redirect);
    }

    if (to.meta.portal) {
        if (!session) {
            return { name: 'login', query: { redirect: to.fullPath } };
        }

        const access = auth.portalAccess(session, to.meta.portal);

        if (!access) {
            return session.portal.homePath;
        }

        if (!auth.hasRole(access, to.meta.role)) {
            return access.homePath;
        }
    }

    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · ${config.appName}` : config.appName;
});

export default router;
