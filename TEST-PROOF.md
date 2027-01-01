# Deep testing proof — Home Cleaning Quote Desk 1.0.0 (2027-01-01)

- Unit tests: PHP `tests/run.php` **283/283 pass** and JS
  `tests/run.js` **283/283 pass** (identical assertion sets; config
  validation edges incl. duplicate clean-type/frequency/condition/extra
  handles, bad slugs, multipliers below 0.5 and above 3, discounts
  above 60, unknown clean-type references in extras, string/integer
  booleans rejected; bedrooms/bathrooms/sqft pricing incl. studio and
  half-bathroom; clean-type multipliers with end-of-tenancy and
  post-construction forcing one-time; frequency discount ladder applied
  to the home portion only; first-visit multiplier incl. one-time
  opt-in; extras merging, quantity caps, per-unit pricing, negative
  extras floored at the minimum charge, clean-type-restricted extras;
  pets incl. per-extra-pet fee; travel free-miles boundary, exact
  max-miles, beyond-max contact-us state with null totals; parking;
  condition light/standard/heavy/disabled; weekend surcharge Sat/Sun;
  minimum charge, rounding to 1 and 5 never below the minimum; tax
  half-up on both visits; deposit 0/25/100; lead-time/blackout/past/
  far-date warnings with the enquiry still sendable and the date
  flagged; Feb 30, non-leap and leap Feb 29; huge inputs clamped with
  warnings (bedrooms 20, bathrooms 15, sqft 100,000, miles 1,000,
  pets 20); wrong-type inputs with no exceptions; XSS-ish strings raw
  in the plain-text enquiry, percent-encoded in WhatsApp/mailto;
  reference determinism and extra-order independence).
- `php -l` clean on all PHP files; `node --check` clean on the JS.
- Worked example (both suites + live Craft): base $70 + 3 bed × $25 +
  2 bath × $30 = $205; every-2-weeks −15% home portion $174.25; extras
  oven $35 + fridge $25 = $60 first-visit only; pets $20; travel $0.
  **First visit $323.95, recurring $194.25/visit, deposit $80.99,
  balance $242.96**, reference `HC-20270106-3B2BA-regular`. Recurring-
  extras variant $254.25/visit also asserted.
- Live install: real Craft CMS 5 + MariaDB harness
  (~/workspace/live-test/craft-site). MariaDB was stopped and its data
  directory fresh, so it was restarted, the harness database/user
  recreated from the site .env and Craft reinstalled (project config
  reinstalled the existing 7 plugins); composer path repo added,
  `php craft plugin/install home-cleaning-quote-desk` success;
  plugin/list: Home Cleaning Quote Desk 1.0.0 Installed/Enabled Yes
  alongside the other seven.
- Settings: validate=yes; savePluginSettings=ok (business name,
  WhatsApp, enquiry email saved and persisted to project config —
  verified in a fresh process); invalid cleanTypesJson (multiplier 9,
  duplicate handle) and invalid extrasJson (price 0, unknown clean-type
  reference) both rejected; CP settings template rendered 26,652 bytes
  with cleanTypesJson + frequenciesJson + extrasJson fields.
- Server-side calculate inside Craft (variable): worked example ok=1,
  first=323.95, recurring=194.25, deposit=80.99, balance=242.96,
  ref=HC-20270106-3B2BA-regular, WhatsApp URL digits-only
  (wa.me/447700900123). Unknown clean type rejected with a clear error,
  no exception. Distance 50 miles (max 30) returned the contact-us
  state with null totals.
- Front end (php built-in server, temporary template section inserted
  before </body>, restored byte-exact afterwards — sha256 verified
  aa63b813…): HTTP 200, 45,259 bytes; widget rendered with clean-type
  and frequency cards (Every 2 weeks, Save 15%), extras, honest
  no-payment/no-booking note, WhatsApp button, CSS+JS assets enqueued
  (home-cleaning-quote-desk.css/.js), config JSON attribute-escaped;
  Twig calculate() matched the worked example exactly (first=323.95,
  recurring=194.25, deposit=80.99, ref=HC-20270106-3B2BA-regular).
  Existing Servings Quote calc on the same page ok=1 total=1050.
- Security/privacy: no external requests (no fetch/XHR in src), no
  visitor data stored (no controllers, no DB writes, no cookies or
  localStorage), no payment taken, no booking made (stated in README,
  widget, settings and every enquiry), JS renders visitor text with
  textContent only (no innerHTML), enquiry links URL-encoded.
- Not tested: real browser click-through of the JS widget (logic
  covered by Node parity tests + server render), Craft 4 (declared
  ^5.0.0 only), screenshots (none claimed), actual WhatsApp/email
  delivery (links only, by design).
