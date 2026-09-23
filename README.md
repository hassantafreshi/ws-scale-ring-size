# WS Scale Ring Size

A WordPress ring sizer that draws a circle at its **true physical size** on the visitor's screen, so laying a ring on the glass actually gives the right answer.

No calibration step. No credit card to hold up. No ruler to print.

---

## The problem it solves

Almost every on-screen ring sizer assumes one CSS pixel equals 1/96 inch. That is only true on a classic desktop monitor. Phones scale the viewport for reading distance, so the same circle renders far smaller than intended:

| Device | CSS width | Physical width | real px/mm | the 1/96in assumption |
|---|---|---|---|---|
| iPhone 14 Pro | 393 px | ~65 mm | **6.04** | 3.78 |
| Pixel 7 | 412 px | ~70 mm | **5.89** | 3.78 |
| Galaxy S23 | 360 px | ~64 mm | **5.63** | 3.78 |

A ring size 54 has a 17.19 mm inner diameter. Under that assumption an iPhone draws it at **10.6 mm** — roughly 38% small, which is several sizes out.

## How this one works

The browser never reports physical size, but it does report the screen in CSS pixels and the device pixel ratio. Together those identify the handset, and a built-in profile table turns that into the panel's density:

```
pixels per mm = pixels per inch ÷ 25.4 ÷ devicePixelRatio
```

- **Known device** → exact density from the profile table.
- **Unknown phone or tablet** → density derived from the pixel diagonal against a typical diagonal for that class of device. Usually within a few per cent.
- **Desktop** → the 96 dpi reference pixel, which is what desktop browsers target.

Measured against real device specifications:

| Device | Error on a size 54 circle |
|---|---|
| iPhone 14 Pro, iPhone SE 3, iPad Pro 11″ | < 1% |
| Pixel 7, Galaxy S23 | < 1% |
| Unrecognised 6.5″ phone | < 8% |

**Browser zoom cancels out.** Desktop page zoom multiplies `devicePixelRatio`, so it divides straight back out of that formula. Pinch zoom is corrected separately via `visualViewport.scale`. The visitor is still warned when they are not at 100%, because a zoomed page can crop the circle.

---

## Installing

Clone into your plugins directory, keeping the folder name:

```bash
git clone git@github.com:hassantafreshi/scale-ring-size.git wp-content/plugins/ws-scale-ring-size
```

Then activate it and open **Tools → Ring Sizer**.

Requires WordPress 6.1+ and PHP 7.4+. WooCommerce is optional.

## Adding it to a page

| Method | How |
|---|---|
| Block editor | Add the **Ring Sizer** block, in its own *WS Scale Ring Size* category |
| Elementor | Search the widget panel for **Ring Sizer** |
| WPBakery | Add the **Ring Sizer** element |
| Shortcode | `[ws_scale_ring_size]` |
| Template | `<?php echo do_shortcode( '[ws_scale_ring_size]' ); ?>` |

### Shortcode attributes

```
[ws_scale_ring_size layout="compact" methods="ring" show_table="0" primary="#6E1F32"]
```

| Attribute | Values |
|---|---|
| `layout` | `stepper` (guided steps) · `compact` (measuring tool only) |
| `methods` | `ring` · `thread` · `ring,thread` |
| `show_intro` `show_result` `show_table` `show_tips` `show_faq` | `0` · `1` |
| `title` `subtitle` `cta_text` | any text |
| `cta_url` | a URL |
| `primary` | a hex colour |
| `class` | an extra CSS class |

Anything left out inherits the global settings.

---

## Settings

**Tools → Ring Sizer**, with a live preview that repaints as you edit.

- **Flow & steps** — guided vs. compact, which steps and sections appear, which measuring methods are offered, what to do on an unrecognised device, and whether to warn about browser zoom.
- **Design** — ten colours, ring outline thickness, circle fill, board style (chequerboard, millimetre grid, plain, dark), corner radius, padding, max width, shadow.
- **Typography** — font stack plus six sizes and line height.
- **Sizes** — primary and secondary size systems, the range you sell, slider and table increments, and digit style.
- **Content & button** — title, subtitle, call-to-action, and the optional credit line.
- **Schema (SEO)** — page type, which graphs to emit, and the FAQ questions.

### Size systems

ISO / EU (the number used across Iran, the inner circumference in mm), US, UK, Japan and Switzerland. Pick one as the headline number and show any of the others alongside it.

### Digits

Latin, Persian (۱۲۳) or Arabic-Indic (١٢٣), following the site language by default. The layout is right-to-left aware throughout — the stylesheet uses logical properties, so there is no mirrored second stylesheet to maintain.

---

## Structured data

JSON-LD is printed only on documents that actually contain the sizer, and it adapts to the page:

- **On a WooCommerce product** — the tool points at the `Product` node your store already publishes (`about` → `{url}#product`), and the questions become an `ItemPage` about that item. Nothing competes with the product markup.
- **On a guide page** — the tool is described in its own right: `WebApplication` + `HowTo` + `FAQPage`.

Detection is automatic; you can also force guide, force product, or turn it off.

---

## Extending

```php
// Pin down a device the profile table does not cover.
// Key: CSS portrait viewport @ device pixel ratio. Value: panel density in PPI.
add_filter( 'srsz_device_profiles', function ( $profiles ) {
	$profiles['generic']['360x772@3'] = 409;
	return $profiles;
} );
```

| Hook | Purpose |
|---|---|
| `srsz_device_profiles` | Screen density profiles and the fallback diagonals |
| `srsz_default_settings` | Default settings tree |
| `srsz_settings` | Resolved settings |
| `srsz_sanitize_settings` | Settings on their way to the database |
| `srsz_instance_config` | Per-instance configuration |
| `srsz_render` | The rendered markup |
| `srsz_tips` | The measuring tips |
| `srsz_enqueue_front` | Whether to load the front-end assets |
| `srsz_schema_graph` | The JSON-LD graph |
| `srsz_is_product_page` | Treat a page as a product (for shops other than WooCommerce) |
| `srsz_schema_product_reference` | The product node the sizer points at |

---

## Privacy

No tracking, no external requests, no cookies, no browser storage. The measurement happens entirely in the page, and nothing about the visitor's device is sent anywhere.

## Notes for contributors

- No build step. The block is registered from `block.json` with plain JavaScript against the `wp.*` runtime globals, and `blocks/ring-sizer/index.asset.php` declares its dependencies by hand.
- Prefix everything `srsz_` / `SRSZ_`. All output is escaped at the point of echo.
- Translations are handled by [translate.wordpress.org](https://translate.wordpress.org/) once the plugin is hosted; no `.po`/`.mo`/`.l10n.php` files are bundled, and WordPress loads the generated language packs automatically since the text domain matches the plugin slug.
- Strings with placeholders need a `/* translators: */` comment on the line above.

---

## Credit

Built by **[tafreshi.art](https://tafreshi.art)**.

## License

GPL-2.0-or-later. See [LICENSE.txt](LICENSE.txt).
