import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from '@/composables/useI18n';

export function useSiteConfigApi() {
    const { t } = useI18n();
    const isSaving = ref(false);
    const statusMessage = ref('');
    const errorMessage = ref('');

    const request = async <T = Record<string, unknown>>(
        url: string,
        method: 'POST' | 'PATCH' | 'PUT' | 'DELETE',
        payload?: Record<string, unknown>,
        successMessage = 'Configuration updated successfully.',
    ): Promise<T | null> => {
        isSaving.value = true;
        statusMessage.value = '';
        errorMessage.value = '';

        try {
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: payload ? JSON.stringify(payload) : undefined,
            });

            const json = (await response.json().catch(() => ({}))) as {
                message?: string;
                data?: T;
            };

            if (!response.ok) {
                errorMessage.value =
                    json.message ?? t('Unable to save configuration.');

                return null;
            }

            statusMessage.value = json.message ?? t(successMessage);
            router.reload();

            return (json.data ?? json) as T;
        } catch {
            errorMessage.value = t('Network error while saving configuration.');

            return null;
        } finally {
            isSaving.value = false;
        }
    };

    return {
        isSaving,
        statusMessage,
        errorMessage,
        request,
    };
}
