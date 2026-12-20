# Rated

A demo online store for safety gear and workwear in New Zealand and Australia, built with WordPress, WooCommerce and Elementor.

**Live:** https://rated.johnmacaday.com

Rated is a concept. The brand, products and prices are made up, no money is taken and no orders are filled. The site says so on every page and is hidden from search engines.

## What it does

- **Shop by the job.** Pick the work you're doing, such as roadwork or working at height, and see the kit for it. Add the whole kit to the cart in one go.
- **Every product shows its standard.** A stamped label shows the AS/NZS standard that kind of gear is tested against.
- **A live shop filter.** Filter by job, type of gear, standard and size. The results update without reloading, and the link keeps your choices so it can be shared.
- **Trade accounts.** Businesses apply on the site. Once approved, they see trade prices everywhere, from the shop to the checkout. Visitors can switch trade prices on to try it.
- **Request a quote.** Instead of paying, a trade buyer can send the cart as a quote request. It's saved as an order marked "Quote requested".

## What's in this repo

| Folder | What it is |
| --- | --- |
| `theme/rated` | The theme: header, footer, page layouts, shop and product templates, fonts and the built stylesheet |
| `plugin/rated-core` | The store's own features: catalogue, job finder, filter, trade accounts, quotes, checkout tweaks and the site setup |
| `src/site.css` | The styles, written with Tailwind CSS |
| `scripts/upload.sh` | Uploads the theme and plugin to Hostinger |
| `deploy/rated-activate.php` | Turns everything on once after the first upload, then deletes itself |
| `PLAN.md` | The original plan |
| `docs/HOW-IT-WAS-BUILT.md` | A plain-language write-up of how each part was made |
| `CREDITS.md` | Where every photo, drawing and font came from |

## Running it

1. Install WordPress with WooCommerce, Elementor and Advanced Custom Fields.
2. Copy `theme/rated` into `wp-content/themes` and `plugin/rated-core` into `wp-content/plugins`.
3. Turn on the plugin and the theme. The plugin builds the products, pages, shipping, tax and the demo payment the first time it runs.

To change the styles, run `npm install`, then `npm run build` (or `npm run watch` while you work).
