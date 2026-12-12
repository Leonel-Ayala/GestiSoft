#!/usr/bin/env node
import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import https from 'node:https';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const repoRoot = path.resolve(__dirname, '..');

function parseArgs() {
    const args = {
        base: 'http://127.0.0.1:8000',
        email: 'hugo@gmail.com',
        password: 'admin1234',
        chromePath: process.env.CHROME_PATH || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        out: path.join(repoRoot, 'producto', 'semana-16', 'mediciones', 'accesibilidad-20261212-resumen.txt'),
    };
    for (const raw of process.argv.slice(2)) {
        if (raw.startsWith('--base=')) args.base = raw.slice(7).replace(/\/$/, '');
        else if (raw.startsWith('--email=')) args.email = raw.slice(8);
        else if (raw.startsWith('--password=')) args.password = raw.slice(11);
        else if (raw.startsWith('--chrome=')) args.chromePath = raw.slice(9);
        else if (raw.startsWith('--out=')) args.out = path.resolve(raw.slice(6));
    }
    return args;
}

function updateCookieJar(jar, rawHeaders) {
    const setCookies = Array.isArray(rawHeaders['set-cookie'])
        ? rawHeaders['set-cookie']
        : rawHeaders['set-cookie']
          ? [rawHeaders['set-cookie']]
          : [];
    for (const sc of setCookies) {
        const pair = sc.split(';')[0];
        const eq = pair.indexOf('=');
        if (eq > 0) {
            const k = pair.slice(0, eq).trim();
            const v = pair.slice(eq + 1).trim();
            jar.set(k, v);
        }
    }
}

function httpRequest(targetUrl, { method = 'GET', headers = {}, body = null } = {}) {
    return new Promise((resolve, reject) => {
        const u = new URL(targetUrl);
        const mod = u.protocol === 'https:' ? https : http;
        const req = mod.request(
            {
                hostname: u.hostname,
                port: u.port || (u.protocol === 'https:' ? 443 : 80),
                path: u.pathname + u.search,
                method,
                headers: { Connection: 'close', ...headers },
                agent: false,
            },
            (res) => {
                const chunks = [];
                res.on('data', (c) => chunks.push(c));
                res.on('end', () => {
                    resolve({
                        status: res.statusCode || 0,
                        headers: res.headers,
                        body: Buffer.concat(chunks).toString('utf8'),
                    });
                });
            },
        );
        req.on('error', reject);
        if (body !== null) req.write(body);
        req.end();
    });
}

function cookieHeader(jar) {
    return Array.from(jar.entries()).map(([k, v]) => `${k}=${v}`).join('; ');
}

async function loginAndGetCookie(base, email, password) {
    const jar = new Map();
    const res1 = await httpRequest(`${base}/login`);
    updateCookieJar(jar, res1.headers);

    const xsrfRaw = jar.get('XSRF-TOKEN') || '';
    const xsrfToken = decodeURIComponent(xsrfRaw);
    const payload = JSON.stringify({ email, password });

    const res2 = await httpRequest(`${base}/login`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Content-Length': String(Buffer.byteLength(payload)),
            Accept: 'application/json',
            Cookie: cookieHeader(jar),
            'X-XSRF-TOKEN': xsrfToken,
            Referer: `${base}/login`,
        },
        body: payload,
    });
    updateCookieJar(jar, res2.headers);

    if (res2.status >= 400) {
        throw new Error(`Fallo login HTTP ${res2.status}: ${res2.body.slice(0, 200)}`);
    }

    // Confirmar sesión consultando /dashboard
    const check = await httpRequest(`${base}/dashboard`, {
        headers: { Cookie: cookieHeader(jar) },
    });
    if (check.status !== 200) {
        throw new Error(`Sesión no autenticada en /dashboard (HTTP ${check.status})`);
    }
    updateCookieJar(jar, check.headers);
    return cookieHeader(jar);
}

function runLighthouse(url, headersFile, chromePath, tmpOutJson) {
    const npxCmd = process.platform === 'win32' ? 'npx.cmd' : 'npx';
        const lhArgs = [
        '--yes',
        'lighthouse',
        url,
        '--only-categories=accessibility',
        '--output=json',
        `--output-path=${tmpOutJson}`,
        '--max-wait-for-load=45000',
        '--quiet',
        '--chrome-flags=--headless=new --no-sandbox --disable-gpu --ignore-certificate-errors',
    ];
    if (headersFile) {
        lhArgs.push(`--extra-headers=${headersFile}`);
    }

    const res = spawnSync(npxCmd, lhArgs, {
        env: { ...process.env, CHROME_PATH: chromePath },
        encoding: 'utf8',
        shell: process.platform === 'win32',
        maxBuffer: 25 * 1024 * 1024,
    });

    if (!fs.existsSync(tmpOutJson)) {
        throw new Error(`Lighthouse no generó reporte para ${url} (code=${res.status}): ${res.stderr || res.stdout}`);
    }
    const report = JSON.parse(fs.readFileSync(tmpOutJson, 'utf8'));
    return report;
}

