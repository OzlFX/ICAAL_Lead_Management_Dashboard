import { ref } from 'vue';

/**
 * Loading / error state for any async call, so pages don't repeat it.
 *
 *   const { loading, error, fieldErrors, run } = useRequest();
 *   const users = await run(() => usersApi.list());
 *
 * run() resolves to the call's result, or undefined if it failed.
 * `error` holds the message only when it isn't already shown next to a field
 * listed in `visibleFields`.
 */
export function useRequest({ visibleFields = [] } = {}) {
    const loading = ref(false);
    const error = ref(null);
    const fieldErrors = ref({});
    const failure = ref(null); // the raw error (e.g. ApiError with status/payload)

    async function run(call) {
        loading.value = true;
        error.value = null;
        fieldErrors.value = {};
        failure.value = null;

        try {
            return await call();
        } catch (e) {
            failure.value = e;
            const errors = e.errors ?? {};
            const shownOnField = Object.keys(errors).some((field) => visibleFields.includes(field));

            fieldErrors.value = errors;
            error.value = shownOnField ? null : (e.message ?? 'Something went wrong.');

            return undefined;
        } finally {
            loading.value = false;
        }
    }

    return { loading, error, fieldErrors, failure, run };
}
