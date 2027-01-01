<?php
/**
 * Home Cleaning Quote Desk unit tests — identical assertion set to
 * tests/run.js. Run: php tests/run.php
 */
require __DIR__ . '/../src/services/HomeCleaningQuoteDesk.php';

use georgecstead\homecleaningquotedesk\services\HomeCleaningQuoteDesk as HCQD;

$pass = 0;
$fail = 0;
function check(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $label\n";
    }
}
function eq($actual, $expected, string $label): void
{
    check($actual === $expected, $label . ' (expected ' . var_export($expected, true)
        . ', got ' . var_export($actual, true) . ')');
}
function approx($actual, float $expected, string $label): void
{
    check(is_numeric($actual) && abs((float)$actual - $expected) < 0.001,
        $label . " (expected $expected, got " . var_export($actual, true) . ')');
}
function contains(string $haystack, string $needle, string $label): void
{
    check(str_contains($haystack, $needle), $label . " (missing: $needle)");
}
function notContains(string $haystack, string $needle, string $label): void
{
    check(!str_contains($haystack, $needle), $label . " (unexpected: $needle)");
}

function baseConfig(): array
{
    return [
        'businessName' => 'BrightNest Home Cleaning',
        'currencySymbol' => '$', 'currencyCode' => 'USD',
        'whatsappNumber' => '+44 7700 900123',
        'enquiryEmail' => 'hello@brightnest.example',
        'leadTimeDays' => 2, 'quoteValidityDays' => 14,
        'basePrice' => 70, 'pricePerBedroom' => 25, 'pricePerBathroom' => 30,
        'includedSqft' => 0, 'pricePerSqftOver' => 0,
        'minimumCharge' => 100, 'roundTo' => 0,
        'firstVisitMultiplier' => 1.4, 'oneTimeUsesFirstVisitMultiplier' => false,
        'conditionEnabled' => true,
        'petFee' => 20, 'petCountFee' => 0,
        'freeMiles' => 10, 'pricePerMile' => 1.5, 'maxMiles' => 30,
        'parkingFee' => 15, 'weekendSurchargePercent' => 0,
        'depositPercent' => 25, 'taxPercent' => 0,
        'blackoutDates' => [],
        'disclaimerText' => 'This is an estimate only — final price confirmed by '
            . '{businessName} after checking the home. No booking or payment has been taken.',
        'termsText' => 'Estimate enquiries only.',
        'cleanTypes' => [
            ['handle' => 'regular', 'name' => 'Regular clean', 'multiplier' => 1, 'frequencyAllowed' => true],
            ['handle' => 'deep', 'name' => 'Deep clean', 'multiplier' => 1.5, 'frequencyAllowed' => true],
            ['handle' => 'end-of-tenancy', 'name' => 'End-of-tenancy / move-in-out', 'multiplier' => 1.8, 'frequencyAllowed' => false],
            ['handle' => 'after-party', 'name' => 'After-party / event', 'multiplier' => 1.3, 'frequencyAllowed' => true],
            ['handle' => 'post-construction', 'name' => 'Post-construction', 'multiplier' => 1.8, 'frequencyAllowed' => false],
        ],
        'frequencies' => [
            ['handle' => 'one-time', 'name' => 'One-time', 'discountPercent' => 0, 'recurring' => false],
            ['handle' => 'weekly', 'name' => 'Weekly', 'discountPercent' => 20, 'recurring' => true],
            ['handle' => 'every-2-weeks', 'name' => 'Every 2 weeks', 'discountPercent' => 15, 'recurring' => true],
            ['handle' => 'every-3-weeks', 'name' => 'Every 3 weeks', 'discountPercent' => 12, 'recurring' => true],
            ['handle' => 'every-4-weeks', 'name' => 'Every 4 weeks', 'discountPercent' => 10, 'recurring' => true],
        ],
        'conditions' => [
            ['handle' => 'light', 'name' => 'Light (well kept)', 'multiplier' => 0.95],
            ['handle' => 'standard', 'name' => 'Standard', 'multiplier' => 1],
            ['handle' => 'heavy', 'name' => 'Heavy soiling', 'multiplier' => 1.25],
        ],
        'extras' => [
            ['handle' => 'inside-oven', 'name' => 'Inside oven', 'price' => 35, 'perUnit' => false, 'maxQty' => 1, 'recurring' => false],
            ['handle' => 'inside-fridge', 'name' => 'Inside fridge', 'price' => 25, 'perUnit' => false, 'maxQty' => 1, 'recurring' => false],
            ['handle' => 'inside-windows', 'name' => 'Inside windows', 'price' => 40, 'perUnit' => false, 'maxQty' => 1, 'recurring' => true],
            ['handle' => 'ironing', 'name' => 'Ironing (per hour)', 'price' => 20, 'perUnit' => true, 'maxQty' => 8, 'recurring' => true],
            ['handle' => 'laundry-load', 'name' => 'Laundry load', 'price' => 15, 'perUnit' => true, 'maxQty' => 10, 'recurring' => true],
            ['handle' => 'inside-cabinets', 'name' => 'Inside cabinets', 'price' => 35, 'perUnit' => false, 'maxQty' => 1, 'recurring' => false],
            ['handle' => 'carpet-shampoo', 'name' => 'Carpet shampoo (per room)', 'price' => 30, 'perUnit' => true, 'maxQty' => 10, 'recurring' => true],
            ['handle' => 'eco-products', 'name' => 'Eco products', 'price' => 10, 'perUnit' => false, 'maxQty' => 1, 'recurring' => true],
            ['handle' => 'supplies-by-client', 'name' => 'Supplies provided by client', 'price' => -10, 'perUnit' => false, 'maxQty' => 1, 'recurring' => true],
        ],
    ];
}
function cfg(array $overrides = []): array
{
    return array_merge(baseConfig(), $overrides);
}
function workedInput(array $overrides = []): array
{
    return array_merge([
        'cleanTypeHandle' => 'regular', 'frequencyHandle' => 'every-2-weeks',
        'conditionHandle' => 'standard', 'bedrooms' => 3, 'bathrooms' => 2,
        'extras' => [['handle' => 'inside-oven'], ['handle' => 'inside-fridge']],
        'petCount' => 1, 'distanceMiles' => 6, 'parking' => 'free',
        'preferredDate' => '2027-01-06',
    ], $overrides);
}
function calc(array $config, array $input): array
{
    return HCQD::calculate($config, $input, '2027-01-01');
}

