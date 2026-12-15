import { onBeforeUnmount, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

export function useInertiaPolling(only, { interval = 15000, enabled = () => true, data = () => ({}) } = {}) {
    let timer = null;
    let refreshing = false;

    const reload = () => {
        if (
            typeof document === 'undefined'
            || document.visibilityState !== 'visible'
            || refreshing
            || !enabled()
        ) {
            return;
        }

        refreshing = true;
        router.reload({
            only: typeof only === 'function' ? only() : only,
            data: data(),
            preserveState: true,
            preserveScroll: true,
            onFinish: () => {
                refreshing = false;
            },
        });
    };

    const onVisibilityChange = () => {
        if (document.visibilityState === 'visible') {
            reload();
        }
    };

    onMounted(() => {
        timer = window.setInterval(reload, interval);
        document.addEventListener('visibilitychange', onVisibilityChange);
    });

    onBeforeUnmount(() => {
        if (timer !== null) {
            window.clearInterval(timer);
        }

        document.removeEventListener('visibilitychange', onVisibilityChange);
    });
}
