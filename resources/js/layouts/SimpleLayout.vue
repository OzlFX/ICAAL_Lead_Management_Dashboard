<script setup>
import { useRoute } from 'vue-router';
import AppFooter from '@/components/layout/AppFooter.vue';
import AppHeader from '@/components/layout/AppHeader.vue';

/**
 * Header + content + footer. Used by sign-in pages (meta.centered) and
 * standalone tools like the mail inbox.
 */
const route = useRoute();
</script>

<template>
    <div class="layout">
        <AppHeader />
        <!-- Full width, so a page can pin something to the page's left edge (e.g. the enquiry page's back button). -->
        <div class="layout-body">
            <main :class="['layout-main', { 'layout-main-centered': route.meta.centered }]">
                <RouterView />
            </main>
        </div>
        <AppFooter />
    </div>
</template>