// ---- Config validation ----
eq(HCQD::validateConfig(cfg()), [], 'valid config has no errors');
check(HCQD::validateConfig(cfg(['businessName' => ''])) !== [], 'empty business name rejected');
check(HCQD::validateConfig(cfg(['businessName' => str_repeat('a', 81)])) !== [], 'long business name rejected');
check(HCQD::validateConfig(cfg(['currencySymbol' => ''])) !== [], 'empty currency symbol rejected');
check(HCQD::validateConfig(cfg(['currencySymbol' => '123456'])) !== [], 'long currency symbol rejected');
check(HCQD::validateConfig(cfg(['currencyCode' => 'US'])) !== [], 'short currency code rejected');
eq(HCQD::validateConfig(cfg(['currencyCode' => 'usd'])), [], 'lowercase currency code allowed');
check(HCQD::validateConfig(cfg(['whatsappNumber' => 'call-me'])) !== [], 'bad whatsapp rejected');
eq(HCQD::validateConfig(cfg(['whatsappNumber' => ''])), [], 'blank whatsapp allowed');
check(HCQD::validateConfig(cfg(['enquiryEmail' => 'not-an-email'])) !== [], 'bad email rejected');
check(HCQD::validateConfig(cfg(['leadTimeDays' => -1])) !== [], 'negative lead time rejected');
check(HCQD::validateConfig(cfg(['leadTimeDays' => 31])) !== [], 'lead time 31 rejected');
check(HCQD::validateConfig(cfg(['leadTimeDays' => 2.5])) !== [], 'fractional lead time rejected');
check(HCQD::validateConfig(cfg(['quoteValidityDays' => 0])) !== [], 'validity 0 rejected');
check(HCQD::validateConfig(cfg(['quoteValidityDays' => 91])) !== [], 'validity 91 rejected');
check(HCQD::validateConfig(cfg(['basePrice' => -1])) !== [], 'negative base price rejected');
check(HCQD::validateConfig(cfg(['pricePerBedroom' => 'abc'])) !== [], 'non-numeric bedroom price rejected');
check(HCQD::validateConfig(cfg(['minimumCharge' => -5])) !== [], 'negative minimum rejected');
check(HCQD::validateConfig(cfg(['includedSqft' => -1])) !== [], 'negative included sqft rejected');
check(HCQD::validateConfig(cfg(['includedSqft' => 100001])) !== [], 'huge included sqft rejected');
check(HCQD::validateConfig(cfg(['freeMiles' => 40, 'maxMiles' => 30])) !== [], 'free miles above max rejected');
eq(HCQD::validateConfig(cfg(['maxMiles' => 0])), [], 'max miles 0 (no limit) allowed');
check(HCQD::validateConfig(cfg(['roundTo' => 2])) !== [], 'roundTo 2 rejected');
eq(HCQD::validateConfig(cfg(['roundTo' => 5])), [], 'roundTo 5 allowed');
check(HCQD::validateConfig(cfg(['roundTo' => 'x'])) !== [], 'roundTo text rejected');
check(HCQD::validateConfig(cfg(['weekendSurchargePercent' => 101])) !== [], 'weekend 101 rejected');
check(HCQD::validateConfig(cfg(['depositPercent' => 101])) !== [], 'deposit 101 rejected');
check(HCQD::validateConfig(cfg(['depositPercent' => -1])) !== [], 'deposit -1 rejected');
check(HCQD::validateConfig(cfg(['taxPercent' => 31])) !== [], 'tax 31 rejected');
check(HCQD::validateConfig(cfg(['firstVisitMultiplier' => 0.4])) !== [], 'first-visit multiplier 0.4 rejected');
check(HCQD::validateConfig(cfg(['firstVisitMultiplier' => 3.1])) !== [], 'first-visit multiplier 3.1 rejected');
eq(HCQD::validateConfig(cfg(['firstVisitMultiplier' => 3])), [], 'first-visit multiplier 3 allowed');
check(HCQD::validateConfig(cfg(['oneTimeUsesFirstVisitMultiplier' => 'yes'])) !== [], 'string boolean flag rejected');
check(HCQD::validateConfig(cfg(['conditionEnabled' => 1])) !== [], 'integer boolean flag rejected');
check(HCQD::validateConfig(cfg(['blackoutDates' => ['2027-02-30']])) !== [], 'Feb 30 blackout rejected');
check(HCQD::validateConfig(cfg(['blackoutDates' => '2027-01-06'])) !== [], 'non-list blackouts rejected');
check(HCQD::validateConfig(cfg(['cleanTypes' => []])) !== [], 'no clean types rejected');
$dupTypes = baseConfig()['cleanTypes'];
$dupTypes[] = $dupTypes[0];
check(HCQD::validateConfig(cfg(['cleanTypes' => $dupTypes])) !== [], 'duplicate clean type handle rejected');
$badSlug = baseConfig()['cleanTypes'];
$badSlug[0]['handle'] = 'Regular Clean';
check(HCQD::validateConfig(cfg(['cleanTypes' => $badSlug])) !== [], 'bad clean type slug rejected');
$badMult = baseConfig()['cleanTypes'];
$badMult[0]['multiplier'] = 0.4;
check(HCQD::validateConfig(cfg(['cleanTypes' => $badMult])) !== [], 'clean type multiplier 0.4 rejected');
$badMult[0]['multiplier'] = 3.1;
check(HCQD::validateConfig(cfg(['cleanTypes' => $badMult])) !== [], 'clean type multiplier 3.1 rejected');
$badFlag = baseConfig()['cleanTypes'];
$badFlag[0]['frequencyAllowed'] = 'yes';
check(HCQD::validateConfig(cfg(['cleanTypes' => $badFlag])) !== [], 'string frequencyAllowed rejected');
check(HCQD::validateConfig(cfg(['frequencies' => []])) !== [], 'no frequencies rejected');
$dupFreq = baseConfig()['frequencies'];
$dupFreq[] = $dupFreq[1];
check(HCQD::validateConfig(cfg(['frequencies' => $dupFreq])) !== [], 'duplicate frequency handle rejected');
$badDiscount = baseConfig()['frequencies'];
$badDiscount[1]['discountPercent'] = 61;
check(HCQD::validateConfig(cfg(['frequencies' => $badDiscount])) !== [], 'discount 61 rejected');
$badDiscount[1]['discountPercent'] = -1;
check(HCQD::validateConfig(cfg(['frequencies' => $badDiscount])) !== [], 'discount -1 rejected');
$badRecurring = baseConfig()['frequencies'];
$badRecurring[1]['recurring'] = 'yes';
check(HCQD::validateConfig(cfg(['frequencies' => $badRecurring])) !== [], 'string recurring rejected');
check(HCQD::validateConfig(cfg(['conditions' => []])) !== [], 'conditions enabled but empty rejected');
eq(HCQD::validateConfig(cfg(['conditionEnabled' => false, 'conditions' => []])), [], 'conditions disabled and empty allowed');
$dupCond = baseConfig()['conditions'];
$dupCond[] = $dupCond[0];
check(HCQD::validateConfig(cfg(['conditions' => $dupCond])) !== [], 'duplicate condition handle rejected');
$badCond = baseConfig()['conditions'];
$badCond[0]['multiplier'] = 0;
check(HCQD::validateConfig(cfg(['conditions' => $badCond])) !== [], 'condition multiplier 0 rejected');
$dupExtra = baseConfig()['extras'];
$dupExtra[] = $dupExtra[0];
check(HCQD::validateConfig(cfg(['extras' => $dupExtra])) !== [], 'duplicate extra handle rejected');
$zeroExtra = baseConfig()['extras'];
$zeroExtra[0]['price'] = 0;
check(HCQD::validateConfig(cfg(['extras' => $zeroExtra])) !== [], 'zero-price extra rejected');
eq(HCQD::validateConfig(cfg()), [], 'negative-price extra in defaults allowed');
$badQty = baseConfig()['extras'];
$badQty[0]['maxQty'] = 0;
check(HCQD::validateConfig(cfg(['extras' => $badQty])) !== [], 'extra maxQty 0 rejected');
$badQty[0]['maxQty'] = 101;
check(HCQD::validateConfig(cfg(['extras' => $badQty])) !== [], 'extra maxQty 101 rejected');
$badPerUnit = baseConfig()['extras'];
$badPerUnit[0]['perUnit'] = 'yes';
check(HCQD::validateConfig(cfg(['extras' => $badPerUnit])) !== [], 'string perUnit rejected');
$badRef = baseConfig()['extras'];
$badRef[0]['cleanTypes'] = ['no-such-type'];
check(HCQD::validateConfig(cfg(['extras' => $badRef])) !== [], 'extra unknown clean type ref rejected');
$manyExtras = [];
for ($i = 0; $i < 31; $i++) {
    $manyExtras[] = ['handle' => 'extra-' . $i, 'name' => 'Extra ' . $i, 'price' => 5];
}
check(HCQD::validateConfig(cfg(['extras' => $manyExtras])) !== [], '31 extras rejected');
check(HCQD::validateConfig(cfg(['disclaimerText' => str_repeat('a', 1001)])) !== [], 'long disclaimer rejected');
$noName = baseConfig()['extras'];
$noName[0]['name'] = '';
check(HCQD::validateConfig(cfg(['extras' => $noName])) !== [], 'extra without name rejected');
check(HCQD::validateConfig([]) !== [], 'empty config rejected');

