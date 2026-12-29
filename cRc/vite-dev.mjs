import { readdirSync, readFileSync } from 'node:fs';
import { relative } from 'node:path';

// A stale public/hot can point to another project that took over the same port.
function ownsPort(port) {
    const directory = 'node_modules/.vite/lock';
    return readdirSync(directory).some(file => {
        if (!file.endsWith('.json')) return false;
        try {
            const lock = JSON.parse(readFileSync(`${directory}/${file}`, 'utf8'));
            if (lock.command !== 'dev' || lock.mode !== 'development' || relative(process.cwd(), lock.root)) return false;
            if (!lock.urls?.local.some(url => new URL(url).port === port)) return false;
            process.kill(lock.pid, 0); // Check liveness without sending a signal.
            return true;
        } catch {
            return false;
        }
    });
}

async function runningServer() {
    try {
        const url = new URL(readFileSync('public/hot', 'utf8').trim());
        if (!['localhost', '127.0.0.1', '[::1]'].includes(url.hostname) || !ownsPort(url.port)) return;
        const response = await fetch(url.origin, {
            headers: { Accept: 'text/x-vite-ping' },
            redirect: 'error',
            signal: AbortSignal.timeout(1500),
        });
        if (response.status === 204) return url.origin;
    } catch {
        // Missing, stale or unreadable state: let Vite perform its normal startup checks.
    }
}

const server = process.argv.length === 2 && await runningServer();
if (server) {
    console.log(`Vite is already running for this project at ${server}. Keep the original terminal open.`);
} else {
    await import(new URL('bin/vite.js', import.meta.resolve('vite/package.json')));
}
