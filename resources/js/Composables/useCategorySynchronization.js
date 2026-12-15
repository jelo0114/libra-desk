import { onBeforeUnmount, onMounted, ref } from 'vue';

export function useCategorySynchronization({
    endpoint,
    initialCategories = [],
    mapCategory = (category) => category,
    interval = 15000,
}) {
    const categories = ref(initialCategories.map(mapCategory));
    const error = ref('');
    const refreshing = ref(false);
    let timer = null;
    let inFlight = false;

    const refresh = async () => {
        if (
            typeof document === 'undefined'
            || document.visibilityState !== 'visible'
            || inFlight
        ) {
            return;
        }

        inFlight = true;
        refreshing.value = true;

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Category refresh failed with status ${response.status}.`);
            }

            const result = await response.json();
            if (!Array.isArray(result.categories)) {
                throw new Error('The category response was invalid.');
            }

            categories.value = result.categories.map(mapCategory);
            error.value = '';
        } catch {
            error.value = 'Categories could not be refreshed. Showing the last loaded list.';
        } finally {
            refreshing.value = false;
            inFlight = false;
        }
    };

    const onVisibilityChange = () => {
        if (document.visibilityState === 'visible') {
            void refresh();
        }
    };

    onMounted(() => {
        timer = window.setInterval(refresh, interval);
        document.addEventListener('visibilitychange', onVisibilityChange);
    });

    onBeforeUnmount(() => {
        if (timer !== null) {
            window.clearInterval(timer);
        }

        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return { categories, error, refreshing };
}