// ---- Worked example (research spec) ----
$r = calc(cfg(), workedInput());
eq($r['ok'], true, 'worked example ok');
eq($r['errors'], [], 'worked example no errors');
eq($r['warnings'], [], 'worked example no warnings');
eq($r['contactRequired'], false, 'worked example not contact state');
eq($r['reference'], 'HC-20270106-3B2BA-regular', 'worked example reference');
eq($r['estimateValidUntil'], '2027-01-15', 'worked example valid until');
approx($r['homeBase'], 205, 'worked home base 70+75+60');
approx($r['homeAfterMultipliers'], 205, 'worked home after multipliers');
approx($r['frequencyDiscountAmount'], 30.75, 'worked discount amount');
approx($r['discountedHome'], 174.25, 'worked discounted home');
approx($r['firstVisitHome'], 243.95, 'worked first-visit home 174.25x1.4');
approx($r['firstExtrasTotal'], 60, 'worked first extras oven+fridge');
approx($r['recurringExtrasTotal'], 0, 'worked recurring extras drop off');
approx($r['petFeeTotal'], 20, 'worked pet fee');
approx($r['travelFee'], 0, 'worked travel within free miles');
approx($r['parkingFeeTotal'], 0, 'worked parking free');
approx($r['firstVisitSubtotal'], 323.95, 'worked first subtotal');
approx($r['recurringSubtotal'], 194.25, 'worked recurring subtotal');
approx($r['firstVisitTotal'], 323.95, 'worked FIRST VISIT 323.95');
approx($r['recurringTotal'], 194.25, 'worked RECURRING 194.25');
approx($r['total'], 323.95, 'worked total alias');
approx($r['deposit'], 80.99, 'worked DEPOSIT 80.99');
approx($r['balance'], 242.96, 'worked balance 242.96');
eq($r['isRecurring'], true, 'worked is recurring');
eq($r['forcedOneTime'], false, 'worked not forced one-time');
eq($r['isWeekend'], false, 'worked date is Wednesday');
approx($r['taxFirst'], 0, 'worked tax off');
contains($r['enquiryText'], 'Home cleaning estimate — BrightNest Home Cleaning', 'enquiry title line');
contains($r['enquiryText'], 'Reference: HC-20270106-3B2BA-regular', 'enquiry reference line');
contains($r['enquiryText'], 'Estimate valid until: 2027-01-15', 'enquiry validity line');
contains($r['enquiryText'], 'Clean type: Regular clean · Every 2 weeks (-15%)', 'enquiry clean type line');
contains($r['enquiryText'], 'Home: 3 bedrooms, 2 bathrooms', 'enquiry home line');
contains($r['enquiryText'], 'Extras: Inside oven (first visit only), Inside fridge (first visit only)', 'enquiry extras line');
contains($r['enquiryText'], 'Pets in home: Yes (1)', 'enquiry pets line');
contains($r['enquiryText'], 'Travel: 6 miles (within free area) · Parking: Free on street', 'enquiry travel line');
contains($r['enquiryText'], 'Preferred date: 2027-01-06 (subject to availability)', 'enquiry date line');
contains($r['enquiryText'], 'First visit: $323.95 · Then per visit: $194.25', 'enquiry totals line');
contains($r['enquiryText'], 'Deposit to confirm: $80.99 · Balance: $242.96', 'enquiry deposit line');
contains($r['enquiryText'], 'No booking or payment has been taken.', 'enquiry disclaimer');
notContains($r['enquiryText'], 'Condition:', 'standard condition not in enquiry');
check(str_starts_with((string)$r['whatsappUrl'], 'https://wa.me/447700900123?text='), 'whatsapp digits-only URL');
check(str_starts_with((string)$r['mailtoUrl'], 'mailto:hello@brightnest.example?subject='), 'mailto URL');
contains((string)$r['mailtoUrl'], 'HC-20270106-3B2BA-regular', 'mailto subject has reference');

