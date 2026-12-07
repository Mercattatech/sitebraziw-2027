// Transforma a captura bruta (.cache/raw) no site estático final (site/).
// Uso: node scripts/gerar-estatico.mjs
// - Remove dependências do WordPress/servidor (pagespeed, CleanTalk, wp-json, feeds, oEmbed)
// - Reescreve URLs absolutas https://braziw.com.br/... para caminhos da raiz (/...)
//   (exceto canonical, og:*, JSON-LD e sitemap, que continuam absolutos para SEO)
// - Aponta os formulários do Elementor para /api/formulario.php
// - Copia os bundles JS/CSS carregados sob demanda pelo Elementor
// - Baixa do site no ar qualquer arquivo referenciado que ainda falte
// - Gera 404.html, sitemap.xml, robots.txt e .htaccess (redirecionamentos)

import fs from 'node:fs/promises';
import fss from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const RAW = path.join(ROOT, '.cache', 'raw');
const OUT = path.join(ROOT, 'site');
const ORIGIN = 'https://braziw.com.br';
const EXTERNAL_PREFIXES = ['/aulas/', '/blog/', '/old/', '/sitenovo/', '/sophie/', '/sophie-antigo/', '/vendas/', '/wp/', '/cgi-bin/'];
const FORM_ENDPOINT = '/api/formulario.php';

// Pastas do WordPress cujo conteúdo o Elementor carrega dinamicamente (chunks webpack, libs).
// Copiadas do snapshot do WordPress que está no histórico git (mesmas versões do site no ar).
const LAZY_DIRS = [
  'wp-content/plugins/elementor/assets/js',
  'wp-content/plugins/elementor/assets/lib',
  'wp-content/plugins/elementor/assets/css',
  'wp-content/plugins/elementor-pro/assets/js',
  'wp-content/plugins/elementor-pro/assets/css',
  'wp-content/plugins/elementor-pro/assets/lib',
];

const manifest = JSON.parse(await fs.readFile(path.join(ROOT, '.cache', 'manifest.json'), 'utf8'));

