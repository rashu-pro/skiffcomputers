# Skiff Computers — redesign reference pages

Static HTML mockups of the new design. Use them as the visual reference when you rebuild the
storefront in the `woodmart-child` theme. They're not production templates.

| File | Page | WooCommerce equivalent |
| --- | --- | --- |
| `index.html` | Homepage | Front page (Elementor / Woodmart builder) |
| `category.html` | Category listing (Mouse) | `archive-product.php` / shop archive |
| `product.html` | Single product (Ugreen CM841) | `single-product.php` |
| `assets/` | Logo + 3 hero slider banners | Media library uploads |

Open any file directly in a browser. Small vanilla JS powers the hero slider, the featured-product
tabs, the product gallery thumbnails, the quantity stepper and the product detail tabs.

## Design tokens

| Token | Value | Use |
| --- | --- | --- |
| Brand red | `#c4252b` | Prices, Buy Now / Add to cart, search button, active slider dot, hover underline |
| Red dark | `#a01d22` | Red text on light-red tint (Buy Now label, small labels) |
| Red tint | `#fdecec` | Product-card Buy Now background, promo banner |
| Black | `#111111` | Header cart, footer, selected tabs, secondary buttons |
| Text | `#111111` / `#3d3d3d` / `#5c5c5c` | Headings / body / muted |
| Page bg | `#f4f4f5` | Body background, category bar |
| Card | `#ffffff`, border `#e5e5e5`, radius 12px | Product + category cards |
| Fonts | Space Grotesk (headings), Inter (body) | Google Fonts |

Button rule: **red = purchase actions**, **black/outline = everything else**.

## Layout notes

- Container: max-width 1320px, 24px side padding.
- Header (white): logo · search · Offers / PC Builder / Account · Cart pill (black).
- Category bar: light grey, single line, scrolls horizontally on small screens.
- Hero: slider (≈3/4 width, 2.75:1 banners) + 2 side banners (Ugreen = emphasis, store = subdued).
- Product card: image → name → key features → centred red price over a divider → full-width light-red Buy Now.
- A floating cart pill sits fixed in the bottom-right corner on every page.
- Every layout wraps to a single column on phones.

Placeholders in `[BRACKETS]` (email, EMI price, ports, warranty) need real data. The product
images are icon placeholders, so use the WooCommerce product images.
