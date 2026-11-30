<script setup>
import { routes } from './router';

const appName = import.meta.env.VITE_APP_NAME ?? 'ICAAL';
const navItems = routes.filter((route) => route.meta?.nav);
</script>

<template>
    <div class="layout">
        <header class="topbar">
            <span class="brand">{{ appName }}</span>
            <nav class="nav">
                <RouterLink
                    v-for="item in navItems"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="nav-link"
                >
                    {{ item.meta.nav }}
                </RouterLink>
            </nav>
        </header>

        <main class="content">
            <RouterView />
        </main>
    </div>
</template>