// Recurring extras variant (README FAQ): oven/fridge recurring.
$recExtras = baseConfig()['extras'];
$recExtras[0]['recurring'] = true;
$recExtras[1]['recurring'] = true;
$r = calc(cfg(['extras' => $recExtras]), workedInput());
approx($r['recurringTotal'], 254.25, 'recurring extras variant 254.25');
approx($r['firstVisitTotal'], 323.95, 'recurring extras first visit unchanged');

// ---- One-time and clean types ----
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time']));
approx($r['firstVisitTotal'], 285, 'one-time total 205+60+20');
eq($r['recurringTotal'], null, 'one-time has no recurring total');
approx($r['deposit'], 71.25, 'one-time deposit');
approx($r['balance'], 213.75, 'one-time balance');
contains($r['enquiryText'], 'Total: $285.00 USD', 'one-time enquiry total line');
notContains($r['enquiryText'], 'Then per visit', 'one-time enquiry has no per-visit line');
$r = calc(cfg(['oneTimeUsesFirstVisitMultiplier' => true]), workedInput(['frequencyHandle' => 'one-time']));
approx($r['firstVisitTotal'], 367, 'one-time with first-visit multiplier 287+80');
$r = calc(cfg(), workedInput(['cleanTypeHandle' => 'deep', 'frequencyHandle' => 'weekly',
    'extras' => [], 'petCount' => 0]));
