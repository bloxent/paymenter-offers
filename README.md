# Offers for Paymenter

Sales that apply by themselves, coupons by link, prices for groups, suggestions in the cart and planned prices. By Bloxent, part of Zrzur.

<!-- cover -->
![Offers for Paymenter: a price that begins and ends by itself](art/cover.png)
<!-- /cover -->

- **Offers in the cart by themselves.** Nobody has to type a code. When several fit, the customer gets the one that saves the most.
- **By link:** `/deal/WINTER` remembers the offer and leads to its product. See how often it was opened and how many services came of it.
- **For whom:** everybody, who has not paid for anything yet, who has a running service, or a group. From a number of items or a sum.
- **Groups:** put people in by hand, or let them in by themselves from so many services or so much paid.
- **Shown** in a bar above the page or in a window, after some seconds or when somebody is about to leave. Once, then not for two weeks. The window opens only on pages for looking around, never in the cart, at sign-in or on a bill.
- **Goes well with it:** suggestions in the cart, with whatever is in it or only with certain products.
- **Planned prices:** a price that changes on a certain day, and goes back if you want.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Offers with a beginning and an end

In a bar, in a window or by themselves in the cart.

![The list of offers](art/page.webp)

### Make an offer

Who gets it, from which sum, and where it is shown.

![The form for a new offer](art/new.webp)

### Prices for groups

Regulars get in by themselves, by services or by what they spent.

![The list of groups](art/groups.webp)

### What goes well with it

Suggestions in the cart that you choose.

![The list of suggestions](art/extras.webp)

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install offers` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentOffers`.
2. Turn on **Offers**.
3. In the admin area under *Offers*, make the first one. One form, and it runs.

Tried with Paymenter 1.6.3. Its cron job has to run for planned prices.

## Good to know

- Underneath each offer is a coupon of Paymenter. Prices, bills and renewals are counted by Paymenter itself. Its conditions count for typed codes too, and once more when the order is made.
- Paymenter knows one coupon for a cart. An offer is never added to another, and a coupon somebody typed is never replaced.
- Paymenter shows the lower price from the cart on. Product pages show the normal price.
- A planned price is for new orders. Running services keep theirs. If you change a price by hand in between, yours stays.
- The last day of an offer is its real last day. We do not make clocks that begin anew for each visitor.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
