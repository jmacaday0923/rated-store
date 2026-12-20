# Rated: plan

Rated is a concept store for a fictional supplier of safety gear and workwear in New Zealand and Australia. It's built with WordPress, WooCommerce and free Elementor, and it's labelled as a demo throughout. The brand, products and prices are made up.

## The idea

Shop by the job, not by the product. A tradesperson thinks "I'm cutting steel tomorrow, what do I need?", not "Gloves, then eyewear, then hearing". So the main feature is a job finder: pick the job, see the gear rated for it.

Every product shows what it's rated to, as a stamped label, using the Australian and New Zealand standard that kind of gear is tested against.

## Who it's for

- **Trade businesses** that buy for a crew, want trade prices and sometimes need a quote before they order.
- **Individual tradies** buying for themselves, usually on a phone, often outdoors.

## Pages

| Page | Built with | What's on it |
| --- | --- | --- |
| Home | Elementor | Hero, job finder, shop by category, trade account pitch, demo note |
| Shop | Theme + filter | Product grid with a live filter: job, category, standard, size, price |
| Product | Theme | Illustration, rating labels, sizes, price, trade price, spec sheet, related gear for the same jobs |
| Cart and checkout | WooCommerce blocks | Standard cart and checkout, with "Request a quote" on the cart |
| Trade accounts | Elementor | What a trade account gets and how to apply |
| About this demo | Elementor | What's real and what isn't, links to the code and write-up |

## The catalogue

All products are Rated's own range, so no real brands appear anywhere.

| Category | Products | Standard shown |
| --- | --- | --- |
| Head | Vented hard hat, hard hat with chin strap | AS/NZS 1801 |
| Eyes and face | Clear safety glasses, tinted outdoor glasses, face shield | AS/NZS 1337.1 |
| Hearing | Earmuffs, foam earplugs (box of 100) | AS/NZS 1270 |
| Hands | Cut-resistant gloves, rigger gloves, waterproof thermal gloves | AS/NZS 2161 |
| Hi-vis | Day/night vest, long sleeve shirt, wet weather jacket | AS/NZS 4602.1 |
| Feet | Steel cap lace-up boot, steel cap gumboot | AS/NZS 2210.3 |
| Height | Full body harness, shock-absorbing lanyard | AS/NZS 1891.1 |

Sizes and colours are WooCommerce variations, with stock per size.

## The jobs

1. Working at height
2. Roadwork near traffic
3. Cutting and grinding
4. Wet and cold
5. Noisy sites

Each product is tagged with the jobs it's for, so one product can show up for several jobs.

## Built by me (the proof)

These live in a custom plugin, not in bought plugins:

1. **Job finder:** an Elementor widget on the home page. Pick a job, see the gear for it, add it all to the cart in one go.
2. **Live shop filter:** job, category, standard, size and price combined. Results update without a page reload, the address bar keeps the choices so a link can be shared, and it works with a keyboard and screen readers.
3. **Trade accounts:** a Trade customer type. Trade customers see their trade price next to the normal price, everywhere: shop, product, cart and checkout.
4. **Request a quote:** sends the cart to the store as a quote request instead of paying. It's saved as an order with a "Quote requested" status, so staff can turn it into a real order in wp-admin.

## Stack

- WordPress, WooCommerce, free Elementor, ACF (free)
- A small custom theme, with the shop and product templates in the theme
- Tailwind CSS for the styles, compiled into one stylesheet
- Payments: Stripe in test mode if you have a Stripe account, otherwise a demo payment method that takes no money
- Hosting: Hostinger, on a subdomain such as `rated.johnmacaday.com`, with a noindex setting and a demo banner like Underglow

Elementor Pro can be added later. The shop and product pages are made from small separate parts, so Pro's WooCommerce builder can arrange them without a rebuild.

## Look

- **Colours:** charcoal and off-white, with one safety yellow for ratings, buttons and trade prices. Yellow always sits behind dark text, never as text on a light background, so it passes contrast checks.
- **Type:** a condensed font for headings, a plain readable font for text, and a monospace font for rating labels, all stored on the site.
- **Phones first:** big tap targets, a sticky cart button, filters that are easy to use with one thumb.
- **Buttons:** 11px top and bottom, 28px left and right, checked on the built site.

## Images

- **Products:** line illustrations in one consistent style, drawn as SVG.
- **Jobs and hero:** photos from Pexels or Unsplash of people at work, with no readable brand logos and no Unsplash+ photos. Every photo is listed in `CREDITS.md` with its link and photographer.

## Order of work

1. Catalogue: the plugin, jobs, standards, trade role, fields and sample products
2. Theme: styles, fonts, header, footer, demo banner
3. Shop and product pages, then the live filter
4. Home page in Elementor, with the job finder
5. Trade accounts and quote requests
6. Illustrations and photos
7. Cart, checkout and payments
8. Launch on Hostinger, checks, PageSpeed, the write-up and the portfolio case study

Each step is tested locally and committed before the next one starts.

## Checks before launch

- The job finder, filter, trade prices and quote request work with a mouse, a keyboard and on a phone
- Every button has the right padding
- No JavaScript errors
- noindex in the page and in the server response
- PageSpeed on phone and desktop, recorded in the write-up

## Not included

- No real payments or orders. The store says so on every page.
- No real stock, shipping or delivery.
- No real brands, standards certificates or test results. The standards named are the ones each kind of gear is tested against, but Rated's products are made up.