async function main() {
    const args = parseArgs();
    if (!fs.existsSync(args.chromePath)) {
        throw new Error(`Navegador Chromium/Edge no encontrado en: ${args.chromePath}`);
    }

    const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'gestisoft-lh-'));
    try {
        const cookieStr = await loginAndGetCookie(args.base, args.email, args.password);
        const headersFile = path.join(tmpDir, 'headers.json');
        fs.writeFileSync(headersFile, JSON.stringify({ Cookie: cookieStr }), 'utf8');

        const routes = [
            { path: '/login', auth: false, name: 'Login Público' },
            { path: '/pos', auth: true, name: 'Punto de Venta (POS)' },
            { path: '/cajas', auth: true, name: 'Auditoría de Cajas' },
            { path: '/dashboard', auth: true, name: 'Dashboard Estadístico (PBI-05)' },
        ];

        const keyAuditIds = [
            'color-contrast',
            'label',
            'button-name',
            'link-name',
            'html-has-lang',
            'document-title',
            'aria-valid-attr',
            'heading-order',
        ];

        const results = [];
        for (const r of routes) {
            const outJson = path.join(tmpDir, `${r.path.replace(/\W+/g, '_') || 'root'}.json`);
            const lhr = runLighthouse(`${args.base}${r.path}`, r.auth ? headersFile : null, args.chromePath, outJson);
            if (lhr.runtimeError) {
                console.log(`[Lighthouse runtimeError on ${r.path}] ${lhr.runtimeError.code}: ${lhr.runtimeError.message}`);
            }
            const acc = lhr.categories?.accessibility;
            const score = acc ? Math.round((acc.score || 0) * 100) : 0;
            const finalUrl = lhr.finalDisplayedUrl || lhr.requestedUrl;

            const failed = [];
            for (const ref of acc?.auditRefs || []) {
                const aud = lhr.audits?.[ref.id];
                if (!aud) continue;
                if (aud.scoreDisplayMode === 'binary' && aud.score !== 1 && ref.weight > 0) {
                    const items = aud.details?.items || [];
                    const snippets = items.slice(0, 3).map((it) => it.node?.snippet || it.node?.selector || '').filter(Boolean);
                    failed.push(`${ref.id} (score=${aud.score}, items=${items.length}): ${aud.title}${snippets.length ? ' -> ' + snippets.join(' | ') : ''}`);
                }
            }

            const keyStatus = {};
            for (const id of keyAuditIds) {
                const a = lhr.audits?.[id];
                if (!a) keyStatus[id] = 'N/A';
                else if (a.scoreDisplayMode === 'notApplicable') keyStatus[id] = 'N/A (sin elementos)';
                else keyStatus[id] = a.score === 1 ? 'PASS' : `FAIL (${a.score})`;
            }

            results.push({ ...r, score, finalUrl, keyStatus, failed, lighthouseVersion: lhr.lighthouseVersion });
            console.log(`[Lighthouse] ${r.path} -> ${score}/100 (finalUrl=${finalUrl})`);
            if (failed.length > 0) {
                for (const f of failed) console.log(`   - FAIL: ${f}`);
            }
        }

        const now = new Date().toISOString();
        const lines = [
            '=== AUDITORÍA AUTOMATIZADA DE ACCESIBILIDAD WCAG 2.1 AA (LIGHTHOUSE) ===',
            `Fecha de ejecución (UTC): ${now}`,
            `Base URL: ${args.base}`,
            `Navegador: ${path.basename(args.chromePath)} (headless)`,
            `Lighthouse versión: ${results[0]?.lighthouseVersion || 'desconocida'}`,
            'Umbral objetivo: >= 90 / 100 en todas las rutas críticas',
            '',
            '--- RESULTADOS POR RUTA ---',
        ];
        for (const r of results) {
            lines.push(
                `${r.path.padEnd(12)} | Puntaje: ${String(r.score).padStart(3)}/100 | ` +
                `Contraste: ${r.keyStatus['color-contrast']} | Labels: ${r.keyStatus['label']} | ` +
                `Botones: ${r.keyStatus['button-name']} | Enlaces: ${r.keyStatus['link-name']} | ` +
                `Lang: ${r.keyStatus['html-has-lang']} | ARIA: ${r.keyStatus['aria-valid-attr']} | ` +
                `Headings: ${r.keyStatus['heading-order']}`
            );
            if (r.failed.length > 0) {
                for (const f of r.failed) lines.push(`  [HALLAZGO] ${f}`);
            }
        }

        fs.mkdirSync(path.dirname(args.out), { recursive: true });
        fs.writeFileSync(args.out, lines.join('\n') + '\n', 'utf8');
        console.log(`Resumen guardado en: ${args.out}`);

        const below = results.filter((r) => r.score < 90);
        if (below.length > 0) {
            process.exitCode = 2;
        }
    } finally {
        fs.rmSync(tmpDir, { recursive: true, force: true });
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
