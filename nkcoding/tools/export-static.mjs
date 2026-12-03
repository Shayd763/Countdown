#!/usr/bin/env node
/**
 * Export the WordPress site to plain HTML for FTP hosting (e.g. Fasthosts via FileZilla).
 *
 *   node tools/export-static.mjs --base http://localhost:8099 --wp /path/to/wordpress \
 *        [--out static-site] [--site https://www.nkcoding.co.uk]
 *
 * Needs a running copy of the WordPress site with nkcoding-core, the theme and the
 * must-use plugin tools/static/nk-static-mode.php. Each page is requested with the
 * X-NK-Static header, so bookings and forms are rendered for WhatsApp / email instead
 * of WooCommerce. Pages are written as folder/index.html so URLs stay the same
 * (/fix/adblue-countdown-scr-fault/). Writes sitemap.xml, robots.txt, 404.html,
 * .htaccess, nk-config.js (contact details, optional form service and payment links)
 * and redirect pages for the old nkcoding.co.uk addresses.
 */
import { mkdir, writeFile, copyFile, readFile, rm, stat } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const args = Object.fromEntries(process.argv.slice(2).reduce((a, v, i, all) => (v.startsWith('--') ? a.concat([[v.slice(2), all[i + 1]]]) : a), []));
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const BASE = (args.base || 'http://localhost:8099').replace(/\/$/, '');
const WP = args.wp;
const OUT = path.resolve(ROOT, args.out || 'static-site');
const SITE = (args.site || 'https://www.nkcoding.co.uk').replace(/\/$/, '');
if (!WP) { console.error('--wp /path/to/wordpress is required (to copy theme assets)'); process.exit(1); }

