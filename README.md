# Home Cleaning Quote Desk for Craft CMS

Instant home-cleaning estimates for Craft CMS — bedrooms, bathrooms,
clean type, frequency discounts and extras, with a WhatsApp/email/print
enquiry. **No Commerce, no monthly SaaS, no visitor data stored.**

Visitors pick the type of clean, tell you the size of the home, choose
how often they would like cleaning, tick extras, and send you the
estimate enquiry by WhatsApp, email or print. Recurring plans show the
**first-visit reset price beside the regular per-visit price**, the way
cleaning customers expect to see it. You confirm the final price after
checking the home.

**Honest scope, up front:** this plugin takes **no payment**, makes
**no booking**, reserves **no slot**, assigns **no cleaner**, creates
**no recurring schedule**, stores **no visitor data** and makes **no
external requests**. It is an estimate/enquiry builder with correct
cleaning maths — not a dispatch, payroll or scheduling system. If you
need cleaner assignment, rotas and card payments, you need dedicated
cleaning SaaS; if you quote cleaning by phone, DM and email today, this
gives that process a proper front door at a one-time price instead of a
monthly fee.

Store price: **$39 + $15/yr** renewal on the Craft Plugin Store.

## Features

- **Home-size pricing:** base price + per-bedroom + per-bathroom
  (half-bathrooms count as 0.5, studios are 0 bedrooms), plus optional
  floor-area pricing above an included sqft amount.
- **Clean-type multipliers:** Regular 1.0x, Deep 1.5x, End-of-tenancy /
  move-in-out 1.8x, After-party 1.3x, Post-construction 1.8x by
  default — all editable. End-of-tenancy and post-construction force a
  one-time clean; a frequency selection is ignored and explained, never
  silently accepted.
- **Frequency discounts:** Weekly 20%, every 2 weeks 15%, every 3 weeks
  12%, every 4 weeks 10% by default. The discount applies to the home
  price only — extras, pets, travel and parking are never discounted,
  so your margin on add-ons is protected.
- **First-visit reset price:** the first visit of a recurring plan is
  multiplied (1.4x by default) and shown beside the per-visit price.
  Extras marked first-visit-only (inside oven, fridge, cabinets by
  default) drop off after the first visit.
- **Extras with quantities:** inside oven/fridge/windows/cabinets,
  ironing per hour, laundry loads, carpet shampoo per room, eco
  products — and negative extras such as "supplies provided by client"
  −$10. Extras can be restricted to specific clean types.
- **Pets, travel and parking:** flat pet fee plus optional per-extra-pet
  fee; free travel miles then a per-mile rate; beyond your maximum
  miles the widget shows a "contact us" state with **no fake quote**;
  parking fee for paid parking / no parking available.
- **Condition pricing (optional):** Light 0.95x / Standard 1.0x / Heavy
  soiling 1.25x, or switch it off.
- **Lead time, blackout dates, weekend surcharge:** a preferred date
  inside your lead time or on a closed day is flagged in the enquiry —
  never silently accepted. Optional Saturday/Sunday surcharge.
- **Minimum charge, rounding, tax, deposit:** no visit is estimated
  below your minimum (rounding to the nearest 1 or 5 never drops below
  it), optional tax shown as its own line with totals labelled as
  including it, and a deposit/balance split on the first visit.
- **Deterministic estimate reference** (e.g. `HC-20270106-3B2BA-regular`),
  estimate-valid-until date, and WhatsApp / email / print enquiry
  buttons. The visitor adds their name or postcode inside their own
  message if they wish — the plugin never collects or stores it.
- **Control-panel settings** with validated JSON for clean types,
  frequencies, conditions, extras and blackout dates, so agencies can
  version them in project config. Invalid JSON is rejected with a
  field-level message and previous settings are kept.
- **Dependency-free JS** mirrors the tested PHP logic exactly; the
  widget is single-column, mobile-first, keyboard-operable, with an
  `aria-live` summary. No cookies, no external requests.

## Requirements

- Craft CMS 5.x (`craftcms/cms ^5.0.0`)
- PHP 8.2+
- No Craft Commerce required.

## Installation

Install from the Craft Plugin Store, or with Composer:

```bash
composer require georgecstead/craft-home-cleaning-quote-desk
php craft plugin/install home-cleaning-quote-desk
```

Then add the widget to any template:

```twig
{{ craft.homeCleaningQuote.render() }}
```

Options: `heading`, `intro`, `idPrefix`.

## Setup

In **Settings → Plugins → Home Cleaning Quote Desk**, set your business
name, currency, WhatsApp number and/or enquiry email, your base /
per-bedroom / per-bathroom prices, minimum charge, deposit percent and
travel area. Clean types, frequencies, conditions and extras are JSON
lists you can edit to match your rate card — handles must be unique
lowercase slugs, multipliers must be between 0.5 and 3, frequency
discounts between 0 and 60%.