approx($r['homeAfterMultipliers'], 307.5, 'deep home 205x1.5');
approx($r['discountedHome'], 246, 'deep weekly discounted');
approx($r['firstVisitTotal'], 344.4, 'deep weekly first visit');
approx($r['recurringTotal'], 246, 'deep weekly recurring');
$r = calc(cfg(), workedInput(['cleanTypeHandle' => 'end-of-tenancy',
    'frequencyHandle' => 'weekly', 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 369, 'end-of-tenancy forced one-time total 205x1.8');
eq($r['forcedOneTime'], true, 'end-of-tenancy forced flag');
eq($r['isRecurring'], false, 'end-of-tenancy not recurring');
approx($r['frequency']['discountPercent'], 0, 'forced one-time discount zero');
check($r['warnings'] !== [], 'forced one-time warning present');
contains($r['enquiryText'], 'Clean type: End-of-tenancy / move-in-out · One-time', 'forced enquiry line');
approx($r['deposit'], 92.25, 'end-of-tenancy deposit');
$r = calc(cfg(), workedInput(['cleanTypeHandle' => 'post-construction',
    'frequencyHandle' => 'one-time', 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 369, 'post-construction total');
eq($r['warnings'], [], 'forced with one-time selected has no warning');
$r = calc(cfg(), workedInput(['cleanTypeHandle' => 'after-party',
    'frequencyHandle' => 'weekly', 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 298.48, 'after-party weekly first visit');
approx($r['recurringTotal'], 213.2, 'after-party weekly recurring');

// ---- Home size ----
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'bedrooms' => 0,
    'bathrooms' => 0.5, 'extras' => [], 'petCount' => 0]));
approx($r['homeBase'], 85, 'studio home base 70+15');
approx($r['firstVisitTotal'], 100, 'studio minimum charge applies');
eq($r['minimumAppliedFirst'], true, 'minimum applied flag');
contains($r['enquiryText'], 'Home: Studio, 0.5 bathrooms', 'studio enquiry line');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'bedrooms' => 1,
    'bathrooms' => 1.5, 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 140, 'half bathroom pricing 70+25+45');
contains($r['reference'], '1B1.5BA', 'half bathroom reference');
$sqftCfg = cfg(['includedSqft' => 1000, 'pricePerSqftOver' => 0.05]);
$r = calc($sqftCfg, workedInput(['frequencyHandle' => 'one-time', 'sqft' => 1400,
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 225, 'sqft over included charged');
contains($r['enquiryText'], '1,400 sqft', 'sqft enquiry line');
$r = calc($sqftCfg, workedInput(['frequencyHandle' => 'one-time', 'sqft' => 800,
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'sqft below included not charged');
$r = calc($sqftCfg, workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'sqft omitted not charged');
eq($r['sqft'], null, 'sqft omitted is null');
$r = calc($sqftCfg, workedInput(['frequencyHandle' => 'one-time', 'sqft' => 200000,
    'extras' => [], 'petCount' => 0]));
eq($r['sqft'], 100000, 'huge sqft clamped');
check($r['warnings'] !== [], 'sqft clamp warning');
approx($r['homeBase'], 5155, 'clamped sqft home base');

// ---- Condition ----
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'conditionHandle' => 'heavy',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 256.25, 'heavy condition 205x1.25');
contains($r['enquiryText'], 'Condition: Heavy soiling', 'heavy condition in enquiry');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'conditionHandle' => 'light',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 194.75, 'light condition 205x0.95');
$r = calc(cfg(['conditionEnabled' => false]), workedInput(['frequencyHandle' => 'one-time',
    'conditionHandle' => 'heavy', 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'condition disabled ignores selection');
eq($r['condition'], null, 'condition disabled is null');
$r = calc(cfg(), workedInput(['conditionHandle' => 'filthy']));
eq($r['ok'], false, 'unknown condition rejected');
$noCondition = workedInput(['frequencyHandle' => 'one-time', 'extras' => [], 'petCount' => 0]);
unset($noCondition['conditionHandle']);
$r = calc(cfg(), $noCondition);
approx($r['firstVisitTotal'], 205, 'condition defaults to standard');

// ---- Frequency ladder (discount on home only) ----
foreach ([['weekly', 164], ['every-3-weeks', 180.4], ['every-4-weeks', 184.5]] as [$handle, $expected]) {
    $r = calc(cfg(), workedInput(['frequencyHandle' => $handle, 'extras' => [], 'petCount' => 0]));
    approx($r['discountedHome'], $expected, "frequency $handle discounted home");
    approx($r['recurringTotal'], $expected, "frequency $handle recurring total");
}
$r = calc(cfg(), workedInput(['extras' => [], 'petCount' => 0, 'distanceMiles' => 16,
    'parking' => 'paid']));
approx($r['firstVisitTotal'], 267.95, 'travel/parking not discounted first visit');
approx($r['recurringTotal'], 198.25, 'travel/parking not discounted recurring');

// ---- Extras ----
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'petCount' => 0,
    'extras' => [['handle' => 'ironing', 'qty' => 3], ['handle' => 'laundry-load', 'qty' => 2]]]));
approx($r['firstVisitTotal'], 295, 'per-unit extras qty pricing');
contains($r['enquiryText'], 'Ironing (per hour) x 3', 'extra qty in enquiry');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'petCount' => 0,
    'extras' => [['handle' => 'ironing', 'qty' => 99]]]));
