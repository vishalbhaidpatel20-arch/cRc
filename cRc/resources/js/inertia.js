import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

const screens = import.meta.glob('./pages/**/*.vue');

function recover() {
    const message = document.getElementById('desk-recovery');
    if (message) message.hidden = false;
}

window.addEventListener('vite:preloadError', event => {
    event.preventDefault();
    recover();
});

createInertiaApp({
    async resolve(name) {
        const load = screens['./pages/' + name + '.vue'];
        if (!load) throw new Error('Unknown page ' + name);
        const guest = name === 'Landing' || name === 'Auth/Login';
        const [{ default: screen }, { default: layout }] = await Promise.all([
            load(),
            guest ? import('./Layouts/GuestLayout.vue') : import('./Layouts/AppLayout.vue'),
        ]);

        screen.inheritAttrs = false;
        screen.layout = (render, page) => render(layout, {
            model: page.props.shell,
            title: page.props.pageTitle,
            ...(guest && { landing: name === 'Landing' }),
        }, { default: () => page });
        return screen;
    },

    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        app.use(plugin);
        app.mount(el);
        document.getElementById('desk-recovery').hidden = true;
    },
}).catch(error => {
    console.error('Unable to start the desk', error);
    recover();
});
