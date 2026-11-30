import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { config } from '@/config';

const SimpleLayout = () => import('@/layouts/SimpleLayout.vue');
const PortalLayout = () => import('@/layouts/PortalLayout.vue');
const LeadsPage = () => import('@/pages/portal/LeadsPage.vue');

/**
 * One portal per user type. Same nav (Home, Leads) for each; the Home page
 * component differs. Add a portal: add a line to PORTALS.
 *
 * meta.portal is inherited by child routes and checked by the guard below
 * (the server enforces the same rule on /api/{portal}/...).
 */
const PORTALS = [
    { type: 'admin', home: () => import('@/pages/admin/AdminHomePage.vue') },
    { type: 'client', home: () => import('@/pages/client/ClientHomePage.vue') },
];

function portalRoutes({ type, home }) {
    return {
        path: `/${type}`,
        component: PortalLayout,
        meta: { portal: type },
        children: [
            { path: '', redirect: { name: `${type}-home` } },
            { path: 'home', name: `${type}-home`, component: home, meta: { title: 'Home', nav: 'Home' } },
            { path: 'leads', name: `${type}-leads`, component: LeadsPage, meta: { title: 'Leads', nav: 'Leads' } },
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

        if (session.portal.type !== to.meta.portal) {
            return session.portal.homePath;
        }
    }

    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · ${config.appName}` : config.appName;
});

export default router;
