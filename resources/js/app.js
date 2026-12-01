import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { onUnauthorized } from './api/httpClient';
import { useAuth } from './composables/useAuth';

// Session expired or signed out elsewhere: forget the session and go to login.
onUnauthorized(() => {
    useAuth().clear();

    const current = router.currentRoute.value;

    if (current.meta.portal) {
        router.replace({ name: 'login', query: { redirect: current.fullPath } });
    }
});

createApp(App).use(router).mount('#app');
