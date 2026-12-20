# How Rated was built

This is a plain-language walk through how the Rated store was made, part by part. It's written for anyone thinking about a store like this, not only developers.

## The idea

People who buy safety gear think about the job first. Someone cutting steel tomorrow wants to know what to wear, not which page sells gloves. So the store is built around the job: pick it, see the gear for it, and buy the lot.

The second idea is trust. Every product shows the Australian and New Zealand standard it's tested to, on a label that looks like the stamp on real gear. Site managers check these, so the store makes them easy to see.

## The building blocks

- **WordPress and WooCommerce** run the store: products, cart, checkout, orders and customer accounts.
- **Elementor (the free version)** builds the home page, so it can be edited by dragging blocks around. It's set up so Elementor Pro can be added later without starting again.
- **Advanced Custom Fields** adds the extra details to each product, like the rating and the spec sheet, plus a photo for each job.
- **A custom theme** handles the look of every page.
- **A custom plugin** holds everything the store does that a bought plugin doesn't.

Keeping the store's features in a plugin, not the theme, means the look can change later without losing anything the store does.

## The catalogue

There are 17 products in 7 types of gear, from hard hats to harnesses. Products with sizes or colours have them as options, each with its own stock.

Each product is tagged with the jobs it's for, so one pair of gloves can show up under several jobs. Products also carry their standard and rating, such as the noise class of earmuffs or the cut level of gloves.

All of this is created by the plugin the first time the site starts, so a fresh copy of the site comes up complete.

## The look

- Charcoal, off-white and one safety yellow. Yellow always sits behind dark text, so it stays easy to read.
- A condensed font for headings, a plain font for reading and a typewriter-style font for the rating labels. The fonts are stored on the site, not loaded from Google.
- Built for phones first, since most tradies shop on one. Tap targets are big and nothing scrolls sideways.
- Every button has the same padding: 11px top and bottom and 28px left and right. This was checked on the live pages, not just in the settings.

The styles are written with Tailwind CSS and compiled into one small stylesheet.

## The home page

The home page is built in Elementor, with two custom Elementor blocks made for it:

- **The job finder.** Pick a job and the kit for it appears, with a photo of that kind of work. The main items are ticked, sizes can be chosen, and one button adds everything to the cart. Switching jobs needs no JavaScript at all. Adding to the cart uses JavaScript when it's there and falls back to a normal form when it isn't.
- **Types of gear.** A grid of the 7 types, each linking to the shop with that type already filtered.

## The shop and product pages

The shop has a filter for job, type of gear, standard and size. Results update without reloading the page, and the web address updates too, so a filtered view can be shared or bookmarked. It works with a keyboard and tells screen readers how many products match.

Each product page shows the drawing, the rating labels, the sizes, the price, the spec sheet and other gear for the same jobs.

## Trade accounts and quotes

Businesses that buy for a crew can apply for a trade account on the site. Applications land in wp-admin, where one click approves them. Approved customers see trade prices, 15% off, everywhere: in the shop, on products, in the cart and at checkout.

Since this is a demo, any visitor can switch trade prices on for their visit to see how it works.

Trade buyers often need a quote before they can pay. The cart has a "Request a quote" form that saves the cart as an order marked "Quote requested" and emails the store. Staff can then turn it into a real order.

## Drawings and photos

Every product has a simple line drawing in the same style, made for this store. Drawings keep the shop consistent and load fast.

The hero and the job photos come from Pexels. Any readable brand names or logos in them were blurred or covered, since the store isn't linked to any real brand. Each one is listed in `CREDITS.md`.

## Cart and checkout

The cart and checkout use WooCommerce's current block-based pages, styled to match the rest of the store. Products show their drawings in the cart.

- **Shipping:** New Zealand courier is $9.50, free over $150. Australia is $24, free over $300.
- **Tax:** prices include GST.
- **Payment:** a "Demo payment" option that takes no money and sends nothing.

## Going live

The site runs on Hostinger at rated.johnmacaday.com. WordPress, WooCommerce, Elementor and ACF were installed through Hostinger. The theme and plugin were uploaded with a small script, and a one-time helper switched everything on before deleting itself.

The site tells search engines not to index it, both in the page and in the server's response, because it's a demo.

## Checks before launch

- The job finder, filter, trade prices, quote request and checkout were tested on a desktop and a phone.
- No JavaScript errors and no broken images.
- Button padding was measured on the live pages.
- Nothing scrolls sideways on a phone.

## PageSpeed

Measured on the live home page on 20 December 2026.

| | Performance | Accessibility | Best practices | SEO |
| --- | --- | --- | --- | --- |
| Phone | 95 | 100 | 100 | 69 |
| Desktop | 100 | 100 | 100 | 69 |

On a phone the main photo shows in 1.8 seconds, and there's no blocking script time on either. SEO is lower only because the site asks search engines not to list it, which is right for a demo. On a real store that setting comes off.

## What isn't real

- No real payments, orders, stock or delivery.
- No real brands, certificates or test results. The standards named are the ones each kind of gear is tested against, but Rated's products are made up.
