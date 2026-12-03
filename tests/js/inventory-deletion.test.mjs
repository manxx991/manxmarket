import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import http from 'node:http';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { after, before, test } from 'node:test';

const root = fileURLToPath(new URL('../../', import.meta.url));
const scratch = process.env.TMPDIR || os.tmpdir();
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
const unsafeName = `Produk O'Brien "besar" <img src=x onerror="window.__xss=1">`;
let server, browser, profile, socket, port, fixtures;
let sequence = 0;
let runtimeErrors = [];
let requests = [];
let pageLoads = 0;
let reply = { status: 200, body: { success: true, message: 'Berhasil dihapus.' }, delay: 0 };
const pending = new Map();

function command(method, params = {}) {
    return new Promise((resolve, reject) => {
        const id = ++sequence;
        pending.set(id, { resolve, reject });
        socket.send(JSON.stringify({ id, method, params }));
    });
}
async function evaluate(expression) {
    const result = await command('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text);
    return result.result.value;
}
async function waitFor(expression) {
    for (let i = 0; i < 100; i++) {
        if (await evaluate(expression)) return;
        await delay(20);
    }
    throw new Error(`Timed out: ${expression}`);
}
async function loadPage(tab = 'products') {
    requests = [];
    runtimeErrors = [];
    reply = { status: 200, body: { success: true, message: 'Berhasil dihapus.' }, delay: 0 };
    await evaluate('window.__fixtureReady = false');
    await command('Page.navigate', { url: `http://127.0.0.1:${port}/store/public/inventory?tab=${tab}` });
    await waitFor('window.__fixtureReady === true');
}

before(async () => {
    server = http.createServer(async (req, res) => {
        const url = new URL(req.url, 'http://127.0.0.1');
        if (/\/api\/inventory\/(product|category)\/\d+$/.test(url.pathname)) {
            requests.push({ method: req.method, url: req.url, token: req.headers['x-csrf-token'], accept: req.headers.accept });
            const response = { ...reply };
            if (response.delay) await delay(response.delay);
            if (response.disconnect) { req.socket.destroy(); return; }
            res.writeHead(response.status, { 'Content-Type': typeof response.body === 'string' ? 'text/html' : 'application/json' });
            res.end(typeof response.body === 'string' ? response.body : JSON.stringify(response.body));
        } else if (url.pathname === '/store/public/inventory') {
            pageLoads++;
            res.setHeader('Content-Type', 'text/html; charset=utf-8');
            const key = url.searchParams.get('tab') === 'categories' ? 'categories' : 'products';
            res.end(fixtures[key]);
        } else {
            const relative = url.pathname.replace(/^\/store\/public\//, '');
            const file = path.resolve(root, 'public', relative);
            if (!file.startsWith(path.resolve(root, 'public') + path.sep)) { res.writeHead(404); res.end(); return; }
            try {
                const target = relative === 'assets/js/app.min.js' ? path.join(root, process.env.APP_BUNDLE || 'public/assets/js/app.js') : file;
                const types = { '.js': 'application/javascript', '.css': 'text/css', '.png': 'image/png', '.webp': 'image/webp', '.svg': 'image/svg+xml' };
                res.setHeader('Content-Type', types[path.extname(target)] || 'application/octet-stream');
                res.end(await readFile(target));
            } catch { res.writeHead(404); res.end(); }
        }
    });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    port = server.address().port;
    const php = `
        require 'vendor/autoload.php';
        $factory = new class { use Tests\\CreatesApplication; };
        $app = $factory->createApplication();
        Illuminate\\Support\\Facades\\Artisan::call('migrate', ['--force' => true]);
        $app['session']->driver()->start();
        $request = Illuminate\\Http\\Request::create(getenv('APP_URL').'/inventory', 'GET');
        $request->setLaravelSession($app['session']->driver());
        $app->instance('request', $request);
        Illuminate\\Support\\Facades\\URL::forceRootUrl(getenv('APP_URL'));
        $owner = App\\Models\\User::factory()->create(['role' => 'owner', 'is_active' => 1]);
        Illuminate\\Support\\Facades\\Auth::setUser($owner);
        $name = base64_decode('${Buffer.from(unsafeName).toString('base64')}');
        $category = App\\Models\\Category::create(['name' => $name, 'slug' => 'uji-hapus']);
        App\\Models\\Product::create([
            'sku' => 'DELETE-BROWSER', 'name' => $name, 'unit' => 'pcs',
            'category_id' => $category->id, 'cost_price' => 6000, 'retail_price' => 10000,
            'stock' => 10, 'min_stock' => 2, 'is_active' => 1,
        ]);
        $pages = [];
        foreach (['products', 'categories'] as $tab) {
            $request->query->set('tab', $tab);
            $pages[$tab] = app(App\\Http\\Controllers\\InventoryController::class)->index($request)->render();
        }
        echo json_encode($pages, JSON_THROW_ON_ERROR);
    `;
    fixtures = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', ['-r', php], {
        cwd: root, encoding: 'utf8', maxBuffer: 1024 * 1024,
        env: { ...process.env, APP_ENV: 'testing', APP_CONFIG_CACHE: 'tests/.phpunit-no-config-cache.php',
            APP_URL: `http://127.0.0.1:${port}/store/public`, DB_CONNECTION: 'sqlite', DB_DATABASE: ':memory:',
            DB_URL: '(null)', SESSION_DRIVER: 'array', CACHE_STORE: 'array', CACHE_DRIVER: 'array', BCRYPT_ROUNDS: '4' },
    }));
    for (const key of Object.keys(fixtures)) {
        fixtures[key] = fixtures[key].replace(/<link\b[^>]*href="https:\/\/[^"]*"[^>]*>/g, '')
            .replace('</body>', '<script>window.__fixtureReady = true;</script></body>');
    }
    const executable = process.env.CHROME_BINARY || [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        '/usr/bin/chromium', '/usr/bin/google-chrome',
    ].find(existsSync);
    assert.ok(executable, 'Set CHROME_BINARY to a Chromium executable');
    profile = await mkdtemp(path.join(scratch, 'manxmarket-delete-'));
    browser = spawn(executable, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore' });
    let debugPort;
    for (let i = 0; i < 150; i++) {
        try { debugPort = (await readFile(path.join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); }
    }
    assert.ok(debugPort, 'Chromium did not expose its debugging port');
    const targets = await (await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json();
    socket = new WebSocket(targets.find(target => target.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.addEventListener('open', resolve, { once: true }); socket.addEventListener('error', reject, { once: true }); });
    socket.addEventListener('message', event => {
        const message = JSON.parse(event.data);
        if (message.method === 'Runtime.exceptionThrown') runtimeErrors.push(message.params.exceptionDetails.exception?.description || message.params.exceptionDetails.text);
        const request = pending.get(message.id);
        if (!request) return;
        pending.delete(message.id);
        if (message.error) request.reject(new Error(message.error.message)); else request.resolve(message.result);
    });
    await command('Runtime.enable');
    await command('Page.enable');
});
after(async () => {
    socket?.close();
    if (browser && browser.exitCode === null) await new Promise(resolve => { browser.once('exit', resolve); browser.kill(); });
    server?.closeAllConnections();
    if (server) await new Promise(resolve => server.close(resolve));
    if (profile) await rm(profile, { recursive: true, force: true, maxRetries: 10, retryDelay: 100 });
});

test('confirmation fails closed when the modal is unavailable', async () => {
    await loadPage();
    const confirmed = await evaluate(`(async () => {
        document.getElementById('globalConfirmModal').remove();
        return await window.showConfirmDialog({ variant: 'danger' });
    })()`);
    assert.equal(confirmed, false);
    assert.deepEqual(runtimeErrors, []);
});

test('confirmation renders names literally and traps keyboard focus until cancellation', async () => {
    await loadPage();
    await evaluate(`(() => {
        const trigger = document.createElement('button');
        trigger.id = 'testTrigger'; trigger.textContent = 'Hapus'; document.body.append(trigger); trigger.focus();
        window.__answer = null;
        window.showConfirmDialog({ variant: 'danger', message: ${JSON.stringify(unsafeName)}, details: ${JSON.stringify(unsafeName)} })
            .then(answer => window.__answer = answer);
    })()`);
    await delay(80);
    assert.deepEqual(await evaluate(`({ text: document.getElementById('globalConfirmMessage').textContent,
        details: document.getElementById('globalConfirmDetailsText').textContent,
        unsafe: document.querySelectorAll('#globalConfirmModal img').length, xss: window.__xss || 0,
        focus: document.activeElement.id })`), {
        text: unsafeName, details: unsafeName, unsafe: 0, xss: 0, focus: 'globalConfirmCancelBtn',
    });
    await evaluate(`document.getElementById('globalConfirmActionBtn').focus()`);
    await command('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    await command('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9 });
    assert.equal(await evaluate(`document.activeElement.closest('#globalConfirmModal') !== null`), true);
    await command('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    assert.equal(await evaluate('window.__answer'), false);
    assert.equal(await evaluate('document.activeElement.id'), 'testTrigger');
    assert.deepEqual(runtimeErrors, []);
});

test('a second confirmation cannot replace an unresolved destructive decision', async () => {
    await loadPage();
    await evaluate(`(() => {
        window.__first = null; window.__second = null;
        window.showConfirmDialog({ title: 'Produk pertama', variant: 'danger' }).then(value => window.__first = value);
        window.showConfirmDialog({ title: 'Produk kedua', variant: 'danger' }).then(value => window.__second = value);
    })()`);
    assert.equal(await evaluate('window.__second'), false);
    assert.equal(await evaluate(`document.getElementById('globalConfirmTitle').textContent`), 'Produk pertama');
    await evaluate(`document.getElementById('globalConfirmCancelBtn').click()`);
    assert.equal(await evaluate('window.__first'), false);
});

for (const [type, tab] of [['product', 'products'], ['category', 'categories']]) {
    test(`${type}: cancel makes no request; confirmed delete is sent once with CSRF and delayed reload`, async () => {
        await loadPage(tab);
        const selector = `[data-delete-type="${type}"]`;
        assert.equal(await evaluate(`document.querySelector(${JSON.stringify(selector)})?.dataset.deleteName`), unsafeName);
        await evaluate(`(() => { const button = document.querySelector(${JSON.stringify(selector)}); button.focus(); button.click(); button.click(); })()`);
        assert.equal(await evaluate(`document.getElementById('globalConfirmModal').classList.contains('active')`), true);
        assert.ok((await evaluate(`document.getElementById('globalConfirmMessage').textContent`)).includes(unsafeName));
        const details = await evaluate(`document.getElementById('globalConfirmDetailsText').textContent`);
        assert.ok(details.includes(type === 'product' ? 'Riwayat' : 'Umum'));
        await evaluate(`document.getElementById('globalConfirmCancelBtn').click()`);
        assert.equal(requests.length, 0);
        assert.equal(await evaluate(`document.activeElement.matches(${JSON.stringify(selector)})`), true);
        const loadsBefore = pageLoads;
        const token = await evaluate(`document.querySelector('meta[name="csrf-token"]').content`);
        reply.delay = 180;
        await evaluate(`document.querySelector(${JSON.stringify(selector)}).click(); document.getElementById('globalConfirmActionBtn').click();`);
        await waitFor(`document.querySelector(${JSON.stringify(selector)}).disabled`);
        await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
        assert.equal(await evaluate(`document.querySelector(${JSON.stringify(selector)}).getAttribute('aria-busy')`), 'true');
        await waitFor(`document.getElementById('toastContainer').textContent.includes('Berhasil dihapus.')`);
        assert.equal(requests.length, 1);
        assert.deepEqual(requests[0], { method: 'DELETE', url: `/store/public/api/inventory/${type}/1`, token, accept: 'application/json' });
        assert.equal(await evaluate(`document.querySelector(${JSON.stringify(selector)}).disabled`), true);
        assert.equal(pageLoads, loadsBefore, 'success feedback must remain visible before reload');
        await delay(1200);
        assert.equal(pageLoads, loadsBefore + 1);
        assert.deepEqual(runtimeErrors, []);
    });
}

for (const [type, tab] of [['product', 'products'], ['category', 'categories']]) {
    for (const outcome of [401, 419, 403, 404, 500, 'non-json', 'network', 'timeout', 'missing-token']) {
        test(`${type}: ${outcome} shows recovery feedback and permits retry without reloading`, async () => {
            await loadPage(tab);
            const loadsBefore = pageLoads;
            const selector = `[data-delete-type="${type}"]`;
            await evaluate(`(() => {
                const nativeFetch = window.fetch.bind(window);
                window.__deleteFetchCalls = 0;
                window.fetch = (...args) => { window.__deleteFetchCalls++; return nativeFetch(...args); };
            })()`);
            reply = typeof outcome === 'number'
                ? { status: outcome, body: { success: false, message: '<img src=x onerror="window.__xss=1">SQL private error' } }
                : { status: 200, body: outcome === 'non-json' ? '<html>Login required</html>' : { success: true },
                    disconnect: outcome === 'network', delay: outcome === 'timeout' ? 500 : 0 };
            if (outcome === 'timeout') await evaluate(`(() => {
                const nativeTimeout = window.setTimeout;
                window.setTimeout = (callback, ms, ...args) => nativeTimeout(callback, ms === 15000 ? 20 : ms, ...args);
            })()`);
            if (outcome === 'missing-token') await evaluate(`document.querySelector('meta[name="csrf-token"]').remove()`);
            await evaluate(`document.querySelector(${JSON.stringify(selector)}).focus(); document.querySelector(${JSON.stringify(selector)}).click(); document.getElementById('globalConfirmActionBtn').click();`);
            await waitFor(`document.getElementById('toastContainer').textContent.trim().length > 0 && !document.querySelector(${JSON.stringify(selector)}).disabled`);
            const message = await evaluate(`document.getElementById('toastContainer').textContent`);
            const expected = [401, 419, 'missing-token'].includes(outcome) ? /Sesi.*berakhir/
                : outcome === 403 ? /tidak memiliki izin/i
                : outcome === 404 ? /tidak ditemukan|sudah dihapus/
                : outcome === 'network' ? /Koneksi terputus/
                : outcome === 'timeout' ? /Batas waktu/
                : /Gagal menghapus/;
            assert.match(message, expected);
            assert.ok(!message.includes('SQL private error'));
            assert.equal(await evaluate('window.__xss || 0'), 0);
            assert.equal(await evaluate(`document.querySelector(${JSON.stringify(selector)}).textContent`), 'Hapus');
            assert.equal(await evaluate(`document.querySelector(${JSON.stringify(selector)}).hasAttribute('aria-busy')`), false);
            assert.equal(await evaluate('window.__deleteFetchCalls'), outcome === 'missing-token' ? 0 : 1);
            if (outcome === 'network') {
                // Chromium may retry an idempotent DELETE after a dropped socket.
                assert.ok(requests.length > 0);
                assert.ok(requests.every(request => request.method === 'DELETE' && request.url === `/store/public/api/inventory/${type}/1`));
            } else {
                assert.equal(requests.length, outcome === 'missing-token' ? 0 : 1);
            }
            assert.equal(pageLoads, loadsBefore);
            await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
            assert.equal(await evaluate(`document.getElementById('globalConfirmModal').classList.contains('active')`), true);
            await evaluate(`document.getElementById('globalConfirmCancelBtn').click()`);
            assert.deepEqual(runtimeErrors, []);
        });
    }
}

for (const theme of ['light', 'dark']) {
    for (const width of [390, 1280]) {
        for (const [type, tab] of [['product', 'products'], ['category', 'categories']]) {
            test(`${type}: ${theme} ${width}px dialog fits, has accessible targets and supports keyboard close`, async () => {
                await command('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width < 768 });
                await loadPage(tab);
                const selector = `[data-delete-type="${type}"]`;
                await evaluate(`(() => {
                    document.documentElement.classList.toggle('dark', ${theme === 'dark'});
                    const button = document.querySelector(${JSON.stringify(selector)});
                    button.dataset.deleteName = 'ProdukDenganNamaSangatPanjang'.repeat(8);
                    button.scrollIntoView({ block: 'center' }); button.focus(); button.click();
                })()`);
                const state = await evaluate(`(() => {
                    const modal = document.getElementById('globalConfirmModal');
                    const panel = modal.firstElementChild;
                    const rect = panel.getBoundingClientRect();
                    const rgba = value => value.match(/[\\d.]+/g).map(Number);
                    const background = element => {
                        const ancestors = [];
                        for (let node = element; node; node = node.parentElement) ancestors.unshift(node);
                        return ancestors.reduce((base, node) => {
                            const color = rgba(getComputedStyle(node).backgroundColor);
                            const alpha = color.length > 3 ? color[3] : 1;
                            return base.map((channel, index) => color[index] * alpha + channel * (1 - alpha));
                        }, [255, 255, 255]);
                    };
                    const luminance = color => color.slice(0, 3).map(channel => {
                        const value = channel / 255;
                        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
                    }).reduce((total, channel, index) => total + channel * [0.2126, 0.7152, 0.0722][index], 0);
                    const contrast = element => {
                        const foreground = rgba(getComputedStyle(element).color);
                        const bg = background(element);
                        const a = luminance(foreground), b = luminance(bg);
                        return { id: element.id || 'deleteTrigger', foreground, background: bg, ratio: (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05) };
                    };
                    return { fits: rect.left >= 0 && rect.right <= innerWidth && rect.top >= 0 && rect.bottom <= innerHeight,
                        contrast: ['globalConfirmTitle', 'globalConfirmMessage', 'globalConfirmDetailsText', 'globalConfirmCancelBtn', 'globalConfirmActionBtn'].map(id => contrast(document.getElementById(id))).concat(contrast(document.querySelector(${JSON.stringify(selector)}))),
                        wraps: panel.scrollWidth <= panel.clientWidth,
                        description: modal.getAttribute('aria-describedby'),
                        targets: [...modal.querySelectorAll('button')].map(button => ({ width: button.getBoundingClientRect().width, height: button.getBoundingClientRect().height })),
                        triggerHeight: document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect().height };
                })()`);
                assert.equal(state.fits, true);
                assert.equal(state.wraps, true);
                assert.ok(state.description?.includes('globalConfirmMessage'));
                assert.ok(state.targets.every(target => target.width >= 44 && target.height >= 44), JSON.stringify(state.targets));
                assert.ok(state.triggerHeight >= 44);
                assert.ok(state.contrast.every(pair => pair.ratio >= 4.5), JSON.stringify(state.contrast));
                if (process.env.DELETE_SCREENSHOT_DIR) {
                    await writeFile(path.join(process.env.DELETE_SCREENSHOT_DIR, `delete-${type}-${theme}-${width}.json`), JSON.stringify(state, null, 2));
                    const image = await command('Page.captureScreenshot', { format: 'png' });
                    await writeFile(path.join(process.env.DELETE_SCREENSHOT_DIR, `delete-${type}-${theme}-${width}.png`), Buffer.from(image.data, 'base64'));
                }
                await command('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
                assert.equal(await evaluate(`document.getElementById('globalConfirmModal').classList.contains('hidden')`), true);
                assert.equal(await evaluate(`document.activeElement.matches(${JSON.stringify(selector)})`), true);
                assert.equal(requests.length, 0);
                assert.deepEqual(runtimeErrors, []);
            });
        }
    }
}