approx($r['firstExtrasTotal'], 160, 'extra qty capped at maxQty');
check($r['warnings'] !== [], 'qty cap warning');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'petCount' => 0,
    'extras' => [['handle' => 'ironing', 'qty' => 2], ['handle' => 'ironing', 'qty' => 3]]]));
approx($r['firstExtrasTotal'], 100, 'duplicate extra lines merged');
eq(count($r['extraLines']), 1, 'merged extra is one line');
eq(calc(cfg(), workedInput(['extras' => [['handle' => 'ironing', 'qty' => 0]]]))['ok'], false, 'extra qty 0 rejected');
eq(calc(cfg(), workedInput(['extras' => [['handle' => 'ironing', 'qty' => 1.5]]]))['ok'], false, 'extra qty 1.5 rejected');
eq(calc(cfg(), workedInput(['extras' => [['handle' => 'nope']]]))['ok'], false, 'unknown extra rejected');
eq(calc(cfg(), workedInput(['extras' => 'inside-oven']))['ok'], false, 'non-list extras rejected');
$tooMany = [];
for ($i = 0; $i < 51; $i++) {
    $tooMany[] = ['handle' => 'eco-products'];
}
eq(calc(cfg(), workedInput(['extras' => $tooMany]))['ok'], false, '51 extra lines rejected');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'petCount' => 0,
    'extras' => [['handle' => 'supplies-by-client']]]));
approx($r['firstVisitTotal'], 195, 'negative extra reduces total');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'bedrooms' => 0,
    'bathrooms' => 0.5, 'petCount' => 0, 'extras' => [['handle' => 'supplies-by-client']]]));
approx($r['firstVisitTotal'], 100, 'negative extra cannot go below minimum');
$r = calc(cfg(), workedInput(['petCount' => 0, 'extras' => [['handle' => 'supplies-by-client']]]));
approx($r['firstVisitTotal'], 233.95, 'negative extra recurring first visit');
approx($r['recurringTotal'], 164.25, 'negative extra recurring per visit');
$restricted = baseConfig()['extras'];
$restricted[0]['cleanTypes'] = ['deep'];
eq(calc(cfg(['extras' => $restricted]), workedInput())['ok'], false, 'restricted extra rejected for regular');
$r = calc(cfg(['extras' => $restricted]), workedInput(['cleanTypeHandle' => 'deep',
    'frequencyHandle' => 'one-time', 'petCount' => 0,
    'extras' => [['handle' => 'inside-oven']]]));
approx($r['firstVisitTotal'], 342.5, 'restricted extra allowed for deep');

// ---- Pets, travel, parking ----
$r = calc(cfg(), workedInput(['petCount' => 0]));
approx($r['petFeeTotal'], 0, 'no pets no fee');
contains($r['enquiryText'], 'Pets in home: No', 'no pets enquiry line');
$r = calc(cfg(['petCountFee' => 5]), workedInput(['petCount' => 3]));
approx($r['petFeeTotal'], 30, 'pet fee plus per-extra-pet');
eq(calc(cfg(), workedInput(['petCount' => -1]))['ok'], false, 'negative pets rejected');
eq(calc(cfg(), workedInput(['petCount' => 1.5]))['ok'], false, 'fractional pets rejected');
$r = calc(cfg(), workedInput(['petCount' => 99]));
check($r['warnings'] !== [], 'pets clamp warning');
approx($r['petFeeTotal'], 20, 'clamped pets fee');
$r = calc(cfg(), workedInput(['distanceMiles' => 10]));
approx($r['travelFee'], 0, 'distance exactly at free miles');
$r = calc(cfg(), workedInput(['distanceMiles' => 16]));
approx($r['travelFee'], 9, 'travel beyond free miles');
contains($r['enquiryText'], '6 miles beyond free area: $9.00', 'travel enquiry line');
$r = calc(cfg(), workedInput(['distanceMiles' => 30]));
eq($r['contactRequired'], false, 'distance exactly at max still quoted');
approx($r['travelFee'], 30, 'travel at max miles');
$r = calc(cfg(), workedInput(['distanceMiles' => 31]));
eq($r['ok'], true, 'beyond max miles is contact state, not error');
eq($r['contactRequired'], true, 'beyond max miles contact required');
eq($r['firstVisitTotal'], null, 'contact state has no first total');
eq($r['recurringTotal'], null, 'contact state has no recurring total');
eq($r['deposit'], null, 'contact state has no deposit');
contains($r['enquiryText'], 'beyond our usual travel area', 'contact state enquiry line');
notContains($r['enquiryText'], 'First visit:', 'contact state shows no fake quote');
check($r['whatsappUrl'] !== null, 'contact state still sendable on WhatsApp');
$r = calc(cfg(['maxMiles' => 0]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0, 'distanceMiles' => 100]));
approx($r['firstVisitTotal'], 340, 'no max miles quotes far travel');
eq(calc(cfg(), workedInput(['distanceMiles' => -1]))['ok'], false, 'negative distance rejected');
eq(calc(cfg(), workedInput(['distanceMiles' => 'abc']))['ok'], false, 'text distance rejected');
$r = calc(cfg(), workedInput(['distanceMiles' => 2000]));
eq($r['contactRequired'], true, 'huge distance clamped into contact state');
check($r['warnings'] !== [], 'distance clamp warning');
$r = calc(cfg(), workedInput(['parking' => 'paid']));
approx($r['parkingFeeTotal'], 15, 'paid parking fee');
contains($r['enquiryText'], 'Parking: Paid parking ($15.00)', 'paid parking enquiry line');
$r = calc(cfg(), workedInput(['parking' => 'none-available']));
approx($r['parkingFeeTotal'], 15, 'no parking fee');
eq(calc(cfg(), workedInput(['parking' => 'garage']))['ok'], false, 'unknown parking rejected');

