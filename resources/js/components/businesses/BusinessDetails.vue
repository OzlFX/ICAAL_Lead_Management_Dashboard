<script setup>
/**
 * Every detail of an installer business, as /api/installer/business sends
 * it. Shared by the installer dashboard's business card and the Business
 * settings page, so both always show the same.
 *
 * Laid out as a .detail-grid: as many details side by side as fit the
 * width, flowing down to fewer per row (at least one) as it narrows.
 *
 * @prop business  { businessName, type: { name }, primaryContactName, primaryContactEmail,
 *                   phone, address, postcode, leadEmail, customLeadEmail }
 */
defineProps({
    business: { type: Object, required: true },
});
</script>

<template>
    <dl class="detail-grid">
        <div>
            <dt>Business</dt>
            <dd>{{ business.businessName }}</dd>
        </div>
        <div>
            <dt>Type</dt>
            <dd>{{ business.type.name }}</dd>
        </div>
        <div>
            <dt>Primary contact</dt>
            <dd>{{ business.primaryContactName }}</dd>
        </div>
        <div>
            <dt>Contact email</dt>
            <dd>
                <a :href="`mailto:${business.primaryContactEmail}`">{{ business.primaryContactEmail }}</a>
            </dd>
        </div>
        <div>
            <dt>Phone</dt>
            <dd><a :href="`tel:${business.phone}`">{{ business.phone }}</a></dd>
        </div>
        <div>
            <dt>Address</dt>
            <dd class="pre-line">{{ business.address }}</dd>
        </div>
        <div>
            <dt>Postcode</dt>
            <dd>{{ business.postcode }}</dd>
        </div>
        <div>
            <dt>Sender Email</dt>
            <dd>
                {{ business.leadEmail }}
                <span v-if="!business.customLeadEmail" class="muted small">(the primary contact email)</span>
            </dd>
        </div>
    </dl>
</template>
