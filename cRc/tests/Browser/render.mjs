// Render the actual Vue components for Laravel's HTML assertions without starting a web server.
import { createInterface } from 'node:readline';
import { createServer } from 'vite';
import vue from '@vitejs/plugin-vue';
import { h } from 'vue';
import { renderToString } from 'vue/server-renderer';

const vite = await createServer({
    configFile: false, plugins: [vue()], logLevel: 'silent',
    server: { middlewareMode: true, hmr: false, watch: null },
    optimizeDeps: { noDiscovery: true },
});
const load = async path => (await vite.ssrLoadModule('/resources/js/' + path + '.vue')).default;
for await (const line of createInterface({ input: process.stdin })) {
    try {
        const { component, props, partial, model } = JSON.parse(line);
        if (partial) {
            console.log(JSON.stringify({ html: await renderToString(h(await load('Components/' + partial), { model })) }));
            continue;
        }
        const layout = await load(props.shell ? 'Layouts/AppLayout' : 'Layouts/GuestLayout');
        const screen = await load('pages/' + component);
        const html = await renderToString(h(layout, {
            model: props.shell, title: props.pageTitle, landing: component === 'Landing',
        }, () => h(screen, { model: props.model })));
        console.log(JSON.stringify({ html: html.replace(/<!--.*?-->/gs, '') }));
    } catch (error) {
        console.log(JSON.stringify({ error: error.stack }));
    }
}
await vite.close();
