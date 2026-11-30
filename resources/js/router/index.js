import { createRouter, createWebHistory } from 'vue-router';

/**
 * Single list of pages. A route with meta.nav appears in the top navigation.
 * Pages are lazy-loaded so each one is its own bundle.
 */
export const routes = [
    { path: '/', redirect: { name: 'users' } },
    {
        path: '/users',
        name: 'users',
        component: () => import('@/pages/UsersPage.vue'),
        meta: { nav: 'Users' },
    },
    {
        path: '/inbox',
        name: 'inbox',
        component: () => import('@/pages/InboxPage.vue'),
        meta: { nav: 'Mail inbox' },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/pages/NotFoundPage.vue'),
    },
];

export default createRouter({
    history: createWebHistory(),
    routes,
});