Pricing order (identical in PHP and JS): home price from
bedrooms/bathrooms/sqft → clean-type and condition multipliers →
frequency discount on the home portion only → first-visit multiplier on
the first visit of a recurring plan → extras/pets/travel/parking added
undiscounted → weekend surcharge → minimum charge → optional rounding
→ tax → deposit/balance split.

### Worked example

Defaults: base $70 + 3 bedrooms × $25 + 2 bathrooms × $30 = $205.
Regular clean, every 2 weeks (−15%): home portion $174.25. Extras
inside oven $35 + inside fridge $25 = $60 (first visit only), pets $20,
travel within the free area $0.

- **First visit:** $205 × 0.85 × 1.4 + $60 + $20 = **$323.95**
- **Then per visit:** $174.25 + $20 = **$194.25**
- **Deposit (25% of first visit):** **$80.99**, balance $242.96

The enquiry the visitor sends looks like this:

```text
Home cleaning estimate — BrightNest Home Cleaning
Reference: HC-20270106-3B2BA-regular
Estimate valid until: 2027-01-15
Clean type: Regular clean · Every 2 weeks (-15%)
Home: 3 bedrooms, 2 bathrooms
Extras: Inside oven (first visit only), Inside fridge (first visit only)
Pets in home: Yes (1)
Travel: 6 miles (within free area) · Parking: Free on street
Preferred date: 2027-01-06 (subject to availability)
First visit: $323.95 · Then per visit: $194.25
Deposit to confirm: $80.99 · Balance: $242.96
This is an estimate only — final price confirmed by BrightNest Home
Cleaning after checking the home. No booking or payment has been taken.
```

## Server-side estimates

For custom templates, the same logic is available in Twig:

```twig
{% set estimate = craft.homeCleaningQuote.calculate({
    cleanTypeHandle: 'regular',
    frequencyHandle: 'every-2-weeks',
    bedrooms: 3,
    bathrooms: 2,
    extras: [{handle: 'inside-oven'}, {handle: 'inside-fridge'}],
    petCount: 1,
    distanceMiles: 6,
    parking: 'free',
    preferredDate: '2027-01-06'
}) %}
{% if estimate.ok and not estimate.contactRequired %}
    First visit {{ estimate.firstVisitTotal }},
    then {{ estimate.recurringTotal }} per visit.
{% endif %}
```

`craft.homeCleaningQuote.config()` returns the full validated config.
Results include the full breakdown (`homeBase`, `discountedHome`,
`firstVisitHome`, extra lines, pet/travel/parking fees, weekend
surcharge, tax, deposit, balance), `warnings` (clamped inputs,
lead-time/blackout date flags, forced one-time cleans),
`contactRequired` for homes beyond your travel area (totals are `null`
— no fake quote), and the ready-to-send `enquiryText`, `whatsappUrl`
and `mailtoUrl`.

## FAQ

**Does it need Craft Commerce?**
No. It is deliberately Commerce-free: no products, carts or checkout.

**Does it take payment or book the clean?**
No. Visitors send an estimate enquiry by WhatsApp, email or print; you
confirm the final price after checking the home, then take the deposit
your usual way. No slot is reserved and no recurring schedule is
created.

**Why is the first visit more expensive?**
The first visit of a recurring plan is a reset clean, so it carries a
multiplier (1.4x by default) on the discounted home price. Both prices
are shown side by side so there are no surprises. You can set the
multiplier to 1 to switch it off, and choose whether one-time regular
cleans use it too (off by default, to keep the headline price honest).

**What if I want oven/fridge cleaning on every visit?**
Set `"recurring": true` on those extras. In the worked example the
per-visit price then becomes $254.25 instead of $194.25; the first
visit is unchanged.

**How does the frequency discount work?**
It applies to the home price only. Extras, pets, travel and parking are
added at full price on every visit — the same behaviour as the big
cleaning platforms, and it protects your margin.

**What happens for homes outside our area?**
Beyond your maximum miles the widget shows a contact-us state: the
enquiry can still be sent, but no estimate or deposit is shown. Set
maximum miles to 0 for no limit.

**Is any visitor data stored?**
No. Nothing is saved to the database, the widget makes no external
requests and sets no cookies. The enquiry only leaves the browser when
the visitor taps WhatsApp or email. There is no address lookup or
geocoding — distance is what the visitor enters.

**Can the final price differ from the estimate?**
Yes, and the enquiry says so: heavy soiling, access problems or
inaccurate room counts can change it. That is why it is labelled an
estimate and you confirm after checking the home.

## AI assistance disclosure

This plugin was built with AI assistance and then deep-tested by the
developer: automated PHP and JS test suites with identical assertion
sets (worked-example parity, frequency/first-visit maths, extras and
negative extras, minimum charge and rounding, weekend/tax/deposit
edges, lead-time/blackout warnings, contact-us travel state, invalid
config and duplicate handles, leap-year dates), a live install on real
Craft CMS 5, settings validation, and front-end widget rendering. Test
evidence ships in `TEST-PROOF.md`.

## License

Proprietary Craft License — see `LICENSE.md`. One licensed copy per
production project.
