<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import FormField from '@/components/FormField.vue';

/**
 * A lead's notes, oldest first, for its details popup (accent background).
 * The server decides which: installers see their own business's notes,
 * Management sees them all (with the business that wrote each).
 *
 * "Add note" (installer business only, from meta.canAddNotes) opens a
 * popup; so do "Edit" and "Delete", shown only on the viewer's own notes
 * (each note's canManage, from the server).
 *
 * @prop canAdd        show the Add note button
 * @prop showBusiness  show which business wrote each note (Management)
 */
const MAX_LENGTH = 2000;

const props = defineProps({
    portal: { type: String, required: true },
    leadId: { type: Number, required: true },
    canAdd: { type: Boolean, default: false },
    showBusiness: { type: Boolean, default: false },
});

const notes = ref([]);
const { loading, error, run } = useRequest();

// One popup for adding and editing: `note` is null when adding.
const form = reactive({ open: false, note: null, body: '' });
const saving = useRequest({ visibleFields: ['body'] });
const editing = computed(() => form.note !== null);

const removal = reactive({ open: false, note: null });
const removing = useRequest();

watch(
    () => props.leadId,
    async (id) => {
        notes.value = [];
        notes.value = (await run(() => leadsApi.notes(props.portal, id))) ?? [];
    },
    { immediate: true },
);

function openForm(note = null) {
    form.note = note;
    form.body = note?.body ?? '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    form.open = true;
}

async function save() {
    const saved = await saving.run(() =>
        editing.value
            ? leadsApi.updateNote(props.portal, props.leadId, form.note.id, form.body)
            : leadsApi.addNote(props.portal, props.leadId, form.body),
    );

    if (saved) {
        notes.value = editing.value
            ? notes.value.map((note) => (note.id === saved.id ? saved : note))
            : [...notes.value, saved];
        form.open = false;
    }
}

function openRemoval(note) {
    removal.note = note;
    removing.error.value = null;
    removal.open = true;
}

async function confirmRemoval() {
    const id = removal.note.id;
    const done = await removing.run(async () => {
        await leadsApi.deleteNote(props.portal, props.leadId, id);

        return true;
    });

    if (done) {
        notes.value = notes.value.filter((note) => note.id !== id);
        removal.open = false;
    }
}
</script>

<template>
    <section class="lead-notes" aria-labelledby="lead-notes-title">
        <div class="lead-notes-header">
            <h3 id="lead-notes-title">Notes</h3>
            <button v-if="canAdd" type="button" class="button" @click="openForm()">Add note</button>
        </div>
        <AlertMessage :message="error" />
        <p v-if="loading" class="status-history-note">Loading…</p>
        <p v-else-if="!error && !notes.length" class="status-history-note">No notes yet.</p>
        <ol v-else class="lead-notes-list">
            <li v-for="note in notes" :key="note.id">
                <p class="pre-line">{{ note.body }}</p>
                <div class="lead-note-footer">
                    <p class="status-history-note">
                        {{ formatDate(note.createdAt) }} · {{ note.author }}
                        <template v-if="showBusiness"> · {{ note.business.name }}</template>
                        <template v-if="note.updatedAt"> · edited {{ formatDate(note.updatedAt) }}</template>
                    </p>
                    <div v-if="note.canManage" class="button-row">
                        <button type="button" class="button button-small" @click="openForm(note)">Edit</button>
                        <button type="button" class="button button-small" @click="openRemoval(note)">Delete</button>
                    </div>
                </div>
            </li>
        </ol>

        <AppModal
            :open="form.open"
            :title="editing ? 'Edit Note' : 'Add Note'"
            description="Only your business (and ICAAL) can see it."
            @close="form.open = false"
        >
            <form class="form-stack" novalidate @submit.prevent="save">
                <FormField
                    :id="`lead-note-${leadId}`"
                    v-model="form.body"
                    label="Note"
                    multiline
                    rows="5"
                    :maxlength="MAX_LENGTH"
                    :errors="saving.fieldErrors.value.body"
                />
                <AlertMessage :message="saving.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="saving.loading.value || !form.body.trim()">
                        {{ saving.loading.value ? 'Saving…' : editing ? 'Save' : 'Add note' }}
                    </button>
                    <button type="button" class="button" @click="form.open = false">Cancel</button>
                </div>
            </form>
        </AppModal>

        <AppModal
            :open="removal.open"
            title="Delete This Note?"
            description="It's removed for good, for everyone. This can't be undone."
            @close="removal.open = false"
        >
            <form v-if="removal.note" class="form-stack" novalidate @submit.prevent="confirmRemoval">
                <p class="pre-line lead-note-preview">{{ removal.note.body }}</p>
                <AlertMessage :message="removing.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="removing.loading.value">
                        {{ removing.loading.value ? 'Deleting…' : 'Delete note' }}
                    </button>
                    <button type="button" class="button" @click="removal.open = false">Cancel</button>
                </div>
            </form>
        </AppModal>
    </section>
</template>
