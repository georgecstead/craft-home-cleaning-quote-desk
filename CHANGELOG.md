# Release Notes for Home Cleaning Quote Desk

## 1.0.0 - 2027-01-01

### Added
- Home-cleaning estimate widget (`craft.homeCleaningQuote.render()`)
  for cleaning businesses on Craft CMS: clean-type radio cards,
  bedrooms/bathrooms (half-bathrooms count, studio = 0 bedrooms),
  optional floor area, frequency radio with discount badges, extras
  with quantities, pets, distance and parking, preferred date and a
  live summary — without Craft Commerce or any cleaning SaaS
  subscription.
- Cleaning-accurate pricing: base + per-bedroom + per-bathroom (+
  optional per-sqft over an included amount), clean-type multipliers
  (regular, deep, end-of-tenancy, after-party, post-construction;
  end-of-tenancy and post-construction force one-time), frequency
  discounts on the home price only, a first-visit reset price shown
  beside the recurring per-visit price, first-visit-only extras,
  negative extras (e.g. client supplies products), pet and
  travel/parking fees with a contact-us state beyond the maximum
  travel distance (no fake quote), optional condition pricing, lead
  time and blackout dates flagged in the enquiry, weekend surcharge,
  minimum charge, optional rounding, tax as its own line and a
  deposit/balance split.
- Live summary with a deterministic estimate reference
  (`HC-YYYYMMDD-<bed>B<bath>BA-<cleanType>`), estimate-valid-until date
  and WhatsApp / email / print enquiry buttons. The plugin takes no
  payment and makes no booking — the business confirms the final price
  after checking the home. No visitor data stored, no external
  requests; dependency-free JS mirrors the tested PHP logic.
- Control-panel settings with validated JSON for clean types,
  frequencies, conditions, extras and blackout dates.
- Server-side `craft.homeCleaningQuote.calculate()` and `config()` for
  custom templates, with identical validation to the widget.
