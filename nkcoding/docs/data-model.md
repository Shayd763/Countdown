# NK Coding directory: data model & WooCommerce setup

This is the reference for how the directory is structured. The single source of truth is
[`wp-content/plugins/nkcoding-core/data/seed.json`](../wp-content/plugins/nkcoding-core/data/seed.json).
`node tools/build-data.mjs` generates these review files from it:

| File | What it is |
|---|---|
| [`data/directory.json`](../data/directory.json) | The normalised model: job types, booking types, every taxonomy with its terms, and every service with its product setup |
| [`data/services-directory.csv`](../data/services-directory.csv) | One row per problem/service page: URL, H1, category, problems, marques, head units/systems, audience, job type, booking type, variations, retail & trade "from" prices, caveats |
| [`data/directory-taxonomies.csv`](../data/directory-taxonomies.csv) | Every filter term with its URL and the number of services tagged |
| [`data/woocommerce-products.csv`](../data/woocommerce-products.csv) | WooCommerce native importer format (simple, variable and variation rows, trade price meta) |

The build script also fails if a service references a term that doesn't exist, and warns about meta descriptions over 158 characters.

## Positioning in the data

1. **Niche coding unlocks lead.** The `Coding unlocks & retrofits` category is listed first. Unlock problems (`kind: feature`) come before faults. Services are imported in seed order, which sets `menu_order`, so unlocks sort first in the directory, category pages and the home page's "01 — Coding unlocks" list.
2. **Distress diagnostics capture local demand, and trade services upsell.** These follow the unlocks.
3. **Every service states its job type** (`requires`). This is how the site separates simple coding from jobs that depend on hardware, firmware or certificates, manufacturer access, or a repair first. Customers see it in four places:
   - the directory card tag
   - the service hero ledger
   - a "What this job depends on" panel above the caveats
   - the home-page unlock list

## Entities

### Service (`nk_service` post type, `/fix/{slug}/`)

| seed.json key | Stored as | Shown as |
|---|---|---|
| `title` | post title | `<title>` fallback, schema name |
| `headline` | `_nk_headline` | Symptom-led **H1** |
| `short` | `_nk_short` | Card title, breadcrumbs, menus |
| `summary` | `_nk_summary` + excerpt | Lede and card text |
| `triggers` | `_nk_triggers` (list) | "01 — Causes": why it happens, or what the feature changes |
| `resolution` | `_nk_resolution` (list) | "02 — Method": how it's delivered |
| `caveats` | `_nk_caveats` (list) | "03 — Compatibility": when it isn't possible or needs extra hardware/work |
| `requires` | `_nk_requires` (list) | Job type (see below) |
| `prep` | `_nk_prep` (list) | "Have this ready" |
| `faqs` | `_nk_faqs` (`[{q,a}]`) | FAQ accordion + **FAQPage** schema |
| `body` | post content (blocks) | Extra explainer copy |
| `booking` | `_nk_booking` | `fixed` / `deposit` / `quote`: button text, badge, deposit wording |
| `turnaround`, `mode` | `_nk_turnaround`, `_nk_mode` | Hero ledger |
| `seo_title`, `meta_description` | `_nk_seo_title`, `_nk_meta_desc` | Used when no SEO plugin is active |
| `categories` · `symptoms` · `marques` · `systems` · `audiences` · `areas` | taxonomy terms | Directory filters, hub pages, cross-links, schema |
| `product` | linked WooCommerce product (`_nk_product_id`) | Booking card, **Service + Offer / AggregateOffer** schema |

### Job types (`requires`)

| Key | Label on site | Meaning |
|---|---|---|
| `coding` | Straightforward coding | Coding, adaptation or reset on hardware already fitted. One visit. |
| `hardware` | Depends on fitted hardware | Needs the right head unit, display, USB/authentication port, module or sensor. |
| `firmware` | Depends on firmware / certificates | May need a software update, a FEC / FSC / SFD certificate or a manufacturer release. Locked builds may be impossible. |
| `online` | Manufacturer online access | Done through the manufacturer's online system (DSH portals, GeKo, SCN). |
| `diagnosis` | Diagnosis first | The fault must be found and repaired before any reset or adaptation. |

The card shows the most significant one (anything other than `coding` wins). The service page lists them all.

### Taxonomies (the directory filters)

