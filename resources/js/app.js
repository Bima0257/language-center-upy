import '@vuepic/vue-datepicker/dist/main.css';
import '../css/app.css';
import './bootstrap.js';
import '@aejkatappaja/phantom-ui';
import 'floating-vue/dist/style.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import FloatingVue from 'floating-vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import ToastProvider from './Components/ToastProvider.vue';
import GlobalLoadingScreen from './Components/Shared/GlobalLoadingScreen.vue';
import { setupGlobalLoadingRouter } from './Composables/useGlobalLoadingRouter';
import { queueNotification } from './Composables/useDeferredNotifications';

if (typeof window !== 'undefined' && typeof route !== 'undefined') {
    window.route = window.route || route;
}

const appName = import.meta.env.VITE_APP_NAME || 'UPY Language Test';

const baseComponents = import.meta.glob('./Components/Base/*.vue', { eager: true });
const pageComponents = import.meta.glob('./Pages/**/*.vue');

setupGlobalLoadingRouter();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            pageComponents,
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({
            render() {
                return h('div', null, [
                    h(ToastProvider),
                    h(GlobalLoadingScreen),
                    h(App, props),
                ])
            }
        });

        Object.entries(baseComponents).forEach(([path, module]) => {
            app.component(path.split('/').pop().replace(/\.vue$/, ''), module.default);
        });

        const mountedApp = app
            .use(plugin)
            .use(ZiggyVue)
            .use(FloatingVue, {
                themes: {
                    app: {
                        $extend: 'dropdown',
                        $resetCss: true,
                    },
                },
            })
            .mount(el);

        const initialFlash = props.initialPage?.props?.flash;

        if (initialFlash?.success) {
            queueNotification('success', initialFlash.success);
        }
        if (initialFlash?.error) {
            queueNotification('error', initialFlash.error);
        }

        return mountedApp;
    },
    progress: {
        color: 'var(--color-secondary)',
    },
});

router.on('success', (event) => {
    const page = event?.detail?.page || event?.page;
    if (!page?.props) return;
    if (page.props.flash?.success) {
        queueNotification('success', page.props.flash.success);
    }
    if (page.props.flash?.error) {
        queueNotification('error', page.props.flash.error);
    }
    if (page.props.status) {
        queueNotification('info', page.props.status);
    }
});

router.on('error', (event) => {
    const errors = event?.detail?.errors || event?.errors;
    if (!errors) return;
    const messages = Object.values(errors).flat().filter(Boolean);
    if (messages.length > 0) {
        queueNotification('error', messages[0]);
    }
});

let logoutSedangBerjalan = false;

function pathnameKunjungan(url) {
    if (!url) return '';

    if (typeof url === 'string') {
        try {
            return new URL(url, window.location.origin).pathname;
        } catch {
            return '';
        }
    }

    return url.pathname || '';
}

router.on('before', (event) => {
    const visit = event?.detail?.visit;

    if (
        pathnameKunjungan(visit?.url) === '/logout'
        && String(visit?.method ?? '').toLowerCase() === 'post'
    ) {
        logoutSedangBerjalan = true;
    }
});

router.on('success', () => {
    if (!logoutSedangBerjalan) return;

    logoutSedangBerjalan = false;
    router.clearHistory();
});

router.on('error', () => {
    logoutSedangBerjalan = false;
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;

    router.reload({ preserveScroll: true });
});
