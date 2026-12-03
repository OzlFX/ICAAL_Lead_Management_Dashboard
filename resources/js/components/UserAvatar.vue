<script setup>
import { computed } from 'vue';

/**
 * Round profile picture, or the user's initials when they have none.
 *
 * @prop user  { name, email, avatarUrl }
 */
const props = defineProps({
    user: { type: Object, required: true },
    size: { type: String, default: 'md', validator: (v) => ['md', 'lg'].includes(v) },
});

const initials = computed(() => {
    const source = props.user.name?.trim() || props.user.email || '?';
    const words = source.split(/[\s@._-]+/).filter(Boolean);

    return (words.length > 1 ? words[0][0] + words[1][0] : source.slice(0, 2)).toUpperCase();
});
</script>

<template>
    <span :class="['avatar', `avatar-${size}`]" aria-hidden="true">
        <img v-if="user.avatarUrl" :src="user.avatarUrl" alt="" />
        <template v-else>{{ initials }}</template>
    </span>
</template>
