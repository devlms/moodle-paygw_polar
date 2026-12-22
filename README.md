# Polar for Moodle

[![CI](https://github.com/devlms/moodle-paygw_polar/actions/workflows/ci.yml/badge.svg)](https://github.com/devlms/moodle-paygw_polar/actions/workflows/ci.yml)
[![Maturity](https://img.shields.io/badge/maturity-alpha-orange)](version.php)
[![Sponsor](https://img.shields.io/badge/sponsor-this%20plugin-2438ff)](https://devlms.com/sponsors/?plugin=paygw_polar)

A Moodle payment gateway for [Polar](https://polar.sh). Learners pay course fees with cards, Apple Pay, Google Pay and the other methods Polar offers in their country. Polar is the merchant of record: it takes the payment, sends the receipt and calculates, collects and remits sales tax and VAT.

| Feature | Status |
| --- | --- |
| One-time payments for anything in Moodle that takes payments, such as enrolment on payment | Done |
| Sandbox and live environments | Done |
| The Moodle price is charged on every checkout; a private Polar product per course is created for you, named after it | Done |
| Every payment read back from Polar's API (the order of our checkout) before access is given; webhooks checked with their signature and timestamp | Done |
| Each payment delivered once, whether the webhook or the return page arrives first, and however often a webhook is sent | Done |
| Prices in USD, EUR, GBP and 27 more currencies | Done |
| The access token and webhook secret are never shown again once saved | Done |
| Works on its own, and as a provider of the [DevLMS payment hub](https://github.com/devlms/moodle-paygw_payhub) | Done |
| English, French and Arabic | Done |
| Subscriptions | Planned |

![What the payer sees: the price and one button to Polar.](docs/screenshots/checkout.png)

## Set up

1. Install the plugin in `payment/gateway/polar` and finish the upgrade.
2. Site administration > Plugins > Payment gateways: enable Polar.
3. In Polar (start at [sandbox.polar.sh](https://sandbox.polar.sh)):
   - Settings > Access Tokens: create an organization access token with the scopes `products:write`, `checkouts:write` and `orders:read`.
   - Settings > Webhooks: add an endpoint for `https://your-site/payment/gateway/polar/webhook.php`, format Raw, with the events `order.paid`, `order.updated`, `order.refunded`, `checkout.updated` and `checkout.expired`, and copy its secret (`whsec_...`).
4. Site administration > Payments > Payment accounts: open an account, then Polar. Choose Sandbox, paste the token and the webhook secret, and enable it. Leave Product ID empty unless you want every course sold under one product you made in Polar.
5. Price a course in one of the supported currencies and choose that payment account. Pricing in your Polar organization's default currency is the safest choice.

Test with the card 4242 4242 4242 4242 in the sandbox, then switch the account to Live with a live token and webhook secret.

## How it works

The learner chooses Polar in Moodle's payment window and pays on Polar's checkout page, at the Moodle price (discount codes are off). When Polar's webhook arrives, or the learner comes back, the plugin asks Polar's API for the order of that checkout. Only an order Polar reports as paid, for this checkout, in the course currency and for at least the price, enrols the learner. Sales tax that Polar adds on top is the learner's to pay and does not count against the price.

## Requirements

Moodle 4.5 to 5.3. A Polar organization that has finished Polar's onboarding to take live payments.

## Sponsors

<!-- sponsors:start -->
No sponsors yet. [Sponsor this plugin](https://devlms.com/sponsors/?plugin=paygw_polar): your name or logo, with a link to your site, goes here and on [devlms.com/sponsors](https://devlms.com/sponsors/).
<!-- sponsors:end -->

## Licence

GPL v3 or later. Built by [DevLMS](https://devlms.com), who develop Moodle plugins. [Get a quote](https://devlms.com/#quote).