| Taxonomy | Filter label | URL | Notes |
|---|---|---|---|
| `nk_category` | Category (chips) | `/services/{slug}/` | Coding unlocks & retrofits · Distress diagnostics · Resets, adaptations & service history |
| `nk_symptom` | Problem, feature or warning | `/symptom/{slug}/` | Term meta `nk_kind` = `feature` (niche problem / unlock) or `fault` (warning light) |
| `nk_marque` | Marque / chassis | `/marque/{marque}/{chassis}/` | 12 marque groups, 22 chassis/platforms. Term meta `nk_software` = factory software (`·`-separated), shown on marque pages, `[nk_software]` and in schema |
| `nk_system` | Head unit / system | `/system/{group}/{system}/` | *Head units & infotainment* (MIB2/2.5, MIB3, NTG5/5.5, MBUX, NBT EVO, MGU, SYNC 3, InControl Touch Pro, Pivi Pro, Sensus) and *Vehicle systems* (SCR, DPF, EPB, air suspension, cluster, telematics…) |
| `nk_audience` | I am a… | `/for/{slug}/` (noindex) | Car owners · Independent garages |
| `nk_area` | — (pages, not a filter) | `/areas/{area}/{town}/` | North Kent → Gravesend, Dartford, Medway; London → Bexley, Bromley, Greenwich & Lewisham; Essex; Sussex |

Selecting a parent term (e.g. *VW Group*, *Head units*) also matches services tagged with any of its children.

## WooCommerce product setup

All products are **virtual**, have catalog visibility **hidden** (they are reached through the service page; product URLs 301 there), and carry the intake fields:

- registration
- VIN
- symptom or fault code
- postcode, with a coverage hint
- mobile / workshop / at-garage
- preferred date

Trade prices live in `_nk_trade_price` on the product or variation and apply automatically to users with the **Trade garage** role.

| Booking type | Use for | Product |
|---|---|---|
| `fixed` | Coding unlocks, DSH entries, resets, set diagnostic or trade slots | Simple, or variable by head unit / marque / package / mobile vs workshop |
| `deposit` | Variable diagnostic jobs (AdBlue, DPF, SOS, air suspension) | Simple deposit, deducted from the final bill |
| `quote` | Compatibility-first jobs (module adaptation, import conversion) | Simple assessment deposit |

### Current services (placeholder prices: review before launch)

