<template>
    <section class="panel not-found">
        <h1>Page Not Found</h1>
        <p class="muted">The page you were looking for doesn't exist.</p>
        <RouterLink :to="{ name: 'login' }" class="button">Go to sign in</RouterLink>
    </section>
</template>
