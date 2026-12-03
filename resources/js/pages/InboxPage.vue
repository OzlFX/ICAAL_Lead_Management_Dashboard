<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { mailApi } from '@/api/mailApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Local mail catcher (development only). ?email={id} opens that email (the
 * Management dashboard's Emails card links here); otherwise the newest.
 */
const route = useRoute();
const emails = ref([]);
const selectedId = ref(null);
const showHtml = ref(true);

const { loading, error, run } = useRequest();

const selected = computed(() => emails.value.find((email) => email.id === selectedId.value) ?? null);
const selectedHtml = computed(() =>
    selected.value?.htmlBody ? `<base target="_blank">${selected.value.htmlBody}` : '',
);

function recipientList(recipients) {
    return recipients.map((r) => (r.name ? `${r.name} <${r.email}>` : r.email)).join(', ');
}

async function loadEmails() {
    emails.value = (await run(() => mailApi.list())) ?? [];
    const requested = Number(route.query.email);
    selectedId.value = emails.value.find((email) => email.id === requested)?.id ?? emails.value[0]?.id ?? null;
}

async function clearInbox() {
    if (!window.confirm('Delete every caught email?')) {
        return;
    }

    await run(() => mailApi.clear());
    await loadEmails();
}

onMounted(loadEmails);
</script>

<template>
    <PageHeader
        title="Mail Inbox"
        subtitle="Local mail catcher: emails sent by the app are stored here instead of being delivered."
    >
        <template #actions>
            <button type="button" class="button button-secondary" :disabled="loading" @click="loadEmails">
                Refresh
            </button>
            <button
                type="button"
                class="button button-danger"
                :disabled="loading || !emails.length"
                @click="clearInbox"
            >
                Clear inbox
            </button>
        </template>
    </PageHeader>

    <AlertMessage :message="error" />

    <EmptyState v-if="!loading && !emails.length" message="No emails caught yet. Use &quot;Forgot password?&quot; on the sign-in page, or create a user, to send one." />

    <div v-else class="inbox">
        <ul class="inbox-list">
            <li v-for="email in emails" :key="email.id">
                <button
                    type="button"
                    :class="['inbox-item', { 'is-active': email.id === selectedId }]"
                    @click="selectedId = email.id"
                >
                    <strong>{{ email.subject }}</strong>
                    <span class="muted">{{ recipientList(email.to) }}</span>
                    <span class="muted small">{{ formatDate(email.caughtAt) }}</span>
                </button>
            </li>
        </ul>

        <article v-if="selected" class="panel inbox-viewer">
            <h2>{{ selected.subject }}</h2>
            <dl class="meta">
                <dt>From</dt>
                <dd>{{ recipientList([selected.from]) }}</dd>
                <template v-if="selected.replyTo">
                    <dt>Reply to</dt>
                    <dd>{{ recipientList([selected.replyTo]) }}</dd>
                </template>
                <dt>To</dt>
                <dd>{{ recipientList(selected.to) }}</dd>
                <dt>Caught</dt>
                <dd>{{ formatDate(selected.caughtAt) }}</dd>
            </dl>

            <div v-if="selected.htmlBody" class="tabs">
                <button type="button" :class="['tab', { 'is-active': showHtml }]" @click="showHtml = true">
                    HTML
                </button>
                <button type="button" :class="['tab', { 'is-active': !showHtml }]" @click="showHtml = false">
                    Text
                </button>
            </div>

            <!--
                Sandboxed: caught HTML can never run scripts or touch the dashboard.
                Links (e.g. password reset) may only open in a new tab.
            -->
            <iframe
                v-if="selected.htmlBody && showHtml"
                class="email-frame"
                sandbox="allow-popups allow-popups-to-escape-sandbox"
                :srcdoc="selectedHtml"
                title="Email HTML body"
            />
            <pre v-else class="email-text">{{ selected.textBody }}</pre>
        </article>
    </div>
</template>
