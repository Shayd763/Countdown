// Builds CSV exports from the plugin's seed.json:
//   data/woocommerce-products.csv  — WooCommerce » Products » Import (native importer format)
//   data/services-directory.csv    — human-readable list of every fix / service for review
//   data/directory-taxonomies.csv  — every filter term (category, problem, marque, system, audience, area) with its URL
//   data/directory.json            — the normalised directory data model (terms + services + product setup)
// Usage: node tools/build-data.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const seed = JSON.parse(readFileSync(join(root, 'wp-content/plugins/nkcoding-core/data/seed.json'), 'utf8'));
const esc = (v) => { const s = v === undefined || v === null ? '' : String(v); return /[",\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
const csv = (rows) => rows.map((r) => r.map(esc).join(',')).join('\n') + '\n';

const head = ['ID', 'Type', 'SKU', 'Name', 'Published', 'Visibility in catalog', 'Short description', 'Tax status', 'Virtual', 'Sold individually', 'Regular price', 'Parent', 'Attribute 1 name', 'Attribute 1 value(s)', 'Attribute 1 visible', 'Attribute 1 global', 'Meta: _nk_trade_price', 'Meta: _nk_intake'];
const rows = [head];
for (const s of seed.services) {
  const p = s.product;
  if (!p) continue;
  if (p.variations) {
    rows.push(['', 'variable', p.sku, p.name, 1, 'hidden', s.summary, 'taxable', 1, 0, '', '', p.attribute, p.variations.map((v) => v.option).join(', '), 1, 0, '', 'yes']);
    p.variations.forEach((v, i) => rows.push(['', 'variation', `${p.sku}-${i + 1}`, `${p.name} - ${v.option}`, 1, 'visible', '', 'taxable', 1, 0, v.price, p.sku, p.attribute, v.option, '', 0, v.trade_price ?? '', '']));
  } else {
    rows.push(['', 'simple', p.sku, p.name, 1, 'hidden', s.summary, 'taxable', 1, 0, p.price, '', '', '', '', '', p.trade_price ?? '', 'yes']);
  }
}
writeFileSync(join(root, 'data/woocommerce-products.csv'), csv(rows));

const cat = Object.fromEntries(seed.categories.map((c) => [c.slug, c.name]));
const sym = Object.fromEntries(seed.symptoms.map((c) => [c.slug, c.name]));
const flat = (list) => { const o = {}; (list || []).forEach((m) => { o[m.slug] = m.name; (m.children || []).forEach((c) => { o[c.slug] = c.name; }); }); return o; };
const mq = flat(seed.marques);
const sys = flat(seed.systems);
const REQ = { coding: 'Straightforward coding', hardware: 'Depends on fitted hardware', firmware: 'Depends on firmware / certificates', online: 'Manufacturer online access', diagnosis: 'Diagnosis first' };
const price = (p) => (p ? (p.variations ? Math.min(...p.variations.map((v) => v.price)) : p.price) : '');
const tprice = (p) => (p ? (p.variations ? Math.min(...p.variations.map((v) => v.trade_price ?? v.price)) : p.trade_price ?? '') : '');
const dir = [['Order', 'URL', 'Short name', 'H1', 'SEO title', 'Category', 'Problems / features', 'Marques / chassis', 'Head units / systems', 'Audience', 'Job type', 'Booking type', 'Product type', 'Variation attribute', 'Variations', 'From £ (retail)', 'From £ (trade)', 'SKU', 'Caveats']];
seed.services.forEach((s, i) => {
  const p = s.product || {};
  dir.push([i + 1, `/fix/${s.slug}/`, s.short, s.headline, s.seo_title, s.categories.map((c) => cat[c]).join('; '), s.symptoms.map((c) => sym[c]).join('; '), s.marques.map((c) => mq[c]).join('; '), (s.systems || []).map((c) => sys[c]).join('; '), s.audiences.join('; '), (s.requires || []).map((r) => REQ[r]).join('; '), s.booking, p.variations ? 'variable' : 'simple', p.attribute || '', (p.variations || []).map((v) => `${v.option} £${v.price}`).join(' | '), price(s.product), tprice(s.product), p.sku, (s.caveats || []).join(' | ')]);
});
const unknown = [];
for (const s of seed.services) {
  for (const [k, map] of [['categories', cat], ['symptoms', sym], ['marques', mq], ['systems', sys]]) (s[k] || []).forEach((t) => { if (!map[t]) unknown.push(`${s.slug}: ${k}/${t}`); });
  (s.requires || []).forEach((r) => { if (!REQ[r]) unknown.push(`${s.slug}: requires/${r}`); });
}
if (unknown.length) { console.error('Unknown references:\n' + unknown.join('\n')); process.exit(1); }

// Every filter term with its URL.
const taxRows = [['Taxonomy', 'Filter', 'Slug', 'Name', 'Parent', 'Kind', 'URL', 'Services']];
const count = (k, slug) => seed.services.filter((s) => (s[k] || []).includes(slug)).length;
const addTax = (tax, filter, base, list, key) => (list || []).forEach((t) => {
  taxRows.push([tax, filter, t.slug, t.name, '', t.kind || '', `/${base}/${t.slug}/`, key ? count(key, t.slug) : '']);
  (t.children || []).forEach((c) => taxRows.push([tax, filter, c.slug, c.name, t.slug, '', `/${base}/${t.slug}/${c.slug}/`, key ? count(key, c.slug) : '']));
});
addTax('nk_category', 'Category', 'services', seed.categories, 'categories');
addTax('nk_symptom', 'Problem / feature', 'symptom', seed.symptoms, 'symptoms');
addTax('nk_marque', 'Marque / chassis', 'marque', seed.marques, 'marques');
addTax('nk_system', 'Head unit / system', 'system', seed.systems, 'systems');
addTax('nk_audience', 'Audience', 'for', seed.audiences, 'audiences');
addTax('nk_area', 'Area', 'areas', seed.areas, null);
writeFileSync(join(root, 'data/directory-taxonomies.csv'), csv(taxRows));

// Normalised data model.
const term = (t) => ({ slug: t.slug, name: t.name, ...(t.kind ? { kind: t.kind } : {}), description: t.description, ...(t.children ? { children: t.children.map(term) } : {}) });
const model = {
  _about: 'NK Coding directory data model, generated from wp-content/plugins/nkcoding-core/data/seed.json by tools/build-data.mjs. Edit seed.json, not this file.',
  job_types: REQ,
  booking_types: { fixed: 'Fixed price, paid online', deposit: 'Diagnostic / assessment deposit, deducted from the final bill', quote: 'Free compatibility check, then a deposit' },
  taxonomies: {
    nk_category: { label: 'Category', url: '/services/{slug}/', terms: seed.categories.map(term) },
    nk_symptom: { label: 'Problem / feature', url: '/symptom/{slug}/', terms: seed.symptoms.map(term) },
    nk_marque: { label: 'Marque / chassis', url: '/marque/{parent}/{slug}/', terms: seed.marques.map(term) },
    nk_system: { label: 'Head unit / system', url: '/system/{parent}/{slug}/', terms: seed.systems.map(term) },
    nk_audience: { label: 'Audience', url: '/for/{slug}/ (noindex)', terms: seed.audiences.map(term) },
    nk_area: { label: 'Area', url: '/areas/{parent}/{slug}/', terms: seed.areas.map(term) },
  },
  services: seed.services.map((s, i) => ({
    order: i + 1, url: `/fix/${s.slug}/`, slug: s.slug, short: s.short, h1: s.headline, summary: s.summary,
    categories: s.categories, problems: s.symptoms, marques: s.marques, systems: s.systems, audiences: s.audiences,
    job_type: s.requires, booking: s.booking, turnaround: s.turnaround, mode: s.mode,
    caveats: s.caveats, faq_count: (s.faqs || []).length,
    product: s.product ? { sku: s.product.sku, name: s.product.name, type: s.product.variations ? 'variable' : 'simple', virtual: true, catalog_visibility: 'hidden', intake: ['nk_reg', 'nk_vin', 'nk_symptom', 'nk_postcode', 'nk_location', 'nk_date'], ...(s.product.variations ? { attribute: s.product.attribute, variations: s.product.variations } : { price: s.product.price, trade_price: s.product.trade_price }) } : null,
  })),
};
writeFileSync(join(root, 'data/directory.json'), JSON.stringify(model, null, 2) + '\n');
writeFileSync(join(root, 'data/services-directory.csv'), csv(dir));
console.log(`products: ${rows.length - 1} rows, services: ${dir.length - 1}, terms: ${taxRows.length - 1}`);
for (const s of [...seed.services, ...seed.pages]) if ((s.meta_description || '').length > 158) console.log('long meta', s.meta_description.length, s.slug);
