<script setup>
import PortalDashboard from '@/components/portal/PortalDashboard.vue';
import PortalWelcome from '@/components/portal/PortalWelcome.vue';
</script>

<template>
    <PortalWelcome portal="management" />
    <PortalDashboard portal="management" />
</template>
