# NKCoding static site: upload to Fasthosts with FileZilla

The `static-site/` folder is the whole website as plain HTML. It needs no WordPress, PHP or database, so it uploads exactly like your current site. (`dist/nkcoding-static-site.zip` holds the same files.)

## 1. Back up the current site

1. Open FileZilla and connect to Fasthosts (host, username and password are under *Web Hosting → FTP* in the Fasthosts control panel).
2. In the right-hand (server) panel, open the web root, usually `htdocs` or `public_html`: the folder that contains your current `index.html`.
3. Select everything in it and drag it to a backup folder on your computer.

## 2. Upload the new site

1. In the left-hand (local) panel, open the `static-site` folder.
2. Select **everything inside it** (not the folder itself), including the hidden `.htaccess` file. If you can't see it: *Server → Force showing hidden files*.
3. Drag it into the web root on the right. Choose **Overwrite** when asked.
4. Delete `assets/style.css` and the `assets` folder from the old site if nothing else uses them. The old `.html` pages are replaced with redirects, so leave those.

Check the site at https://www.nkcoding.co.uk/ (refresh with Ctrl+F5).

## 3. What changed for visitors

| Old page | Now goes to |
|---|---|
| `services.html` | `/fix/` (find a fix: all services, filterable) |
| `brands.html` | `/marques/` (brands and factory software) |
| `common-issues.html` | `/services/distress-diagnostics/` |
| `areas-covered.html` | `/areas-we-cover/` |
| `about.html` | `/equipment/` (factory software and equipment) |
| `booking.html` | `/contact/` |

Old addresses redirect permanently (`.htaccess`, plus a redirect page at each old address), so Google links and bookmarks keep working.

## 4. How bookings and enquiries arrive

- **Book on WhatsApp:** opens WhatsApp with the service, option, reg, postcode and notes filled in. The customer presses send.
- **Book / send by email:** opens the customer's email app with everything filled in, addressed to you.

Optional upgrades, both done by editing **`nk-config.js`** (in the web root) and re-uploading that one file:

- **Forms straight to your inbox** (no email app needed on the customer's side): create a free form at [Formspree](https://formspree.io) or [Web3Forms](https://web3forms.com) and paste its URL into `formEndpoint`. Web3Forms also needs `formExtra: { access_key: 'your-key' }`.
- **Take payment online:** create a Stripe Payment Link per service and add it to `payLinks` by SKU, e.g. `'NK-DSH': 'https://buy.stripe.com/…'`. A "Pay online" button then appears on that service's booking panel. SKUs are in `data/woocommerce-products.csv`.

## 5. Changing content

Prices, copy, brands and software all live in `wp-content/plugins/nkcoding-core/data/seed.json`. The static pages are generated from it:

1. Edit `seed.json` (or ask Claude to).
2. Regenerate: run a local copy of the WordPress site with the plugin, theme and `tools/static/nk-static-mode.php` (as a must-use plugin), import with `wp nk seed --update`, then
   `node tools/export-static.mjs --base http://localhost:8080 --wp /path/to/wordpress`
3. Upload the changed files.

A one-word change (a phone number, a price) can also be made directly in the HTML files with any text editor. Use find-in-files, because the same text appears on several pages.

## 6. Moving to WordPress later

Nothing is lost. The WordPress theme, plugin and WooCommerce booking setup are in `wp-content/` and `dist/`, built from the same content; see `README.md`. On WordPress hosting, install them and run the importer. The page addresses are identical, so search rankings carry over.