async function walk(dir) {
  const out = [];
  for (const e of await fs.readdir(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    if (e.isDirectory()) out.push(...await walk(p)); else out.push(p);
  }
  return out;
}

const isExternalPath = p => EXTERNAL_PREFIXES.some(x => (p + '/').startsWith(x));

// --- Transformações de HTML -------------------------------------------------

function protect(html) {
  // Trechos que devem manter URLs absolutas (SEO): canonical, og/twitter, JSON-LD.
  const saved = [];
  const keep = s => { saved.push(s); return `\u0000KEEP${saved.length - 1}\u0000`; };
  html = html
    .replace(/<script\b[^>]*application\/ld\+json[^>]*>[\s\S]*?<\/script>/g, keep)
    .replace(/<link\b[^>]*rel=["']?canonical[^>]*>/g, keep)
    .replace(/<meta\b[^>]*(?:property|name)=["']?(?:og:|twitter:|article:)[^>]*>/g, keep);
  return { html, restore: s => s.replace(/\u0000KEEP(\d+)\u0000/g, (_, i) => saved[+i]) };
}

function rewriteUrls(text) {
  // JSON escapado: https:\/\/braziw.com.br\/x -> \/x
  text = text.replace(/(?:https?:)?\\\/\\\/(?:www\.)?braziw\.com\.br(\\\/[^"'\s]*)?/g, (m, rest = '') => {
    const p = rest.replace(/\\\//g, '/') || '/';
    return isExternalPath(p) ? m : (rest || '\\/');
  });
  // Normal: https://braziw.com.br/x -> /x
  text = text.replace(/(?:https?:)?\/\/(?:www\.)?braziw\.com\.br(\/[^"'\s<>)]*)?/g, (m, rest = '') => {
    const p = rest || '/';
    return isExternalPath(p) ? m : p;
  });
  return text;
}

function transformHtml(html) {
  // mod_pagespeed (injetado pelo servidor)
  html = html.replace(/<script>window\.mod_pagespeed_start[^<]*<\/script>/g, '');
  html = html.replace(/<script\b[^>]*data-pagespeed-no-defer[^>]*>\/\/<!\[CDATA\[[\s\S]*?<\/script>/g, '');

  // CleanTalk anti-spam (depende do admin-ajax e do serviço externo)
  html = html.replace(/<script\b[^>]*>\s*var\s+ctPublic(?:Functions)?\s*=[\s\S]*?<\/script>/g, '');
  html = html.replace(/<script\b[^>]*(?:apbct-public-bundle|ct_bot_detector|ct-bot-detector)[^>]*><\/script>/g, '');
  html = html.replace(/<link\b[^>]*dns-prefetch[^>]*cleantalk[^>]*>/g, '');
  html = html.replace(/<input\b[^>]*apbct__email_id__elementor_form[^>]*>/g, '');

  // Links de cabeçalho que só existem com WordPress
  html = html.replace(/<link\b[^>]*(?:application\/rss\+xml|json\+oembed|xml\+oembed|api\.w\.org|wp-json|xmlrpc\.php|rel=["']?shortlink|rel=["']?EditURI|rel=["']?pingback)[^>]*>/g, '');

  // Obs.: o bloco "elementor-pro-compat-polyfill"/"elementor-cards-hero-custom-fix" aparece duas vezes
  // (tema + mu-plugin). NÃO remover a segunda cópia: ela vem depois do CSS do Elementor e é ela que
  // mantém o slider do hero com a largura certa.
  // O fallback de Swiper desse bloco criava um 2º Swiper sobre o slider se o Elementor ainda não tivesse
  // terminado 300ms após o "load". Em servidor rápido (estático/CDN) isso acontece e os dois Swipers
  // entram em loop de largura (slider com milhões de px). Só age se não houver instância e espera mais.
  html = html.replace(/(<script id=["']?elementor-pro-compat-polyfill["']?>[\s\S]*?<\/script>)/g, s => s
    .replace("!$slider.hasClass('swiper-initialized') && !$slider.data('swiper')",
             "!$slider.hasClass('swiper-initialized') && !$slider.data('swiper') && !$slider[0].swiper")
    .replace(/\}, 300\);/, '}, 2500);'));

  // Formulários: admin-ajax -> endpoint próprio (mesmo formato de resposta JSON)
  html = html.replace(/(?:https?:\\\/\\\/(?:www\.)?braziw\.com\.br)?\\\/wp-admin\\\/admin-ajax\.php/g, FORM_ENDPOINT.replace(/\//g, '\\/'));
  html = html.replace(/(?:https?:\/\/(?:www\.)?braziw\.com\.br)?\/wp-admin\/admin-ajax\.php/g, FORM_ENDPOINT);

  const { html: h, restore } = protect(html);
  return restore(rewriteUrls(h));
}

// --- Etapa 1: copiar captura e transformar ----------------------------------

await fs.rm(OUT, { recursive: true, force: true });
await fs.cp(RAW, OUT, { recursive: true });

// Bundles carregados sob demanda (do snapshot do WordPress no git)
// Origem: a pasta do WordPress (enquanto existir no projeto) ou o snapshot em .cache/wp.
for (const d of LAZY_DIRS) {
  const src = [path.join(ROOT, d), path.join(ROOT, '.cache', 'wp', d)].find(p => fss.existsSync(p));
  if (!src) { console.warn('Aviso: não encontrei', d); continue; }
  await fs.cp(src, path.join(OUT, d), {
    recursive: true, force: false, errorOnExist: false,
    // js/: apenas os chunks minificados do frontend; lib/: tudo
    filter: f => fss.statSync(f).isDirectory() || !d.endsWith('/js') || /\.bundle\.min\.js$/.test(f),
  });
}

async function transformAll() {
  for (const f of await walk(OUT)) {
    const ext = path.extname(f).toLowerCase();
    if (ext === '.html') await fs.writeFile(f, transformHtml(await fs.readFile(f, 'utf8')));
    else if (ext === '.css' || ext === '.js' || ext === '.json') {
      const t = await fs.readFile(f, 'utf8');
      const r = rewriteUrls(t);
      if (r !== t) await fs.writeFile(f, r);
    }
  }
}
await transformAll();

// --- Etapa 2: baixar o que estiver faltando ---------------------------------

function localPathFor(urlPath) {
  let dec; try { dec = decodeURIComponent(urlPath); } catch { dec = urlPath; }
  return path.join(OUT, ...dec.split('/').filter(Boolean));
}

function refsIn(text, fileUrlPath, isCss) {
  const refs = new Set();
  text = text.replace(/&quot;|&#0?34;/g, '"').replace(/&#0?39;/g, "'");
  const add = (raw) => {
    if (!raw || /^(data:|#|mailto:|tel:|javascript:|about:|blob:)/i.test(raw)) return;
    raw = raw.replace(/&#0?38;|&amp;/g, '&').replace(/\\\//g, '/');
    let u; try { u = new URL(raw, ORIGIN + fileUrlPath); } catch { return; }
    if (u.origin !== ORIGIN) return;
    const p = u.pathname;
    if (isExternalPath(p) || p === FORM_ENDPOINT) return;
    if (!/\.[a-z0-9]{1,5}$/i.test(p) || /\.(php|html)$/i.test(p)) return; // só arquivos
    refs.add(p);
  };
  for (const m of text.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) add(m[1]);
  if (isCss) {
    for (const m of text.matchAll(/@import\s+['"]([^'"]+)['"]/g)) add(m[1]);
  } else {
    for (const m of text.matchAll(/\s(?:href|src|data-src|poster|data-bg|data-href)=["']?([^"'\s>]+)/g)) add(m[1]);
    for (const m of text.matchAll(/\ssrcset=(?:"([^"]*)"|'([^']*)'|([^\s>]+))/g)) {
      for (const part of (m[1] ?? m[2] ?? m[3]).split(',')) add(part.trim().split(/\s+/)[0]);
    }
    for (const m of text.matchAll(/["'(](\\?\/wp-(?:content|includes)\\?\/[^"'\s)\\]*(?:\\\/[^"'\s)\\]*)*)/g)) add(m[1]);
  }
  return refs;
}

async function fillMissing() {
  let total = 0;
  for (let round = 1; round <= 5; round++) {
    const missing = new Set();
    for (const f of await walk(OUT)) {
      const ext = path.extname(f).toLowerCase();
      if (!['.html', '.css'].includes(ext)) continue;
      const rel = '/' + path.relative(OUT, f).split(path.sep).join('/');
      for (const r of refsIn(await fs.readFile(f, 'utf8'), rel, ext === '.css')) {
        if (!fss.existsSync(localPathFor(r))) missing.add(r);
      }
    }
    if (!missing.size) break;
    console.log(`Rodada ${round}: baixando ${missing.size} arquivo(s) faltando`);
    const list = [...missing];
    const notFound = [];
    await Promise.all(Array.from({ length: 8 }, async () => {
      while (list.length) {
        const p = list.shift();
        try {
          const r = await fetch(ORIGIN + p, { headers: { 'User-Agent': 'Mozilla/5.0 (static-export)', 'PageSpeed': 'off' } });
          if (!r.ok) { notFound.push(`${r.status} ${p}`); continue; }
          const buf = Buffer.from(await r.arrayBuffer());
          let out = buf;
          if (/\.(css|js)$/i.test(p)) out = Buffer.from(rewriteUrls(buf.toString('utf8')));
          await fs.mkdir(path.dirname(localPathFor(p)), { recursive: true });
          await fs.writeFile(localPathFor(p), out);
          total++;
        } catch (e) { notFound.push(`ERR ${p} ${e.message}`); }
      }
    }));
    if (notFound.length) {
      console.log(`  ${notFound.length} não existem nem no site original (links quebrados herdados):`);
      notFound.slice(0, 30).forEach(x => console.log('   ', x));
      // marca para não tentar de novo
      for (const x of notFound) missingForever.add(x.split(' ').pop());
      for (const x of missingForever) missing.delete(x);
      if ([...missing].every(m => missingForever.has(m))) break;
    }
  }
  return total;
}
const missingForever = new Set();
console.log('Arquivos complementares baixados:', await fillMissing());

// --- Etapa 3: arquivos de servidor e SEO ------------------------------------

const okPages = Object.entries(manifest.pages).filter(([, v]) => v.status === 200).map(([p]) => p);
const redirects = Object.entries(manifest.pages).filter(([, v]) => v.redirect);

// Páginas que redirecionavam: stub HTML (funciona em qualquer hospedagem) + regra no .htaccess
for (const [from, { redirect }] of redirects) {
  const to = redirect.startsWith('/') ? redirect : redirect;
  const file = localPathFor(from.endsWith('/') ? from + 'index.html' : from);
  if (fss.existsSync(file)) continue;
  await fs.mkdir(path.dirname(file), { recursive: true });
  await fs.writeFile(file, `<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Redirecionando…</title>` +
    `<link rel="canonical" href="${to.startsWith('/') ? ORIGIN + to : to}"><meta name="robots" content="noindex">` +
    `<meta http-equiv="refresh" content="0; url=${to}"></head><body><a href="${to}">Continuar</a></body></html>\n`);
}

const sitemap = `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n` +
  okPages.filter(p => !p.includes('/page/')).map(p => `  <url><loc>${ORIGIN}${p}</loc></url>`).join('\n') + '\n</urlset>\n';
await fs.writeFile(path.join(OUT, 'sitemap.xml'), sitemap);
// Endereços antigos do Rank Math apontam para o novo sitemap
for (const old of ['sitemap_index.xml', 'post-sitemap.xml', 'page-sitemap.xml', 'category-sitemap.xml', 'video-sitemap.xml']) {
  await fs.rm(path.join(OUT, old), { force: true });
}
await fs.writeFile(path.join(OUT, 'robots.txt'), `User-agent: *\nDisallow:\n\nSitemap: ${ORIGIN}/sitemap.xml\n`);

const htaccess = [
  '# Site estático Braziw (gerado por scripts/gerar-estatico.mjs)',
  'DirectoryIndex index.html',
  'ErrorDocument 404 /404.html',
  'Options -Indexes',
  '',
  '<IfModule mod_rewrite.c>',
  'RewriteEngine On',
  '# Força HTTPS',
  'RewriteCond %{HTTPS} off',
  'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]',
  '# Barra final nas páginas (como no WordPress)',
  'RewriteCond %{REQUEST_FILENAME} !-f',
  'RewriteCond %{REQUEST_FILENAME}/index.html -f',
  'RewriteCond %{REQUEST_URI} !/$',
  'RewriteRule ^(.*)$ /$1/ [L,R=301]',
  '# Sitemaps antigos do Rank Math',
  'RewriteRule ^(sitemap_index|post-sitemap|page-sitemap|category-sitemap|video-sitemap)\\.xml$ /sitemap.xml [L,R=301]',
  '# Feeds do WordPress -> início',
  'RewriteRule ^(.*/)?feed/?$ / [L,R=301]',
  '</IfModule>',
  '',
  '# Redirecionamentos que existiam no WordPress',
  ...redirects.map(([from, { redirect }]) => `Redirect 301 ${from} ${redirect.startsWith('/') ? redirect : redirect}`),
  '',
  '<IfModule mod_expires.c>',
  'ExpiresActive On',
  'ExpiresByType text/css "access plus 1 month"',
  'ExpiresByType application/javascript "access plus 1 month"',
  'ExpiresByType image/jpeg "access plus 6 months"',
  'ExpiresByType image/png "access plus 6 months"',
  'ExpiresByType image/webp "access plus 6 months"',
  'ExpiresByType image/svg+xml "access plus 6 months"',
  'ExpiresByType font/woff2 "access plus 1 year"',
  'ExpiresByType text/html "access plus 0 seconds"',
  '</IfModule>',
  '',
].join('\n');
await fs.writeFile(path.join(OUT, '.htaccess'), htaccess);

// Endpoint de formulário (mantido fora da captura)
await fs.cp(path.join(ROOT, 'api'), path.join(OUT, 'api'), { recursive: true });

console.log(`Pronto: ${okPages.length} páginas, ${redirects.length} redirecionamentos -> ${path.relative(ROOT, OUT)}/`);
