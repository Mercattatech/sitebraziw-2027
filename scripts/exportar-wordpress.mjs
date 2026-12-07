// Exporta o site WordPress (no ar) para HTML estático, idêntico ao renderizado.
// Uso: node scripts/exportar-wordpress.mjs
// Saída: .cache/raw/ (bytes originais) + .cache/manifest.json
// Depois rode: node scripts/gerar-estatico.mjs  (transforma .cache/raw -> site/)

import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const RAW = path.join(ROOT, '.cache', 'raw');
const ORIGIN = 'https://braziw.com.br';
const HOST_RE = /(?:https?:)?\/\/(?:www\.)?braziw\.com\.br/;
const CONCURRENCY = 8;

// Subsites/instalações separadas: continuam apontando para o domínio, não são exportados.
export const EXTERNAL_PREFIXES = ['/aulas/', '/blog/', '/old/', '/sitenovo/', '/sophie/', '/sophie-antigo/', '/vendas/', '/wp/', '/cgi-bin/'];
const SKIP_RE = /^\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-cron\.php|wp-comments-post\.php|feed\/?|comments\/feed)|\/feed\/?$|\/embed\/?$|\/trackback\/?$/;

const pages = new Map();   // path -> {status, redirect}
const assets = new Map();  // path -> {status}
const queue = [];
const seen = new Set();

const hasExt = p => /\.[a-z0-9]{1,5}$/i.test(p.split('/').pop());

