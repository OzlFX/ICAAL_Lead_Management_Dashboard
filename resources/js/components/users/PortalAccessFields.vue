<script setup>
/**
 * One row per portal: a checkbox for access and the role in that portal.
 * Place inside a <FormSection>.
 *
 * v-model is { [portalType]: roleSlug | null }, e.g.
 *   { management: 'super-admin', installer: null }
 * Convert to and from the API's "access" list with utils/portalAccess.js.
 */
const model = defineModel({ type: Object, required: true });

const props = defineProps({
    id: { type: String, required: true },
    portals: { type: Array, required: true }, // [{ type, label }]
    roles: { type: Array, required: true }, // [{ slug, label }]
    defaultRole: { type: String, default: 'staff' },
});

function toggle(type, enabled) {
    model.value = { ...model.value, [type]: enabled ? props.defaultRole : null };
}

function setRole(type, role) {
    model.value = { ...model.value, [type]: role };
}
</script>

<template>
    <fieldset class="access-fields">
        <legend>Portal access and role</legend>
        <div v-for="portal in portals" :key="portal.type" class="access-row">
            <label class="choice">
                <input
                    type="checkbox"
                    :checked="Boolean(model[portal.type])"
                    @change="toggle(portal.type, $event.target.checked)"
                />
                {{ portal.label }}
            </label>
            <label class="visually-hidden" :for="`${id}-${portal.type}-role`">Role in {{ portal.label }}</label>
            <select
                :id="`${id}-${portal.type}-role`"
                :value="model[portal.type] ?? ''"
                :disabled="!model[portal.type]"
                @change="setRole(portal.type, $event.target.value)"
            >
                <option v-if="!model[portal.type]" value="">No access</option>
                <option v-for="role in roles" :key="role.slug" :value="role.slug">{{ role.label }}</option>
            </select>
        </div>
    </fieldset>
</template>
