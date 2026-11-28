# Skiff Computers — WordPress Website

**Organization:** Skiff Computers (SKIFF Technologies)
**Website:** skiffcomputers.com
**Language:** English

---

## Project Overview

WooCommerce storefront for Skiff Computers, a computer/electronics retailer in Chattogram, Bangladesh.
Inventory and orders are kept in sync with the in-store POS system through a custom in-house plugin,
`skifftech-pos-sync-for-woocommerce`.

**Theme migration (Nov 2026):** the site is moving from Woodmart (`woodmart` + `woodmart-child`) to
**Storefront + the `skiff` child theme**. `skiff` was forked from the Yourah theme
(`C:\laragon\www\yourah`, `storefront-child`) and restyled to the redesign in
`designs/skiff-redesign/` (index / category / product). Its admin tools and the 11.11 campaign were
ported into `skiff`, and `woodmart-child` has been removed from the repo (it is in git history before
commit `753307a` if anything needs to be looked up). See "Switching to the skiff theme" below.

---

## Stack

| Layer              | Tool                                                        |
| ------------------ | ------------------------------------------------------------ |
| CMS                | WordPress                                                     |
| E-commerce         | WooCommerce (classic `[woocommerce_cart]` / `[woocommerce_checkout]` pages) |
| Theme              | Storefront (parent, free) + `skiff` (custom child theme)      |
| Legacy theme       | Woodmart + `woodmart-child` — removed from the repo; still live until the switch |
| Forms              | Contact Form 7 (+ Contact Form CFDB7 for submission storage)  |
| Email Delivery     | WP Mail SMTP                                                  |
| Newsletter         | Mailchimp for WP (form shown in the footer strip)             |
| SEO                | Yoast SEO (`wordpress-seo`)                                   |
| Caching            | WP Super Cache                                                |
| Custom Plugin      | `skifftech-pos-sync-for-woocommerce` (POS ↔ WooCommerce sync) |
| Build              | None — plain PHP / CSS / vanilla JS (no Sass, no npm)        |
| Local Dev          | Laragon                                                       |

---

## Project Structure (`skiff` theme)

```
wp-content/themes/skiff/
├── style.css              Theme header, :root tokens, all CSS (Yourah base + "SKIFF DESIGN LAYER" + 11.11 section)
├── functions.php          Requires for /inc modules + all enqueues (storefront_child_enqueue_styles)
├── header.php / footer.php  Site chrome (replaces Storefront's)
├── assets/images/         logo.png, logo-dark.png, icon.svg, hero/ (default slider banners)
├── assets/js/             One vanilla-JS file per feature (home, shop, single-product, cart, checkout, …)
├── inc/                   One PHP module per feature (header, home, product-card, shop-archive, single-product,
│                          cart, checkout, delivery, account, auth, emails, contact, live-search, …)
├── inc/admin-tools/       Ported from woodmart-child: stock/price CSV update, CSV import, missing products,
│                          price mismatches, products without image
├── inc/offer-1111/        11.11 Mega Sale campaign (ported from woodmart-child)
├── page-templates/        template-offer-1111.php (path kept so existing pages keep their template)
├── template-pages/        Homepage, contact, auth, legal page templates
├── template-parts/        home/, header/, footer/, product/card.php, shop/, single-product/, cart/, checkout/, account/
└── woocommerce/           Template overrides (archive, single product, cart, checkout, my account, emails)
```

---

## Key Conventions (`skiff` theme — same rules as the Yourah theme)

- **One feature = one module** in `inc/<feature>.php`, required from `functions.php` with a short docblock.
- **Prefixes:** PHP `skiff_`, CSS classes `sk-` (BEM-ish: `sk-card__title`, `sk-card--out`), JS globals `skiff…`,
  text domain `skiff`. Bootstrap functions keep `storefront_child_`.
- **CSS:** use the `:root` tokens (`--red`, `--red-dark`, `--red-tint`, `--charcoal`, `--cream`, `--border`,
  `--font-ui`, `--font-display`, …) — no hard-coded colours in new rules. **One rule per selector:** to
  change a component, edit its existing rule (search `style.css` for the selector) instead of adding an
  override further down. New components go in the "SKIFF DESIGN LAYER" section at the end of
  `style.css`. Mobile breakpoint: 820px.
- **Button rule:** red = purchase actions (Buy Now, search); black / outline = everything else.
- **Icons:** Material Symbols via `skiff_icon( 'name' )`. A new icon name must be added to
  `SKIFF_ICON_NAMES` in `inc/fonts.php` or it renders as text.
- **Fonts:** Inter (body/UI) + Space Grotesk (headings), Google Fonts.
- **WooCommerce:** prefer hooks/filters; overrides copied with their `@version` header. Cart and Checkout must be
  the classic shortcode pages (the theme's templates don't style the Blocks versions).
