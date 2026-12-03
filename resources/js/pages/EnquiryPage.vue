<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { enquiriesApi } from '@/api/enquiriesApi';
import { useAuth } from '@/composables/useAuth';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import FormSelect from '@/components/FormSelect.vue';

/**
 * Public enquiry form (/enquiry): no sign-in needed. Enquiries become leads
 * for Management and for businesses whose type matches the dropdown.
 * Signed-in users (who reach it from the left nav) get a button in the top
 * left back to their dashboard (their first portal's Home page).
 *
 * "website" is a honeypot: hidden from people (and screen readers, and the
 * keyboard), so only bots fill it in. The server then answers as usual but
 * stores nothing (SubmitEnquiryRequest).
 */
const MAX_DETAILS = 2000;
const FIELDS = ['name', 'email', 'phone', 'address', 'postcode', 'homeImprovementId', 'details'];

const auth = useAuth();
const dashboardPath = computed(() => auth.portal.value?.homePath ?? null);
const improvements = ref([]);
const sentMessage = ref('');
const form = reactive(blankForm());

const options = useRequest();
const sending = useRequest({ visibleFields: FIELDS });

const improvementOptions = computed(() => improvements.value.map((i) => ({ value: String(i.id), label: i.name })));
const detailsHint = computed(() => `${form.details.length} / ${MAX_DETAILS} characters`);

function blankForm() {
    return { name: '', email: '', phone: '', address: '', postcode: '', homeImprovementId: '', details: '', website: '' };
}

async function send() {
    const response = await sending.run(() =>
        enquiriesApi.submit({
            ...form,
            homeImprovementId: form.homeImprovementId ? Number(form.homeImprovementId) : null,
            details: form.details || null,
        }),
    );

    if (response) {
        sentMessage.value = response.message;
        Object.assign(form, blankForm());
    }
}

onMounted(async () => {
    improvements.value = (await options.run(() => enquiriesApi.options())) ?? [];
});
</script>

<template>
    <RouterLink v-if="dashboardPath" :to="dashboardPath" class="button enquiry-back">Back to dashboard</RouterLink>
    <div class="enquiry-card">
        <FormSection
            title="Make An Enquiry"
            description="Tell us about the work you'd like done and we'll put you in touch with an installer."
        >
            <AlertMessage v-if="sentMessage" tone="success" :message="sentMessage" />

            <form v-else class="form-stack" novalidate @submit.prevent="send">
                <FormField
                    id="enquiry-name"
                    v-model="form.name"
                    label="Name"
                    autocomplete="name"
                    :errors="sending.fieldErrors.value.name"
                />
                <FormField
                    id="enquiry-email"
                    v-model="form.email"
                    label="Email"
                    type="email"
                    autocomplete="email"
                    :errors="sending.fieldErrors.value.email"
                />
                <FormField
                    id="enquiry-phone"
                    v-model="form.phone"
                    label="Phone number"
                    type="tel"
                    autocomplete="tel"
                    :errors="sending.fieldErrors.value.phone"
                />
                <FormField
                    id="enquiry-address"
                    v-model="form.address"
                    label="Address"
                    multiline
                    rows="3"
                    autocomplete="street-address"
                    :errors="sending.fieldErrors.value.address"
                />
                <FormField
                    id="enquiry-postcode"
                    v-model="form.postcode"
                    label="Postcode"
                    autocomplete="postal-code"
                    :errors="sending.fieldErrors.value.postcode"
                />
                <FormSelect
                    id="enquiry-improvement"
                    v-model="form.homeImprovementId"
                    label="What is your enquiry about?"
                    placeholder="Choose a home improvement"
                    :options="improvementOptions"
                    :errors="sending.fieldErrors.value.homeImprovementId"
                />
                <FormField
                    id="enquiry-details"
                    v-model="form.details"
                    label="Additional details (optional)"
                    multiline
                    rows="5"
                    :maxlength="MAX_DETAILS"
                    :hint="detailsHint"
                    :errors="sending.fieldErrors.value.details"
                />

                <div class="honeypot" aria-hidden="true">
                    <label for="enquiry-website">Leave this field empty</label>
                    <input id="enquiry-website" v-model="form.website" name="website" type="text" tabindex="-1" autocomplete="off" />
                </div>

                <AlertMessage :message="options.error.value || sending.error.value" />

                <button type="submit" class="button button-block" :disabled="sending.loading.value">
                    {{ sending.loading.value ? 'Sending…' : 'Send enquiry' }}
                </button>
            </form>

            <button
                v-if="sentMessage"
                type="button"
                class="button button-block"
                @click="sentMessage = ''"
            >
                Send another enquiry
            </button>
        </FormSection>
    </div>
</template>
