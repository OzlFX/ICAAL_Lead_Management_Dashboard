import { ref } from 'vue';

/**
 * Loading / error state for any async call, so pages don't repeat it.
 *
 *   const { loading, error, fieldErrors, run } = useRequest();
 *   const users = await run(() => usersApi.list());
 *
 * run() resolves to the call's result, or undefined if it failed.
 */
export function useRequest() {
    const loading = ref(false);
    const error = ref(null);
    const fieldErrors = ref({});

    async function run(call) {
        loading.value = true;
        error.value = null;
        fieldErrors.value = {};

        try {
            return await call();
        } catch (e) {
            error.value = e.message ?? 'Something went wrong.';
            fieldErrors.value = e.errors ?? {};
            return undefined;
        } finally {
            loading.value = false;
        }
    }

    return { loading, error, fieldErrors, run };
}