- **Security:** escape output, sanitize input, nonces on AJAX, `ABSPATH` guard in every PHP file.
- Do NOT edit WordPress core, Storefront, Woodmart or third-party plugins.
- Stock/price CSV imports (`skiff-product-stock*.csv`) are runtime business data — not committed.

### Where the content comes from (Customizer)

- **Skiff Header & Footer:** announcement bar (empty = hidden), Offers / PC Builder links, newsletter
  (Mailchimp for WP form ID), footer text, social links.
- **Skiff Homepage:** H1, hero slides (1600×550; empty = theme banners), side banners, Featured Products tabs.
- **Skiff Contact:** phone, WhatsApp, email, address, hours. **Skiff Delivery:** Inside / Outside Chattogram fees.
- **WooCommerce → Shop Filters:** which product attributes (Products → Attributes) appear as sidebar
  filters on listings, their order and which start expanded. A block only shows when the listing's
  products have values for it (`inc/shop-attribute-filters.php`; URLs `?filter_brand=hp,dell`).
  Laptop attributes (Processor Type/Model, Generation, RAM, Storage) are seeded by
  `wp eval-file scripts/create-laptop-attributes.php` (safe to re-run).
- Product key features = the bullet list in the product's short description. Product edit screen has a
  **Warranty** field. Brand comes from WooCommerce Brands (`product_brand`) or a `Brand` attribute.

---

## Switching to the skiff theme (checklist)

1. Appearance → Themes → activate **Skiff** (Storefront must be installed — it is in `wp-content/themes/storefront`).
2. Settings → Reading → a static front page. The theme's `front-page.php` always renders the Skiff Homepage
   for it (the page's own template/content — e.g. old Elementor content — is ignored).
3. Cart / Checkout pages → content `[woocommerce_cart]` / `[woocommerce_checkout]` (not blocks).
4. Contact page → template "Skiff Contact Page". Login / Register pages are created on first admin load.
5. Customizer: logo (or keep the theme's), hero slides, contact details, newsletter form ID, Offers link.
6. Appearance → Menus: assign **Primary** (category bar, keep ≤ ~12 items), **Footer Shop**, **Footer Help**.
7. Shipping zones: "Inside Chattogram" (BD-10) and the rest of Bangladesh; keep fees in step with Skiff Delivery.
8. Re-save permalinks; clear WP Super Cache. Check the 11.11 page still uses its template.
9. Remove Elementor/Woodmart shortcodes left in page content (old homepage content is not shown by the new template).

## Pages

| Page | Template | Status |
| ---- | -------- | ------ |
| 11.11 Mega Sale (`/11-11`) | `page-templates/template-offer-1111.php` ("11.11 Offer") — logic in `inc/offer-1111/offer-1111.php`, CSV/WP-CLI helper in `inc/offer-1111/offer-1111-import.php`, settings under WooCommerce → 11.11 Campaign, CSS at the end of `style.css` | Built, campaign 11 Nov – 11 Dec 2026 (ported to `skiff`) |
| Homepage | `template-pages/template-home.php` ("Skiff Homepage") — hero + side banners, trust strip, Featured Categories, Featured Products tabs | Built (`skiff`) |
| Shop / category / search | `woocommerce/archive-product.php` + `template-parts/shop/*` — subcategory chips under the title; filters: category, availability (in stock / on sale), price, product attributes (WooCommerce → Shop Filters) | Built (`skiff`) |
| Product page | `woocommerce/content-single-product.php` + `template-parts/single-product/*` | Built (`skiff`) |
| Cart / Checkout / Account / Emails | From the Yourah theme, re-branded (no Skiff designs yet) | Phase 2: design review |
| Privacy Policy (`/privacy-policy`), Terms & Conditions (`/terms-and-conditions`), Return & Refund Policy (`/returns-refunds`), Shipping & Delivery Policy (`/shipping-policy`) | `template-pages/template-legal.php` ("Skiff Legal Page") — text created by `scripts/create-legal-pages.php [privacy terms returns shipping]` (also sets the WP privacy page, WooCommerce terms page and Customizer returns page; overwrites the pages it touches, so don't re-run for a page after editing it in the block editor) | Built (`skiff`) |

_(Add pages here as they are built)_

---

## Design System

Redesign reference: `designs/skiff-redesign/` (README has the tokens). Brand: red `#c4252b`, black `#111`,
light greys; logo in `wp-content/themes/skiff/assets/images/`. The older Woodmart tokens are in
[`docs/DESIGN-SYSTEM.md`](docs/DESIGN-SYSTEM.md).

---

## Out of Scope

- No direct edits to WordPress core files
- No edits to the Woodmart parent theme or any third-party plugin files
- No inline styles — CSS goes in the theme's `style.css`
