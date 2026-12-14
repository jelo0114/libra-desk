import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { persistRememberedLogin } from '@/Composables/useRememberedLogin';

const appName = import.meta.env.VITE_APP_NAME || 'Libra Desk';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),
    setup({ el, App, props, plugin }) {
        const rememberedLogin = props.initialPage.props.flash?.rememberedLogin;
        if (rememberedLogin) {
            persistRememberedLogin(rememberedLogin.username, rememberedLogin.remember);
        }

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#40916C',
    },
});