| # | Service | Lead category | Job type | Booking | SKU | Product |
|---|---|---|---|---|---|---|
| 1 | [`full-screen-carplay-android-auto`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Hardware, Firmware | fixed | `NK-CARPLAY-FULL` | Variable · Head unit: BMW / MINI — NBT EVO (ID5 / ID6) £99; Mercedes-Benz — NTG5.5 £129; VW / Audi / SEAT / Skoda — MIB2.5 / MIB3 £119 |
| 2 | [`apple-carplay-android-auto-activation`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Hardware, Firmware | fixed | `NK-CARPLAY` | Variable · Head unit: VW / Audi / SEAT / Skoda — MIB2 / MIB2.5 £149; VW / Audi / SEAT / Skoda — MIB3 £169; Mercedes-Benz — NTG5 / NTG5.5 £199; Ford — SYNC 3 £129 |
| 3 | [`performance-menus-cluster-coding`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Coding, Hardware | fixed | `NK-CODE-PERF` | Variable · Marque: Mercedes-Benz (NTG5.5 / MBUX) £99; VW / Audi / SEAT / Skoda (Virtual Cockpit / MIB) £79; BMW / MINI (G-series) £99 |
| 4 | [`digital-service-history-update`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Online | fixed | `NK-DSH` | Variable · Manufacturer record: Mercedes-Benz Digital Service Booklet £75; Land Rover / Jaguar Online Service History £75; BMW / MINI service history £75; Ford Digital Service Record £75; VW / Audi / SEAT / Skoda digital service schedule £75 |
| 5 | [`air-suspension-calibration`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Coding, Diagnosis | deposit | `NK-AIRSUS` | Simple · £75 (trade £60) |
| 6 | [`import-region-conversion`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Hardware, Firmware | quote | `NK-IMPORT-ASSESS` | Simple · £90 (trade £75) |
| 7 | [`comfort-convenience-coding`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Coding | fixed | `NK-CODE-COMFORT` | Variable · Package: Single option (e.g. Start/Stop memory) £60; Up to 3 options £90; Up to 6 options £130 |
| 8 | [`video-in-motion-passenger-screens`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Coding, Hardware | fixed | `NK-CODE-VIM` | Simple · £79 (trade £60) |
| 9 | [`retrofit-coding`](../wp-content/plugins/nkcoding-core/data/seed.json) | Coding unlocks & retrofits | Hardware | fixed | `NK-CODE-RETROFIT` | Simple · £75 (trade £60) |
| 10 | [`adblue-countdown-scr-fault`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Diagnosis | deposit | `NK-DIAG-ADBLUE` | Simple · £75 (trade £60) |
| 11 | [`sos-emergency-call-system-fault`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Diagnosis | deposit | `NK-DIAG-SOS` | Simple · £75 (trade £60) |
| 12 | [`dpf-warning-light-regeneration`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Diagnosis | deposit | `NK-DIAG-DPF` | Simple · £85 (trade £65) |
| 13 | [`electronic-parking-brake-service-mode`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-EPB` | Simple · £45 (trade £35) |
| 14 | [`battery-registration-coding`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-BATT-REG` | Simple · £45 (trade £30) |
| 15 | [`replacement-used-module-adaptation`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Hardware, Online | quote | `NK-MODULE-ASSESS` | Simple · £90 (trade £75) |
| 16 | [`warning-light-full-diagnostic`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Diagnosis | deposit | `NK-DIAG-FULL` | Variable · Where: Mobile — North Kent (Gravesend, Dartford, Medway) £65; Mobile — London, Essex or Sussex £85; Workshop — at our base or your garage £55 |
| 17 | [`pre-purchase-diagnostic-scan`](../wp-content/plugins/nkcoding-core/data/seed.json) | Distress diagnostics | Diagnosis | fixed | `NK-PREPURCHASE` | Simple · £120 (trade £100) |
| 18 | [`trade-garage-coding-support`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-TRADE-SUPPORT` | Variable · Booking: Single coding / adaptation job £60; Half day on site (up to 4 hours) £260; Full day on site (up to 8 hours) £480 |
| 19 | [`nox-sensor-adblue-doser-adaptation`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-ADAPT-SCR` | Simple · £60 (trade £45) |
| 20 | [`dpf-replacement-pressure-sensor-reset`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-RESET-DPF` | Simple · £50 (trade £38) |
| 21 | [`injector-coding`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-INJ-CODE` | Simple · £60 (trade £45) |
| 22 | [`post-repair-adaptations`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-ADAPT-POST` | Simple · £45 (trade £35) |
| 23 | [`service-light-reset`](../wp-content/plugins/nkcoding-core/data/seed.json) | Resets, adaptations & service history | Coding | fixed | `NK-SVC-RESET` | Simple · £30 (trade £20) |

## Implementation steps

1. **Install** WordPress, WooCommerce, then the `nkcoding` theme and `nkcoding-core` plugin from `dist/` (see the README).
2. **Review the data** in `data/services-directory.csv`: prices, trade prices, marques, and the head units you're confident on. Edit `seed.json` to match, then run `node tools/build-data.mjs`.
3. **Import:** *Tools → NK Coding setup → Import starter content*, or `wp nk seed`.
4. **Re-import after editing seed.json:** `wp nk seed --update`. This rewrites service copy and job types, refreshes term names, descriptions, order and kind, and **syncs products**:
   - names, prices and trade prices are updated
   - variations are added and updated
   - removed variations are set to private, so order history stays intact
   - a product that changes between simple and variable is archived with a `-old-ID` SKU and recreated
5. **Retire a service** by moving it to `"retired": { "old-slug": "new-slug" }` in seed.json. On import it is unpublished and its URL 301s to the replacement. `instrument-cluster-coding` and `drive-mode-performance-display-coding` were merged into `performance-menus-cluster-coding` this way.
6. **Menus are only created once.** If the site was imported before this change, rename *Coding & retrofits* to *Coding unlocks* and move it first in *Appearance → Menus*, or delete the *Main menu* and re-import.
7. **Add a new unlock in wp-admin:**
   1. Create a virtual, hidden WooCommerce product. Use a variable product if the price differs by head unit or marque.
   2. Create the fix/service page and fill the "Problem page content" box.
   3. Tick its job types.
   4. Tag its category, problem, marques and head units.
   5. Put the product ID in the service.
