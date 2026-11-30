<script setup>
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <PageHeader title="Page not found" />
    <RouterLink :to="{ name: 'users' }">Back to users</RouterLink>
</template>
