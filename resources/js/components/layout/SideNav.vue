<script setup>
import UserAvatar from '@/components/UserAvatar.vue';

/**
 * Left-hand portal navigation: the portal's pages, a link to the public
 * Make An Enquiry form, and the signed-in user at the bottom
 * with a settings cog that opens their profile popup.
 *
 * @prop items  [{ label: 'Home', to: { name: 'management-home' } }, ...]
 * @prop user   the signed-in user { name, email, avatarUrl } (optional)
 */
defineProps({
    items: { type: Array, required: true },
    user: { type: Object, default: null },
});

defineEmits(['edit-profile']);
</script>

<template>
    <nav class="side-nav" aria-label="Portal">
        <RouterLink
            v-for="item in items"
            :key="item.label"
            :to="item.to"
            class="side-nav-link"
            active-class="is-active"
        >
            {{ item.label }}
        </RouterLink>

        <!-- The public enquiry form. -->
        <RouterLink :to="{ name: 'enquiry' }" class="side-nav-link">Make An Enquiry</RouterLink>

        <div v-if="user" class="side-nav-user">
            <UserAvatar :user="user" />
            <span class="side-nav-user-name" :title="user.email">{{ user.name || user.email }}</span>
            <button
                type="button"
                class="icon-button"
                aria-label="Edit your profile"
                title="Edit your profile"
                @click="$emit('edit-profile')"
            >
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                    <path
                        fill="currentColor"
                        d="M19.14 12.94a7.1 7.1 0 0 0 .05-.94 7.1 7.1 0 0 0-.05-.94l2.03-1.58a.5.5 0 0 0 .12-.64l-1.92-3.32a.5.5 0 0 0-.6-.22l-2.39.96a7 7 0 0 0-1.63-.94l-.36-2.54a.5.5 0 0 0-.5-.42h-3.84a.5.5 0 0 0-.5.42l-.36 2.54a7 7 0 0 0-1.63.94l-2.39-.96a.5.5 0 0 0-.6.22L2.66 8.84a.5.5 0 0 0 .12.64l2.03 1.58a7.1 7.1 0 0 0 0 1.88l-2.03 1.58a.5.5 0 0 0-.12.64l1.92 3.32a.5.5 0 0 0 .6.22l2.39-.96c.5.38 1.05.7 1.63.94l.36 2.54a.5.5 0 0 0 .5.42h3.84a.5.5 0 0 0 .5-.42l.36-2.54a7 7 0 0 0 1.63-.94l2.39.96a.5.5 0 0 0 .6-.22l1.92-3.32a.5.5 0 0 0-.12-.64zM12 15.5A3.5 3.5 0 1 1 12 8.5a3.5 3.5 0 0 1 0 7z"
                    />
                </svg>
            </button>
        </div>
    </nav>
</template>
