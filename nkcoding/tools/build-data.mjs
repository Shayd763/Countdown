// Builds CSV exports from the plugin's seed.json:
//   data/woocommerce-products.csv  — WooCommerce » Products » Import (native importer format)
//   data/services-directory.csv    — human-readable list of every fix / service for review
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
const mq = {};
seed.marques.forEach((m) => { mq[m.slug] = m.name; (m.children || []).forEach((c) => { mq[c.slug] = c.name; }); });
const price = (p) => (p ? (p.variations ? Math.min(...p.variations.map((v) => v.price)) : p.price) : '');
const tprice = (p) => (p ? (p.variations ? Math.min(...p.variations.map((v) => v.trade_price ?? v.price)) : p.trade_price ?? '') : '');
const dir = [['URL', 'Short name', 'H1', 'SEO title', 'Category', 'Symptoms', 'Marques / chassis', 'Audience', 'Booking type', 'From £ (retail)', 'From £ (trade)', 'SKU', 'Caveats']];
for (const s of seed.services) {
  dir.push([`/fix/${s.slug}/`, s.short, s.headline, s.seo_title, s.categories.map((c) => cat[c]).join('; '), s.symptoms.map((c) => sym[c]).join('; '), s.marques.map((c) => mq[c]).join('; '), s.audiences.join('; '), s.booking, price(s.product), tprice(s.product), s.product?.sku, (s.caveats || []).join(' | ')]);
}
writeFileSync(join(root, 'data/services-directory.csv'), csv(dir));
console.log(`products: ${rows.length - 1} rows, services: ${dir.length - 1}`);
for (const s of seed.services) if ((s.meta_description || '').length > 160) console.log('long meta', s.meta_description.length, s.slug);