function normalize(raw, base) {
  let s = raw.replace(/&#0?38;|&amp;/g, '&').replace(/\\\//g, '/');
  let u;
  try { u = new URL(s, base); } catch { return null; }
  if (!/^(www\.)?braziw\.com\.br$/.test(u.hostname)) return null;
  let p = u.pathname.replace(/\/{2,}/g, '/');
  if (EXTERNAL_PREFIXES.some(x => (p + '/').startsWith(x))) return null;
  if (SKIP_RE.test(p)) return null;
  const isAsset = hasExt(p) && !p.endsWith('.html') && !p.endsWith('.php');
  if (!isAsset) {
    if (u.search) return null;               // ?s=, ?p=, ?replytocom ... dinâmicos
    if (p.endsWith('.php')) return null;
    if (!p.endsWith('/') && !p.endsWith('.html')) p += '/';
  }
  return { path: p, kind: isAsset ? 'asset' : 'page' };
}

function enqueue(item) {
  if (!item) return;
  const key = item.kind + ':' + item.path;
  if (seen.has(key)) return;
  seen.add(key);
  queue.push(item);
}

function localFile(p, kind) {
  let dec;
  try { dec = decodeURIComponent(p); } catch { dec = p; }
  if (kind === 'page' && dec.endsWith('/')) dec += 'index.html';
  return path.join(RAW, ...dec.split('/').filter(Boolean));
}

const URL_IN_TEXT = /(?:https?:)?(?:\\?\/){2}(?:www\.)?braziw\.com\.br(?:\\?\/[^\s"'<>()`\\]*(?:\\\/[^\s"'<>()`\\]*)*)?/g;

function discover(text, base, isCss) {
  const flat = text.replace(/\\\//g, '/');
  for (const m of flat.matchAll(/(?:https?:)?\/\/(?:www\.)?braziw\.com\.br\/[^\s"'<>()`\\,]*/g)) enqueue(normalize(m[0], base));
  // srcset pode ter vírgulas dentro do valor; acima já paramos na vírgula.
  if (isCss) {
    for (const m of text.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) if (!/^(data:|#)/.test(m[1])) enqueue(normalize(m[1], base));
    for (const m of text.matchAll(/@import\s+['"]([^'"]+)['"]/g)) enqueue(normalize(m[1], base));
  } else {
    // href/src relativos à raiz em HTML (ex.: href=/contato/)
    for (const m of text.matchAll(/\s(?:href|src|data-src|poster)=["']?(\/[^\/\s"'>][^\s"'>]*)/g)) enqueue(normalize(m[1], base));
    for (const m of text.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) if (!/^(data:|#)/.test(m[1])) enqueue(normalize(m[1], base));
  }
}

async function fetchRetry(url, opts = {}, tries = 3) {
  for (let i = 0; ; i++) {
    try {
      const r = await fetch(url, { ...opts, headers: { 'User-Agent': 'Mozilla/5.0 (static-export)', 'PageSpeed': 'off' } });
      if (r.status >= 500 && i < tries - 1) throw new Error('HTTP ' + r.status);
      return r;
    } catch (e) {
      if (i >= tries - 1) throw e;
      await new Promise(res => setTimeout(res, 1000 * (i + 1)));
    }
  }
}

async function processItem(item) {
  const url = ORIGIN + item.path;
  const r = await fetchRetry(url, { redirect: 'manual' });
  if (r.status >= 300 && r.status < 400) {
    const loc = r.headers.get('location');
    const target = loc ? new URL(loc, url) : null;
    const t = target ? normalize(target.href, url) : null;
    const rec = { status: r.status, redirect: t ? t.path : (target ? target.href : null) };
    (item.kind === 'page' ? pages : assets).set(item.path, rec);
    if (t) enqueue(t);
    return;
  }
  const buf = Buffer.from(await r.arrayBuffer());
  const type = r.headers.get('content-type') || '';
  // Uma "página" sem extensão que na verdade é arquivo (ex.: /wp-content/...) — trata como asset.
  const kind = item.kind === 'page' && !type.includes('text/html') ? 'asset' : item.kind;
  (kind === 'page' ? pages : assets).set(item.path, { status: r.status, type });
  if (r.status >= 400) return;
  const file = localFile(item.path, kind);
  await fs.mkdir(path.dirname(file), { recursive: true });
  await fs.writeFile(file, buf);
  if (kind === 'page' || /css|javascript|json|svg/.test(type) || /\.(css|js|json|svg)$/i.test(item.path)) {
    discover(buf.toString('utf8'), url, /css/.test(type) || item.path.endsWith('.css'));
  }
}

async function main() {
  await fs.mkdir(RAW, { recursive: true });
  enqueue({ path: '/', kind: 'page' });
  for (const sm of ['/sitemap_index.xml', '/post-sitemap.xml', '/page-sitemap.xml', '/category-sitemap.xml']) {
    const t = await (await fetchRetry(ORIGIN + sm)).text();
    for (const m of t.matchAll(/<loc>([^<]+)<\/loc>/g)) enqueue(normalize(m[1], ORIGIN));
  }
  for (const extra of ['/robots.txt', '/favicon.ico', '/google1d7a0c9be51e09e4.html']) enqueue({ path: extra, kind: 'asset' });

  // Página 404 do tema
  const nf = await fetchRetry(ORIGIN + '/pagina-que-nao-existe-404/');
  await fs.writeFile(path.join(RAW, '404.html'), Buffer.from(await nf.arrayBuffer()));
  discover(await (await fetchRetry(ORIGIN + '/pagina-que-nao-existe-404/')).text(), ORIGIN, false);

  let active = 0, done = 0, failed = [];
  await new Promise(resolve => {
    const pump = () => {
      while (active < CONCURRENCY && queue.length) {
        const it = queue.shift();
        active++;
        processItem(it).catch(e => failed.push(it.path + ' ' + e.message)).finally(() => {
          active--; done++;
          if (done % 100 === 0) console.log(`${done} feitos, ${queue.length} na fila`);
          pump();
        });
      }
      if (!active && !queue.length) resolve();
    };
    pump();
  });

  const manifest = {
    exportedAt: new Date().toISOString(),
    pages: Object.fromEntries([...pages].sort()),
    assets: Object.fromEntries([...assets].sort()),
    failed,
  };
  await fs.writeFile(path.join(ROOT, '.cache', 'manifest.json'), JSON.stringify(manifest, null, 2));
  const ok = [...pages.values()].filter(p => p.status === 200).length;
  console.log(`Páginas 200: ${ok}, redirecionamentos: ${[...pages.values()].filter(p => p.redirect).length}, ` +
    `assets: ${assets.size}, erros 4xx/5xx: ${[...pages, ...assets].filter(([, v]) => v.status >= 400).length}, falhas: ${failed.length}`);
}

main();
