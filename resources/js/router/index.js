import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/composables/useAuth';
import { config } from '@/config';

const SimpleLayout = () => import('@/layouts/SimpleLayout.vue');
const PortalLayout = () => import('@/layouts/PortalLayout.vue');
const LeadsPage = () => import('@/pages/portal/LeadsPage.vue');
const UsersPage = () => import('@/pages/portal/UsersPage.vue');
const InstallersPage = () => import('@/pages/management/InstallersPage.vue');

/**
 * One entry per portal (App\Enums\PortalType on the server). Same nav (Home,
 * Leads) for each; the Home page component differs. Add a portal: add a line
 * to PORTALS. A user may have access to several portals (user_permissions).
 *
 * meta.portal is inherited by child routes and checked by the guard below
 * (the server enforces the same rule on /api/{portal}/...).
 *
 * meta.ability limits a page to users whose permission in that portal grants
 * it. The server sends each portal's `abilities` (App\Enums\Ability), so the
 * rules are never re-derived here. The guard sends others to the portal's
 * home and the left nav hides the page. This is only cosmetic: the server
 * checks every request with the "portal.can" middleware and per-record scopes.
 */
const usersPage = { path: 'users', component: UsersPage, meta: { title: 'Users', nav: 'Users', ability: 'manage-users' } };

const PORTALS = [
    {
        type: 'management',
        home: () => import('@/pages/management/ManagementHomePage.vue'),
        pages: [
            usersPage,
            {
                // The installer businesses and their users.
                path: 'installers',
                component: InstallersPage,
                meta: { title: 'Installers', nav: 'Installers', ability: 'manage-businesses' },
            },
            // The page's old address.
            { path: 'businesses', redirect: { name: 'management-installers' } },
        ],
    },
    {
        type: 'installer',
        home: () => import('@/pages/installer/InstallerHomePage.vue'),
        pages: [
            usersPage,
            {
                path: 'business',
                component: () => import('@/pages/installer/BusinessSettingsPage.vue'),
                meta: { title: 'Business Settings', nav: 'Business Settings', ability: 'manage-own-business' },
            },
        ],
    },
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
            { path: 'login', name: 'login', component: () => import('@/pages/auth/LoginPage.vue'), meta: { title: 'Sign In' } },
            {
                path: 'forgot-password',
                name: 'forgot-password',
                component: () => import('@/pages/auth/ForgotPasswordPage.vue'),
                meta: { title: 'Forgot Password' },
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
                meta: { title: 'Reset Password' },
            },
        ],
    },
    {
        // Public enquiry form: no sign-in, open to everyone.
        path: '/enquiry',
        component: SimpleLayout,
        meta: { centered: true },
        children: [
            {
                path: '',
                name: 'enquiry',
                component: () => import('@/pages/EnquiryPage.vue'),
                meta: { title: 'Make An Enquiry' },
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
                      { path: '', name: 'inbox', component: () => import('@/pages/InboxPage.vue'), meta: { title: 'Mail Inbox' } },
                  ],
              },
          ]
        : []),
    {
        path: '/:pathMatch(.*)*',
        component: SimpleLayout,
        meta: { centered: true },
        children: [{ path: '', name: 'not-found', component: () => import('@/pages/NotFoundPage.vue'), meta: { title: 'Page Not Found' } }],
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

        if (!auth.hasAbility(access, to.meta.ability)) {
            return access.homePath;
        }
    }

    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · ${config.appName}` : config.appName;
});

export default router;