// ---- Weekend, minimum, rounding, tax, deposit ----
$r = calc(cfg(['weekendSurchargePercent' => 10]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0, 'preferredDate' => '2027-01-09']));
eq($r['isWeekend'], true, 'Saturday detected');
approx($r['weekendSurchargeFirst'], 20.5, 'weekend surcharge amount');
approx($r['firstVisitTotal'], 225.5, 'weekend total');
contains($r['enquiryText'], 'Weekend surcharge (10%) included.', 'weekend enquiry line');
$r = calc(cfg(['weekendSurchargePercent' => 10]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0, 'preferredDate' => '2027-01-10']));
approx($r['firstVisitTotal'], 225.5, 'Sunday surcharge too');
$r = calc(cfg(['weekendSurchargePercent' => 10]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'weekday no surcharge');
$r = calc(cfg(), workedInput(['frequencyHandle' => 'one-time', 'extras' => [],
    'petCount' => 0, 'preferredDate' => '2027-01-09']));
approx($r['firstVisitTotal'], 205, 'weekend surcharge off by default');
$r = calc(cfg(['roundTo' => 5, 'basePrice' => 71]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'round to 5 down');
$r = calc(cfg(['roundTo' => 5, 'basePrice' => 73]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 210, 'round to 5 up');
$r = calc(cfg(['roundTo' => 5, 'minimumCharge' => 102]), workedInput(['frequencyHandle' => 'one-time',
    'bedrooms' => 0, 'bathrooms' => 0.5, 'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 105, 'rounding never below minimum');
$r = calc(cfg(['roundTo' => 1, 'basePrice' => 70.4]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 205, 'round to 1');
$r = calc(cfg(['taxPercent' => 10]), workedInput(['frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
approx($r['taxFirst'], 20.5, 'tax amount one-time');
approx($r['firstVisitTotal'], 225.5, 'tax total one-time');
$r = calc(cfg(['taxPercent' => 10]), workedInput());
approx($r['taxFirst'], 32.4, 'tax first visit half-up');
approx($r['firstVisitTotal'], 356.35, 'tax first visit total');
approx($r['taxRecurring'], 19.43, 'tax recurring half-up');
approx($r['recurringTotal'], 213.68, 'tax recurring total');
approx($r['deposit'], 89.09, 'deposit on tax-inclusive total');
contains($r['enquiryText'], 'Tax (10%): $32.40 first visit, $19.43 per visit after (included in totals)', 'tax enquiry line');
$r = calc(cfg(['depositPercent' => 0]), workedInput());
approx($r['deposit'], 0, 'deposit 0 percent');
approx($r['balance'], 323.95, 'deposit 0 balance is total');
notContains($r['enquiryText'], 'Deposit to confirm', 'deposit 0 enquiry omits line');
$r = calc(cfg(['depositPercent' => 100]), workedInput());
approx($r['deposit'], 323.95, 'deposit 100 percent');
approx($r['balance'], 0, 'deposit 100 balance zero');

// ---- Dates ----
$r = calc(cfg(), workedInput(['preferredDate' => '2027-01-02']));
eq($r['ok'], true, 'inside lead time still sendable');
check($r['warnings'] !== [], 'inside lead time warning');
contains($r['enquiryText'], 'inside our usual 2-day lead time', 'lead time flagged in enquiry');
$r = calc(cfg(['blackoutDates' => ['2027-01-06']]), workedInput());
eq($r['ok'], true, 'blackout date still sendable');
contains($r['enquiryText'], 'a day we are usually closed', 'blackout flagged in enquiry');
$r = calc(cfg(), workedInput(['preferredDate' => '2026-12-31']));
contains($r['enquiryText'], 'that date has already passed', 'past date flagged');
$r = calc(cfg(), workedInput(['preferredDate' => '2028-01-02']));
contains($r['enquiryText'], 'more than a year ahead', 'far date flagged');
$r = calc(cfg(), workedInput(['preferredDate' => '2027-01-03']));
eq($r['warnings'], [], 'exactly at lead time no warning');
eq(calc(cfg(), workedInput(['preferredDate' => '2027-02-30']))['ok'], false, 'Feb 30 rejected');
eq(calc(cfg(), workedInput(['preferredDate' => '2027-02-29']))['ok'], false, 'non-leap Feb 29 rejected');
eq(calc(cfg(), workedInput(['preferredDate' => '2028-02-29']))['ok'], true, 'leap Feb 29 accepted');
eq(calc(cfg(), workedInput(['preferredDate' => '06/01/2027']))['ok'], false, 'wrong date format rejected');
$noDate = workedInput();
unset($noDate['preferredDate']);
eq(calc(cfg(), $noDate)['ok'], false, 'missing date rejected');
$r = calc(cfg(['quoteValidityDays' => 7]), workedInput());
eq($r['estimateValidUntil'], '2027-01-08', 'validity days honoured');

// ---- Input edges ----
eq(calc(cfg(), workedInput(['bedrooms' => -1]))['ok'], false, 'negative bedrooms rejected');
eq(calc(cfg(), workedInput(['bedrooms' => 2.5]))['ok'], false, 'fractional bedrooms rejected');
eq(calc(cfg(), workedInput(['bedrooms' => true]))['ok'], false, 'boolean bedrooms rejected');
eq(calc(cfg(), workedInput(['bedrooms' => null]))['ok'], false, 'null bedrooms rejected');
$r = calc(cfg(), workedInput(['bedrooms' => 99, 'frequencyHandle' => 'one-time',
    'extras' => [], 'petCount' => 0]));
eq($r['bedrooms'], 20, 'bedrooms clamped at 20');
approx($r['homeBase'], 630, 'clamped bedrooms home base');
$r = calc(cfg(), workedInput(['bedrooms' => '3', 'bathrooms' => '2']));
approx($r['firstVisitTotal'], 323.95, 'string numbers from widget accepted');
eq(calc(cfg(), workedInput(['bathrooms' => 0]))['ok'], false, 'zero bathrooms rejected');
eq(calc(cfg(), workedInput(['bathrooms' => 1.3]))['ok'], false, 'bathrooms 1.3 rejected');
eq(calc(cfg(), workedInput(['bathrooms' => -1]))['ok'], false, 'negative bathrooms rejected');
eq(calc(cfg(), workedInput(['bathrooms' => true]))['ok'], false, 'boolean bathrooms rejected');
$r = calc(cfg(), workedInput(['bathrooms' => 99]));
eq($r['bathrooms'], 15.0, 'bathrooms clamped at 15');
check($r['warnings'] !== [], 'bathrooms clamp warning');
eq(calc(cfg(), workedInput(['cleanTypeHandle' => 'spring']))['ok'], false, 'unknown clean type rejected');
$noClean = workedInput();
unset($noClean['cleanTypeHandle']);
eq(calc(cfg(), $noClean)['ok'], false, 'missing clean type rejected');
eq(calc(cfg(), workedInput(['frequencyHandle' => 'daily']))['ok'], false, 'unknown frequency rejected');
$noFreq = workedInput(['extras' => [], 'petCount' => 0]);
unset($noFreq['frequencyHandle']);
$r = calc(cfg(), $noFreq);
approx($r['firstVisitTotal'], 205, 'frequency defaults to one-time');
$r = HCQD::calculate(cfg(), ['cleanTypeHandle' => [], 'bedrooms' => 'x',
    'bathrooms' => [], 'preferredDate' => 42, 'extras' => 'no'], '2027-01-01');
eq($r['ok'], false, 'wrong-type input rejected without exception');
check($r['errors'] !== [], 'wrong-type input has errors');
eq(HCQD::calculate([], workedInput(), '2027-01-01')['ok'], false, 'bad config rejected');
eq(HCQD::calculate(cfg(), workedInput(), 'not-a-date')['ok'], false, 'bad reference date rejected');

// ---- XSS-ish strings, reference determinism, helpers ----
$xssCfg = cfg(['businessName' => '<script>alert(1)</script>']);
$r = calc($xssCfg, workedInput());
contains($r['enquiryText'], '<script>alert(1)</script>', 'business name raw in plain-text enquiry');
notContains((string)$r['whatsappUrl'], '<script>', 'whatsapp URL encodes markup');
contains((string)$r['whatsappUrl'], '%3Cscript%3E', 'whatsapp URL percent-encodes');
notContains((string)$r['mailtoUrl'], '<script>', 'mailto encodes markup');
$a = calc(cfg(), workedInput());
$b = calc(cfg(), workedInput(['extras' => [['handle' => 'inside-fridge'], ['handle' => 'inside-oven']]]));
eq($a['reference'], $b['reference'], 'reference independent of extra order');
approx($a['firstVisitTotal'], $b['firstVisitTotal'], 'totals independent of extra order');
$c = calc(cfg(), workedInput(['bedrooms' => 4]));
check($a['reference'] !== $c['reference'], 'reference changes with bedrooms');
eq(HCQD::formatMoney('$', 1234.5), '$1,234.50', 'formatMoney thousands');
eq(HCQD::formatMoney('$', -10), '-$10.00', 'formatMoney negative');
eq(HCQD::formatMoney('£', 99.999), '£100.00', 'formatMoney rounding');
eq(HCQD::isValidDate('2028-02-29'), true, 'isValidDate leap day');
eq(HCQD::isValidDate('2027-02-29'), false, 'isValidDate non-leap');
eq(HCQD::addDays('2027-12-31', 1), '2028-01-01', 'addDays across year');
eq(HCQD::addDays('2028-02-28', 1), '2028-02-29', 'addDays leap February');
eq(HCQD::addDays('2027-02-28', 1), '2027-03-01', 'addDays non-leap February');
eq(HCQD::isWeekend('2027-01-09'), true, 'isWeekend Saturday');
eq(HCQD::isWeekend('2027-01-10'), true, 'isWeekend Sunday');
eq(HCQD::isWeekend('2027-01-11'), false, 'isWeekend Monday');
$r = calc(cfg(['firstVisitMultiplier' => 1]), workedInput(['extras' => [], 'petCount' => 0]));
approx($r['firstVisitTotal'], 174.25, 'first-visit multiplier 1 first visit');
approx($r['recurringTotal'], 174.25, 'first-visit multiplier 1 recurring');

echo "PHP: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