// Pages from the old static site → their new home (301 in .htaccess, plus a redirect page).
const OLD_PAGES = {
	'services.html': '/fix/',
	'brands.html': '/marques/',
	'common-issues.html': '/services/distress-diagnostics/',
	'areas-covered.html': '/areas-we-cover/',
	'about.html': '/equipment/',
	'booking.html': '/contact/',
	'home.html': '/',
};
// WordPress-only URLs that must never end up in the static site.
const SKIP = [/\/(cart|checkout|my-account|shop)\//, /\/product\//, /\/author\//, /\/wp-sitemap/, /\/(feed|wp-json)\//];

const H = { 'X-NK-Static': '1' };
const get = async (url) => {
	const r = await fetch(url, { headers: H, redirect: 'follow' });
	return { status: r.status, text: await r.text(), url: r.url };
};

// Crawl from the homepage, following internal links (query strings and fragments ignored).
async function crawl() {
	const seen = new Map();
	const queue = [BASE + '/'];
	while (queue.length) {
		const u = queue.shift();
		if (seen.has(u)) { continue; }
		const r = await get(u);
		seen.set(u, r);
		if (r.status !== 200) { continue; }
		for (const m of r.text.matchAll(/href=["']([^"'#?]+)/g)) {
			let next;
			try { next = new URL(m[1], u).href; } catch { continue; }
			if (!next.startsWith(BASE + '/') || /\/wp-(content|includes|admin|json)\/|\.(css|js|xml|png|jpe?g|svg|webp|woff2?|ico|php)$/.test(next) || SKIP.some((re) => re.test(next))) { continue; }
			if (!seen.has(next) && !queue.includes(next)) { queue.push(next); }
		}
	}
	return seen;
}

const prodUrl = (s) => s.split(BASE).join(SITE).split(BASE.replace(/\//g, '\\/')).join(SITE.replace(/\//g, '\\/'));

function transform(html) {
	// Absolute production URLs where search engines and social cards need them.
	html = html.replace(/<link rel=["']canonical["'][^>]*>|<meta property=["']og:[^>]*>|<meta name=["']twitter:[^>]*>|<script type=["']application\/ld\+json["'][^>]*>[\s\S]*?<\/script>/g, prodUrl);
	// Everything else: root-relative, so the folder works on any host and in local preview.
	html = html.split(BASE.replace(/\//g, '\\/') + '\\/').join('\\/').split(BASE + '/').join('/').split(BASE).join('/');
	// Leftover WordPress head links.
	html = html.replace(/<link rel=["'](https:\/\/api\.w\.org\/|EditURI|alternate)["'][^>]*>\s*/g, (m) => (/hreflang/.test(m) ? m : ''));
	return html;
}

function outFile(u) {
	const p = new URL(u).pathname;
	return path.join(OUT, p.endsWith('/') ? p + 'index.html' : p);
}

const assets = new Set();
function collect(html) {
	for (const m of html.matchAll(/(?:href|src)=["'](\/wp-(?:content|includes)\/[^"'?#\s]+)/g)) { assets.add(m[1]); }
	for (const m of html.matchAll(/srcset=["']([^"']+)["']/g)) {
		m[1].split(',').forEach((part) => { const p = part.trim().split(/\s+/)[0]; if (p.startsWith('/wp-')) { assets.add(p.split('?')[0]); } });
	}
	for (const m of html.matchAll(/url\((['"]?)(\/wp-(?:content|includes)\/[^)'"?#]+)/g)) { assets.add(m[2]); }
}

async function copyAsset(rel) {
	const src = path.join(WP, decodeURIComponent(rel));
	const dst = path.join(OUT, decodeURIComponent(rel));
	await mkdir(path.dirname(dst), { recursive: true });
	if (existsSync(src)) { await copyFile(src, dst); } else {
		const r = await fetch(BASE + rel);
		if (!r.ok) { console.warn('  missing asset', rel); return; }
		await writeFile(dst, Buffer.from(await r.arrayBuffer()));
	}
	if (rel.endsWith('.css')) {
		const css = await readFile(dst, 'utf8');
		for (const m of css.matchAll(/url\((['"]?)([^)'"]+)\1\)/g)) {
			if (/^(data:|https?:|#)/.test(m[2])) { continue; }
			const ref = path.posix.normalize(path.posix.join(path.posix.dirname(rel), m[2].split(/[?#]/)[0]));
			if (!assets.has(ref)) { assets.add(ref); await copyAsset(ref); }
		}
	}
}

function redirectPage(to) {
	const abs = SITE + to;
	return `<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><title>Moved</title><link rel="canonical" href="${abs}"><meta name="robots" content="noindex, follow"><meta http-equiv="refresh" content="0; url=${to}"></head><body><p>This page has moved to <a href="${to}">${abs}</a>.</p><script>location.replace(${JSON.stringify(to)} + location.hash)</script></body></html>\n`;
}

async function main() {
	await rm(OUT, { recursive: true, force: true });
	await mkdir(OUT, { recursive: true });
	const pages = await crawl();
	const list = [];
	const indexable = [];
	let settings = null;

	for (const [u, r] of pages) {
		if (r.status !== 200) { console.warn('  skip', r.status, u); continue; }
		list.push(u);
		const html = transform(r.text);
		collect(html);
		const f = outFile(u);
		await mkdir(path.dirname(f), { recursive: true });
		await writeFile(f, html);
		if (!/<meta name=["']robots["'][^>]*noindex/i.test(html)) { indexable.push(new URL(u).pathname); }
		if (!settings && /wa\.me\/(\d+)/.test(html)) { settings = html; }
	}
	console.log('pages', list.length);

	// 404 page: whatever WordPress serves for a missing URL.
	const nf = await fetch(BASE + '/nk-static-404-' + Date.now() + '/', { headers: H });
	const nfHtml = transform(await nf.text());
	collect(nfHtml);
	await writeFile(path.join(OUT, '404.html'), nfHtml);

	for (const a of [...assets]) { await copyAsset(a); }
	console.log('assets', assets.size);

	// Old static-site URLs.
	for (const [from, to] of Object.entries(OLD_PAGES)) { await writeFile(path.join(OUT, from), redirectPage(to)); }

	// Contact details for static.js, taken from the rendered pages (Settings → NK Coding).
	const wa = (settings && settings.match(/wa\.me\/(\d+)/) || [])[1] || '';
	const email = ((settings && settings.match(/mailto:([^"'?]+)/) || [])[1] || '').replace(/&#0*(\d+);/g, (m, n) => String.fromCharCode(+n));
	await writeFile(path.join(OUT, 'nk-config.js'), `/*
 * NKCoding site settings, edit and re-upload this file only.
 *
 * whatsapp      WhatsApp number in international format, digits only.
 * email         Where "Send by email" enquiries go.
 * formEndpoint  Optional. A form service URL (e.g. Formspree "https://formspree.io/f/xxxx"
 *               or Web3Forms "https://api.web3forms.com/submit"). When set, the email button
 *               sends the form straight to your inbox instead of opening the visitor's mail app.
 * formExtra     Optional extra fields the form service needs, e.g. { access_key: 'your-key' }.
 * payLinks      Optional payment links per service SKU, e.g. Stripe Payment Links:
 *               { 'NK-DSH': 'https://buy.stripe.com/xxxx' }. A "Pay online" button then
 *               appears on that service's booking panel. SKUs are listed in data/woocommerce-products.csv.
 */
window.NK_CONFIG = {
	whatsapp: '${wa}',
	email: '${email}',
	formEndpoint: '',
	formExtra: {},
	payLinks: {}
};
`);

	const today = new Date().toISOString().slice(0, 10);
	await writeFile(path.join(OUT, 'sitemap.xml'), `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${indexable.map((p) => `  <url><loc>${SITE}${p}</loc><lastmod>${today}</lastmod></url>`).join('\n')}\n</urlset>\n`);
	await writeFile(path.join(OUT, 'robots.txt'), `User-agent: *\nAllow: /\n\nSitemap: ${SITE}/sitemap.xml\n`);
	await writeFile(path.join(OUT, '.htaccess'), `# NKCoding static site (Apache). Safe to delete if your host ignores .htaccess.
ErrorDocument 404 /404.html
DirectoryIndex index.html

<IfModule mod_alias.c>
${Object.entries(OLD_PAGES).map(([f, t]) => `Redirect 301 /${f} ${t}`).join('\n')}
</IfModule>

# One address per page: the bare domain goes to www, and /index.html to /.
<IfModule mod_rewrite.c>
	RewriteEngine On
	RewriteCond %{HTTP_HOST} ^${new URL(SITE).hostname.replace(/^www\./, '').replace(/\./g, '\\.')}$ [NC]
	RewriteRule ^(.*)$ ${SITE}/$1 [R=301,L]
	RewriteCond %{THE_REQUEST} \\s/index\\.html[\\s?]
	RewriteRule ^index\\.html$ / [R=301,L]
</IfModule>

<IfModule mod_expires.c>
	ExpiresActive On
	ExpiresByType text/css "access plus 1 month"
	ExpiresByType application/javascript "access plus 1 month"
	ExpiresByType font/woff2 "access plus 1 year"
	ExpiresByType image/svg+xml "access plus 1 month"
	ExpiresByType text/html "access plus 0 seconds"
</IfModule>
`);

	// Check every internal link resolves to a file in the export.
	const broken = new Set();
	const files = list.map(outFile).concat(path.join(OUT, '404.html'));
	for (const f of files) {
		if (!existsSync(f)) { continue; }
		const html = await readFile(f, 'utf8');
		for (const m of html.matchAll(/href=["'](\/[^"'#?]*)/g)) {
			const p = m[1];
			const target = path.join(OUT, decodeURIComponent(p), p.endsWith('/') ? 'index.html' : '');
			const ok = existsSync(target) && (await stat(target)).isFile();
			if (!ok) { broken.add(p + '  ← ' + path.relative(OUT, f)); }
		}
	}
	if (broken.size) { console.warn('BROKEN LINKS\n  ' + [...broken].join('\n  ')); } else { console.log('links ok'); }
	console.log('written to', path.relative(ROOT, OUT));
}

main().catch((e) => { console.error(e); process.exit(1); });
