<?php

namespace georgecstead\homecleaningquotedesk\services;

/**
 * Home Cleaning Quote Desk core logic — pure PHP, no Craft dependency,
 * mirrored exactly by the frontend JS
 * (src/assets/dist/home-cleaning-quote-desk.js) and parity-tested in
 * tests/run.php + tests/run.js.
 *
 * Builds a priced home-cleaning *estimate enquiry* only: no payment is
 * taken, no booking or slot is reserved, no cleaner is assigned, no
 * recurring schedule is created and no visitor data is stored. The
 * business confirms the final price after checking the home.
 */
class HomeCleaningQuoteDesk
{
    public const PARKING_OPTIONS = ['free', 'paid', 'none-available'];
    public const MAX_NAME_LENGTH = 80;
    public const MAX_EXTRA_LINES = 50;
    public const MAX_BEDROOMS = 20;
    public const MAX_BATHROOMS = 15;
    public const MAX_SQFT = 100000;
    public const MAX_MILES = 1000;
    public const MAX_PETS = 20;

    /** @return string[] config errors (empty = valid) */
    public static function validateConfig(array $config): array
    {
        $errors = [];

        $businessName = self::cleanText($config['businessName'] ?? null);
        if ($businessName === null || $businessName === '' || self::len($businessName) > self::MAX_NAME_LENGTH) {
            $errors[] = 'Business name is required (max ' . self::MAX_NAME_LENGTH . ' characters).';
        }
        $symbol = self::cleanText($config['currencySymbol'] ?? null);
        if ($symbol === null || $symbol === '' || self::len($symbol) > 5) {
            $errors[] = 'Currency symbol is required (max 5 characters).';
        }
        $code = self::cleanText($config['currencyCode'] ?? null);
        if ($code === null || !preg_match('/^[A-Za-z]{3}$/', $code)) {
            $errors[] = 'Currency code must be a 3-letter ISO code.';
        }
        $whatsapp = self::cleanText($config['whatsappNumber'] ?? '');
        if ($whatsapp === null || ($whatsapp !== '' && !preg_match('/^\+?[0-9\s\-()]{7,20}$/', $whatsapp))) {
            $errors[] = 'WhatsApp number must be 7-20 characters of digits, spaces, +, - or parentheses.';
        }
        $email = self::cleanText($config['enquiryEmail'] ?? '');
        if ($email === null || ($email !== '' && !self::isEmail($email))) {
            $errors[] = 'Enquiry email must be a valid email address.';
        }

        if (!self::isIntIn($config['leadTimeDays'] ?? null, 0, 30)) {
            $errors[] = 'Lead time must be a whole number of days between 0 and 30.';
        }
        if (!self::isIntIn($config['quoteValidityDays'] ?? null, 1, 90)) {
            $errors[] = 'Quote validity must be a whole number of days between 1 and 90.';
        }
        foreach ([
            'basePrice' => 'Base price',
            'pricePerBedroom' => 'Price per bedroom',
            'pricePerBathroom' => 'Price per bathroom',
            'pricePerSqftOver' => 'Price per sqft over the included amount',
            'minimumCharge' => 'Minimum charge',
            'petFee' => 'Pet fee',
            'petCountFee' => 'Fee per extra pet',
            'pricePerMile' => 'Price per mile',
            'parkingFee' => 'Parking fee',
        ] as $key => $label) {
            if (!self::isMoney($config[$key] ?? null) || (float)$config[$key] < 0) {
                $errors[] = $label . ' must be a number between 0 and 100000.';
            }
        }
        if (!self::isIntIn($config['includedSqft'] ?? null, 0, self::MAX_SQFT)) {
            $errors[] = 'Included sqft must be a whole number between 0 and ' . self::MAX_SQFT . '.';
        }
        foreach (['freeMiles' => 'Free miles', 'maxMiles' => 'Maximum miles'] as $key => $label) {
            if (!self::isMoney($config[$key] ?? null) || (float)$config[$key] < 0
                || (float)$config[$key] > self::MAX_MILES) {
                $errors[] = $label . ' must be a number between 0 and ' . self::MAX_MILES . '.';
            }
        }
        if (self::isMoney($config['freeMiles'] ?? null) && self::isMoney($config['maxMiles'] ?? null)
            && (float)$config['maxMiles'] > 0 && (float)$config['maxMiles'] < (float)$config['freeMiles']) {
            $errors[] = 'Maximum miles must be 0 (no limit) or at least the free miles.';
        }
        $roundTo = $config['roundTo'] ?? null;
        if (is_bool($roundTo) || !is_numeric($roundTo)
            || !in_array((float)$roundTo, [0.0, 1.0, 5.0], true)) {
            $errors[] = 'Round to must be 0 (exact cents), 1 or 5.';
        }
        foreach ([
            'weekendSurchargePercent' => 100,
            'depositPercent' => 100,
            'taxPercent' => 30,
        ] as $key => $max) {
            if (!self::isPercent($config[$key] ?? null, $max)) {
                $errors[] = $key . ' must be between 0 and ' . $max . '.';
            }
        }
        $firstVisitMultiplier = $config['firstVisitMultiplier'] ?? null;
        if (is_bool($firstVisitMultiplier) || !is_numeric($firstVisitMultiplier)
            || !is_finite((float)$firstVisitMultiplier)
            || (float)$firstVisitMultiplier < 0.5 || (float)$firstVisitMultiplier > 3) {
            $errors[] = 'First-visit multiplier must be between 0.5 and 3.';
        }
        foreach (['oneTimeUsesFirstVisitMultiplier', 'conditionEnabled'] as $key) {
            if (!is_bool($config[$key] ?? null)) {
                $errors[] = $key . ' must be true or false.';
            }
        }

        $blackouts = $config['blackoutDates'] ?? [];
        if (!is_array($blackouts)) {
            $errors[] = 'Blackout dates must be a list of YYYY-MM-DD dates.';
            $blackouts = [];
        }
        foreach ($blackouts as $date) {
            if (!is_string($date) || !self::isValidDate($date)) {
                $errors[] = 'Blackout dates must be valid YYYY-MM-DD dates.';
                break;
            }
        }

        // Clean types.
        $cleanTypes = $config['cleanTypes'] ?? null;
        $cleanTypeHandles = [];
        if (!is_array($cleanTypes) || count($cleanTypes) < 1 || count($cleanTypes) > 20) {
            $errors[] = 'Clean types must be a list of 1 to 20 clean types.';
            $cleanTypes = is_array($cleanTypes) ? $cleanTypes : [];
        }
        foreach ($cleanTypes as $cleanType) {
            if (!is_array($cleanType)) {
                $errors[] = 'Each clean type must be an object.';
                continue;
            }
            $handle = $cleanType['handle'] ?? null;
            if (!is_string($handle) || !preg_match('/^[a-z0-9][a-z0-9\-]*$/', $handle)) {
                $errors[] = 'Each clean type needs a lowercase slug handle.';
                continue;
            }
            if (isset($cleanTypeHandles[$handle])) {
                $errors[] = 'Duplicate clean type handle: ' . $handle . '.';
            }
            $cleanTypeHandles[$handle] = true;
            if (!self::nameOk($cleanType['name'] ?? null)) {
                $errors[] = 'Clean type ' . $handle . ' needs a name.';
            }
            $mult = $cleanType['multiplier'] ?? null;
            if (is_bool($mult) || !is_numeric($mult) || !is_finite((float)$mult)
                || (float)$mult < 0.5 || (float)$mult > 3) {
                $errors[] = 'Clean type ' . $handle . ' multiplier must be between 0.5 and 3.';
            }
            if (isset($cleanType['frequencyAllowed']) && !is_bool($cleanType['frequencyAllowed'])) {
                $errors[] = 'Clean type ' . $handle . ' frequencyAllowed must be true or false.';
            }
        }

        // Frequencies.
        $frequencies = $config['frequencies'] ?? null;
        $frequencyHandles = [];
        if (!is_array($frequencies) || count($frequencies) < 1 || count($frequencies) > 20) {
            $errors[] = 'Frequencies must be a list of 1 to 20 frequencies.';
            $frequencies = is_array($frequencies) ? $frequencies : [];
        }
        foreach ($frequencies as $frequency) {
            if (!is_array($frequency)) {
                $errors[] = 'Each frequency must be an object.';
                continue;
            }
            $handle = $frequency['handle'] ?? null;
            if (!is_string($handle) || !preg_match('/^[a-z0-9][a-z0-9\-]*$/', $handle)) {
                $errors[] = 'Each frequency needs a lowercase slug handle.';
                continue;
            }
            if (isset($frequencyHandles[$handle])) {
                $errors[] = 'Duplicate frequency handle: ' . $handle . '.';
            }
            $frequencyHandles[$handle] = true;
            if (!self::nameOk($frequency['name'] ?? null)) {
                $errors[] = 'Frequency ' . $handle . ' needs a name.';
            }
            if (!self::isPercent($frequency['discountPercent'] ?? null, 60)) {
                $errors[] = 'Frequency ' . $handle . ' discount must be between 0 and 60.';
            }
            if (isset($frequency['recurring']) && !is_bool($frequency['recurring'])) {
                $errors[] = 'Frequency ' . $handle . ' recurring must be true or false.';
            }
        }

        // Conditions (only required when enabled).
        $conditions = $config['conditions'] ?? [];
        $conditionHandles = [];
        if (($config['conditionEnabled'] ?? false) === true
            && (!is_array($conditions) || count($conditions) < 1 || count($conditions) > 10)) {
            $errors[] = 'Conditions must be a list of 1 to 10 conditions when condition pricing is enabled.';
            $conditions = is_array($conditions) ? $conditions : [];
        }
        if (!is_array($conditions)) {
            $errors[] = 'Conditions must be a list.';
            $conditions = [];
        }
        foreach ($conditions as $condition) {
            if (!is_array($condition)) {
                $errors[] = 'Each condition must be an object.';
                continue;
            }
            $handle = $condition['handle'] ?? null;
            if (!is_string($handle) || !preg_match('/^[a-z0-9][a-z0-9\-]*$/', $handle)) {
                $errors[] = 'Each condition needs a lowercase slug handle.';
                continue;
            }
            if (isset($conditionHandles[$handle])) {
                $errors[] = 'Duplicate condition handle: ' . $handle . '.';
            }
            $conditionHandles[$handle] = true;
            if (!self::nameOk($condition['name'] ?? null)) {
                $errors[] = 'Condition ' . $handle . ' needs a name.';
            }
            $mult = $condition['multiplier'] ?? null;
            if (is_bool($mult) || !is_numeric($mult) || !is_finite((float)$mult)
                || (float)$mult < 0.5 || (float)$mult > 3) {
                $errors[] = 'Condition ' . $handle . ' multiplier must be between 0.5 and 3.';
            }
        }

        // Extras (a negative price is allowed, e.g. client supplies products).
        $extras = $config['extras'] ?? [];
        $extraHandles = [];
        if (!is_array($extras) || count($extras) > 30) {
            $errors[] = 'Extras must be a list of at most 30 extras.';
            $extras = is_array($extras) ? $extras : [];
        }
        foreach ($extras as $extra) {
            if (!is_array($extra)) {
                $errors[] = 'Each extra must be an object.';
                continue;
            }
            $handle = $extra['handle'] ?? null;
            if (!is_string($handle) || !preg_match('/^[a-z0-9][a-z0-9\-]*$/', $handle)) {
                $errors[] = 'Each extra needs a lowercase slug handle.';
                continue;
            }
            if (isset($extraHandles[$handle])) {
                $errors[] = 'Duplicate extra handle: ' . $handle . '.';
            }
            $extraHandles[$handle] = true;
            if (!self::nameOk($extra['name'] ?? null)) {
                $errors[] = 'Extra ' . $handle . ' needs a name.';
            }
            if (!self::isMoney($extra['price'] ?? null) || (float)$extra['price'] === 0.0) {
                $errors[] = 'Extra ' . $handle . ' price must be a non-zero number (negative is allowed).';
            }
            foreach (['perUnit', 'recurring'] as $key) {
                if (isset($extra[$key]) && !is_bool($extra[$key])) {
                    $errors[] = 'Extra ' . $handle . ' ' . $key . ' must be true or false.';
                }
            }
            if (isset($extra['maxQty']) && !self::isIntIn($extra['maxQty'], 1, 100)) {
                $errors[] = 'Extra ' . $handle . ' maxQty must be a whole number between 1 and 100.';
            }
            $allowedTypes = $extra['cleanTypes'] ?? [];
            if (!is_array($allowedTypes)) {
                $errors[] = 'Extra ' . $handle . ' cleanTypes must be a list (empty = all clean types).';
            } else {
                foreach ($allowedTypes as $typeHandle) {
                    if (!is_string($typeHandle) || !isset($cleanTypeHandles[$typeHandle])) {
                        $errors[] = 'Extra ' . $handle . ' references an unknown clean type.';
                        break;
                    }
                }
            }
        }

        foreach (['disclaimerText', 'termsText'] as $key) {
            $text = self::cleanText($config[$key] ?? '');
            if ($text === null || self::len($text) > 1000) {
                $errors[] = $key . ' must be text of at most 1000 characters.';
            }
        }

        return $errors;
    }

    /**
     * Build a home-cleaning estimate enquiry. $today is injectable for
     * tests (YYYY-MM-DD). Money is rounded half-up to 2dp at each line,
     * identically in JS. Lead-time/blackout date problems are warnings
     * (enquiry still sendable, date flagged), never silently accepted.
     * Beyond maxMiles the result is a contact-us state with no totals.
     */
    public static function calculate(array $config, array $input, ?string $today = null): array
    {
        $fail = static fn(array $errors): array => [
            'ok' => false, 'errors' => $errors, 'warnings' => [],
            'contactRequired' => false, 'reference' => null,
            'estimateValidUntil' => null, 'cleanType' => null, 'frequency' => null,
            'forcedOneTime' => false, 'isRecurring' => false, 'condition' => null,
            'bedrooms' => 0, 'bathrooms' => 0.0, 'sqft' => null,
            'homeBase' => 0.0, 'homeAfterMultipliers' => 0.0,
            'frequencyDiscountAmount' => 0.0, 'discountedHome' => 0.0,
            'firstVisitHome' => 0.0, 'extraLines' => [],
            'firstExtrasTotal' => 0.0, 'recurringExtrasTotal' => 0.0,
            'petFeeTotal' => 0.0, 'travelFee' => 0.0, 'parkingFeeTotal' => 0.0,
            'distanceMiles' => 0.0, 'parking' => 'free', 'preferredDate' => null,
            'isWeekend' => false, 'weekendSurchargeFirst' => 0.0,
            'weekendSurchargeRecurring' => null,
            'firstVisitSubtotal' => 0.0, 'recurringSubtotal' => null,
            'minimumAppliedFirst' => false, 'minimumAppliedRecurring' => false,
            'taxFirst' => 0.0, 'taxRecurring' => null,
            'firstVisitTotal' => null, 'recurringTotal' => null, 'total' => null,
            'deposit' => null, 'balance' => null,
            'enquiryText' => '', 'whatsappUrl' => null, 'mailtoUrl' => null,
        ];

        $configErrors = self::validateConfig($config);
        if ($configErrors !== []) {
            return $fail($configErrors);
        }
        $today = $today ?? date('Y-m-d');
        if (!self::isValidDate($today)) {
            return $fail(['Invalid reference date.']);
        }

        $errors = [];
        $warnings = [];

        $cleanType = null;
        $cleanTypeHandle = $input['cleanTypeHandle'] ?? null;
        foreach ($config['cleanTypes'] as $candidate) {
            if (is_string($cleanTypeHandle) && $candidate['handle'] === $cleanTypeHandle) {
                $cleanType = $candidate;
                break;
            }
        }
        if ($cleanType === null) {
            $errors[] = 'Please choose a clean type.';
        }
        $forcedOneTime = $cleanType !== null
            && ($cleanType['frequencyAllowed'] ?? true) === false;

        $frequency = null;
        $frequencyHandle = $input['frequencyHandle'] ?? 'one-time';
        foreach ($config['frequencies'] as $candidate) {
            if (is_string($frequencyHandle) && $candidate['handle'] === $frequencyHandle) {
                $frequency = $candidate;
                break;
            }
        }
        if ($frequency === null && !$forcedOneTime) {
            $errors[] = 'Please choose how often you would like cleaning.';
        }
        if ($forcedOneTime) {
            // Selection ignored, explained — never silently accepted.
            $frequency = ['handle' => 'one-time', 'name' => 'One-time',
                'discountPercent' => 0, 'recurring' => false];
            if (is_string($frequencyHandle) && $frequencyHandle !== 'one-time') {
                $warnings[] = $cleanType['name'] . ' is a one-time clean, so the frequency selection was ignored.';
            }
        }
        $isRecurring = $frequency !== null
            && ($frequency['recurring'] ?? ($frequency['handle'] !== 'one-time')) === true;

        $condition = null;
        $conditionMultiplier = 1.0;
        if (($config['conditionEnabled'] ?? false) === true) {
            $conditionHandle = $input['conditionHandle'] ?? null;
            foreach ($config['conditions'] as $candidate) {
                if (is_string($conditionHandle) && $candidate['handle'] === $conditionHandle) {
                    $condition = $candidate;
                    break;
                }
            }
            if ($condition === null && $conditionHandle !== null) {
                $errors[] = 'Please choose the condition of the home.';
            }
            if ($condition === null) {
                foreach ($config['conditions'] as $candidate) {
                    if ($candidate['handle'] === 'standard') {
                        $condition = $candidate;
                        break;
                    }
                }
                $condition = $condition ?? $config['conditions'][0];
            }
            $conditionMultiplier = (float)$condition['multiplier'];
        }

        $bedrooms = self::parseWhole($input['bedrooms'] ?? null);
        if ($bedrooms === null || $bedrooms < 0) {
            $errors[] = 'Bedrooms must be a whole number (0 for a studio).';
            $bedrooms = 0;
        } elseif ($bedrooms > self::MAX_BEDROOMS) {
            $bedrooms = self::MAX_BEDROOMS;
            $warnings[] = 'Bedrooms capped at ' . self::MAX_BEDROOMS . ' for this estimate.';
        }

        $bathroomsInput = $input['bathrooms'] ?? null;
        $bathrooms = 0.0;
        if (is_bool($bathroomsInput) || !is_numeric($bathroomsInput)
            || !is_finite((float)$bathroomsInput)) {
            $errors[] = 'Bathrooms must be a number in half steps (minimum 0.5).';
        } else {
            $bathrooms = (float)$bathroomsInput;
            if ($bathrooms < 0.5 || abs($bathrooms * 2 - round($bathrooms * 2)) > 1e-9) {
                $errors[] = 'Bathrooms must be in half steps (minimum 0.5).';
            } elseif ($bathrooms > self::MAX_BATHROOMS) {
                $bathrooms = (float)self::MAX_BATHROOMS;
                $warnings[] = 'Bathrooms capped at ' . self::MAX_BATHROOMS . ' for this estimate.';
            }
        }

        $sqft = null;
        $sqftInput = $input['sqft'] ?? null;
        if ($sqftInput !== null && $sqftInput !== '' && $sqftInput !== 0 && $sqftInput !== '0') {
            $parsedSqft = self::parseWhole($sqftInput);
            if ($parsedSqft === null || $parsedSqft < 0) {
                $errors[] = 'Floor area must be a whole number of sqft.';
            } else {
                $sqft = $parsedSqft;
                if ($sqft > self::MAX_SQFT) {
                    $sqft = self::MAX_SQFT;
                    $warnings[] = 'Floor area capped at ' . number_format(self::MAX_SQFT) . ' sqft for this estimate.';
                }
            }
        }

        $extraByHandle = [];
        foreach (($config['extras'] ?? []) as $extra) {
            $extraByHandle[$extra['handle']] = $extra;
        }
        $extrasInput = $input['extras'] ?? [];
        $selectedExtras = [];
        if (!is_array($extrasInput)) {
            $errors[] = 'Extras must be a list.';
        } elseif (count($extrasInput) > self::MAX_EXTRA_LINES) {
            $errors[] = 'Too many extras selected.';
        } else {
            $merged = [];
            foreach ($extrasInput as $line) {
                if (!is_array($line) || !is_string($line['handle'] ?? null)
                    || !isset($extraByHandle[$line['handle']])) {
                    $errors[] = 'One of the selected extras is not available.';
                    continue;
                }
                $qty = self::parseWhole($line['qty'] ?? 1);
                if ($qty === null || $qty < 1) {
                    $errors[] = 'Extra quantities must be whole numbers of at least 1.';
                    continue;
                }
                $merged[$line['handle']] = ($merged[$line['handle']] ?? 0) + $qty;
            }
            foreach ($merged as $handle => $qty) {
                $extra = $extraByHandle[$handle];
                $maxQty = (int)($extra['maxQty'] ?? 1);
                if ($qty > $maxQty) {
                    $qty = $maxQty;
                    $warnings[] = $extra['name'] . ' quantity capped at ' . $maxQty . '.';
                }
                $allowedTypes = $extra['cleanTypes'] ?? [];
                if ($cleanType !== null && $allowedTypes !== []
                    && !in_array($cleanType['handle'], $allowedTypes, true)) {
                    $errors[] = $extra['name'] . ' is not available for this clean type.';
                    continue;
                }
                $selectedExtras[] = ['extra' => $extra, 'qty' => $qty];
            }
        }

        $petCount = self::parseWhole($input['petCount'] ?? 0);
        if ($petCount === null || $petCount < 0) {
            $errors[] = 'Number of pets must be a whole number.';
            $petCount = 0;
        } elseif ($petCount > self::MAX_PETS) {
            $petCount = self::MAX_PETS;
            $warnings[] = 'Pets capped at ' . self::MAX_PETS . ' for this estimate.';
        }

        $distanceInput = $input['distanceMiles'] ?? 0;
        $distanceMiles = 0.0;
        if (is_bool($distanceInput) || !is_numeric($distanceInput)
            || !is_finite((float)$distanceInput) || (float)$distanceInput < 0) {
            $errors[] = 'Distance must be a number of miles (0 or more).';
        } else {
            $distanceMiles = (float)$distanceInput;
            if ($distanceMiles > self::MAX_MILES) {
                $distanceMiles = (float)self::MAX_MILES;
                $warnings[] = 'Distance capped at ' . self::MAX_MILES . ' miles for this estimate.';
            }
        }

        $parking = $input['parking'] ?? 'free';
        if (!is_string($parking) || !in_array($parking, self::PARKING_OPTIONS, true)) {
            $errors[] = 'Please choose the parking situation.';
            $parking = 'free';
        }

        $preferredDate = $input['preferredDate'] ?? null;
        $dateFlags = [];
        if (!is_string($preferredDate) || !self::isValidDate($preferredDate)) {
            $errors[] = 'Please choose a valid preferred date.';
            $preferredDate = null;
        } else {
            if ($preferredDate < $today) {
                $dateFlags[] = 'that date has already passed';
            } elseif ($preferredDate < self::addDays($today, (int)$config['leadTimeDays'])) {
                $dateFlags[] = 'inside our usual ' . (int)$config['leadTimeDays'] . '-day lead time';
            }
            if ($preferredDate > self::addDays($today, 365)) {
                $dateFlags[] = 'more than a year ahead';
            }
            if (in_array($preferredDate, $config['blackoutDates'] ?? [], true)) {
                $dateFlags[] = 'a day we are usually closed';
            }
            foreach ($dateFlags as $flag) {
                $warnings[] = 'Preferred date is ' . $flag . ' — please confirm with us.';
            }
        }

        if ($errors !== []) {
            return $fail(array_values(array_unique($errors)));
        }

        $estimateValidUntil = self::addDays($today, (int)$config['quoteValidityDays']);
        $reference = 'HC-' . str_replace('-', '', $preferredDate)
            . '-' . $bedrooms . 'B' . self::numberLabel($bathrooms) . 'BA-'
            . $cleanType['handle'];
        $isWeekend = self::isWeekend($preferredDate);
        $contactRequired = (float)$config['maxMiles'] > 0
            && $distanceMiles > (float)$config['maxMiles'];

        // Pricing. Frequency discount applies to the home portion only;
        // extras/pets/travel/parking are never discounted.
        $sqftOver = $sqft === null ? 0 : max(0, $sqft - (int)$config['includedSqft']);
        $homeBase = self::money((float)$config['basePrice']
            + $bedrooms * (float)$config['pricePerBedroom']
            + $bathrooms * (float)$config['pricePerBathroom']
            + $sqftOver * (float)$config['pricePerSqftOver']);
        $homeAfterMultipliers = self::money($homeBase
            * (float)$cleanType['multiplier'] * $conditionMultiplier);
        $discountPercent = $forcedOneTime ? 0.0 : (float)$frequency['discountPercent'];
        $discountedHome = self::money($homeAfterMultipliers * (1 - $discountPercent / 100));
        $frequencyDiscountAmount = self::money($homeAfterMultipliers - $discountedHome);

        $applyFirstVisitMultiplier = $isRecurring
            || (($config['oneTimeUsesFirstVisitMultiplier'] ?? false) === true
                && !$forcedOneTime);
        $firstVisitHome = $applyFirstVisitMultiplier
            ? self::money($discountedHome * (float)$config['firstVisitMultiplier'])
            : $discountedHome;

        $extraLines = [];
        $firstExtrasTotal = 0.0;
        $recurringExtrasTotal = 0.0;
        foreach ($selectedExtras as $line) {
            $extra = $line['extra'];
            $lineTotal = self::money((float)$extra['price'] * $line['qty']);
            $recurring = ($extra['recurring'] ?? true) === true;
            $extraLines[] = [
                'handle' => $extra['handle'], 'name' => $extra['name'],
                'qty' => $line['qty'],
                'unitPrice' => self::money((float)$extra['price']),
                'lineTotal' => $lineTotal, 'recurring' => $recurring,
            ];
            $firstExtrasTotal = self::money($firstExtrasTotal + $lineTotal);
            if ($recurring) {
                $recurringExtrasTotal = self::money($recurringExtrasTotal + $lineTotal);
            }
        }

        $petFeeTotal = $petCount > 0
            ? self::money((float)$config['petFee']
                + ($petCount - 1) * (float)$config['petCountFee'])
            : 0.0;
        $travelFee = self::money(max(0.0, $distanceMiles - (float)$config['freeMiles'])
            * (float)$config['pricePerMile']);
        $parkingFeeTotal = $parking === 'free'
            ? 0.0 : self::money((float)$config['parkingFee']);

        $visit = static function (float $subtotal) use ($config, $isWeekend): array {
            $surcharge = $isWeekend
                ? self::money($subtotal * (float)$config['weekendSurchargePercent'] / 100)
                : 0.0;
            $total = self::money($subtotal + $surcharge);
            $minimumApplied = $total < (float)$config['minimumCharge'];
            if ($minimumApplied) {
                $total = self::money((float)$config['minimumCharge']);
            }
            $roundTo = (float)$config['roundTo'];
            if ($roundTo > 0) {
                $total = self::money(round($total / $roundTo, 0, PHP_ROUND_HALF_UP) * $roundTo);
                if ($total < (float)$config['minimumCharge']) {
                    // Rounding must never drop the visit below the minimum.
                    $total = self::money(ceil((float)$config['minimumCharge'] / $roundTo) * $roundTo);
                }
            }
            $tax = self::money($total * (float)$config['taxPercent'] / 100);
            return [
                'surcharge' => $surcharge, 'minimumApplied' => $minimumApplied,
                'tax' => $tax, 'total' => self::money($total + $tax),
            ];
        };

        $firstVisitSubtotal = self::money($firstVisitHome + $firstExtrasTotal
            + $petFeeTotal + $travelFee + $parkingFeeTotal);
        $first = $visit($firstVisitSubtotal);
        $recurringSubtotal = null;
        $recurring = null;
        if ($isRecurring) {
            $recurringSubtotal = self::money($discountedHome + $recurringExtrasTotal
                + $petFeeTotal + $travelFee + $parkingFeeTotal);
            $recurring = $visit($recurringSubtotal);
        }

        $firstVisitTotal = $contactRequired ? null : $first['total'];
        $recurringTotal = ($contactRequired || $recurring === null) ? null : $recurring['total'];
        $deposit = $contactRequired ? null
            : self::money($first['total'] * (float)$config['depositPercent'] / 100);
        $balance = $contactRequired ? null : self::money($first['total'] - $deposit);

        // Enquiry text (plain text; URL-encoded in the links below).
        $symbol = $config['currencySymbol'];
        $lines = [];
        $lines[] = 'Home cleaning estimate — ' . $config['businessName'];
        $lines[] = 'Reference: ' . $reference;
        $lines[] = 'Estimate valid until: ' . $estimateValidUntil;
        $cleanLine = 'Clean type: ' . $cleanType['name'];
        if ($forcedOneTime) {
            $cleanLine .= ' · One-time';
        } elseif ($isRecurring) {
            $cleanLine .= ' · ' . $frequency['name']
                . ' (-' . self::percentLabel($discountPercent) . '%)';
        } else {
            $cleanLine .= ' · ' . $frequency['name'];
        }
        $lines[] = $cleanLine;
        $homeLine = 'Home: ' . ($bedrooms === 0 ? 'Studio' : $bedrooms . ' bedroom' . ($bedrooms === 1 ? '' : 's'))
            . ', ' . self::numberLabel($bathrooms) . ' bathroom' . ($bathrooms === 1.0 ? '' : 's');
        if ($sqft !== null) {
            $homeLine .= ', ' . number_format($sqft) . ' sqft';
        }
        $lines[] = $homeLine;
        if ($condition !== null && $conditionMultiplier !== 1.0) {
            $lines[] = 'Condition: ' . $condition['name'];
        }
        if ($extraLines !== []) {
            $names = [];
            foreach ($extraLines as $line) {
                $name = $line['name'] . ($line['qty'] > 1 ? ' x ' . $line['qty'] : '');
                if ($isRecurring && !$line['recurring']) {
                    $name .= ' (first visit only)';
                }
                $names[] = $name;
            }
            $lines[] = 'Extras: ' . implode(', ', $names);
        }
        $lines[] = 'Pets in home: ' . ($petCount > 0 ? 'Yes (' . $petCount . ')' : 'No');
        $travelLine = 'Travel: ' . self::numberLabel($distanceMiles) . ' mile'
            . ($distanceMiles === 1.0 ? '' : 's');
        if ($contactRequired) {
            $travelLine .= ' (beyond our usual area)';
        } elseif ($travelFee > 0) {
            $travelLine .= ' (' . self::numberLabel($distanceMiles - (float)$config['freeMiles'])
                . ' miles beyond free area: ' . self::formatMoney($symbol, $travelFee) . ')';
        } else {
            $travelLine .= ' (within free area)';
        }
        $parkingLabel = ['free' => 'Free on street', 'paid' => 'Paid parking',
            'none-available' => 'No parking available'][$parking];
        $travelLine .= ' · Parking: ' . $parkingLabel
            . ($parkingFeeTotal > 0 ? ' (' . self::formatMoney($symbol, $parkingFeeTotal) . ')' : '');
        $lines[] = $travelLine;
        $dateLine = 'Preferred date: ' . $preferredDate . ' (subject to availability';
        if ($dateFlags !== []) {
            $dateLine .= ' — note: ' . implode('; ', $dateFlags) . ', please confirm';
        }
        $lines[] = $dateLine . ')';

        if ($contactRequired) {
            $lines[] = 'This home is beyond our usual travel area, so please contact '
                . $config['businessName'] . ' for a quote — no estimate is shown.';
        } else {
            if ($first['surcharge'] > 0 || ($recurring !== null && $recurring['surcharge'] > 0)) {
                $lines[] = 'Weekend surcharge ('
                    . self::percentLabel((float)$config['weekendSurchargePercent'])
                    . '%) included.';
            }
            if ((float)$config['taxPercent'] > 0) {
                $taxLine = 'Tax (' . self::percentLabel((float)$config['taxPercent']) . '%): '
                    . self::formatMoney($symbol, $first['tax']);
                if ($recurring !== null) {
                    $taxLine .= ' first visit, ' . self::formatMoney($symbol, $recurring['tax'])
                        . ' per visit after';
                }
                $lines[] = $taxLine . ' (included in totals)';
            }
            if ($isRecurring) {
                $lines[] = 'First visit: ' . self::formatMoney($symbol, $first['total'])
                    . ' · Then per visit: ' . self::formatMoney($symbol, $recurring['total']);
            } else {
                $lines[] = 'Total: ' . self::formatMoney($symbol, $first['total'])
                    . ' ' . strtoupper($config['currencyCode']);
            }
            if ((float)$config['depositPercent'] > 0) {
                $lines[] = 'Deposit to confirm: ' . self::formatMoney($symbol, $deposit)
                    . ' · Balance: ' . self::formatMoney($symbol, $balance);
            }
        }
        $disclaimer = trim((string)($config['disclaimerText'] ?? ''));
        if ($disclaimer === '') {
            $disclaimer = 'This is an estimate only — final price confirmed by {businessName} '
                . 'after checking the home. No booking or payment has been taken.';
        }
        $lines[] = str_replace('{businessName}', $config['businessName'], $disclaimer);
        $enquiryText = implode("\n", $lines);

        $whatsappUrl = null;
        $digits = preg_replace('/\D+/', '', (string)($config['whatsappNumber'] ?? ''));
        if ($digits !== '') {
            $whatsappUrl = 'https://wa.me/' . $digits . '?text=' . rawurlencode($enquiryText);
        }
        $mailtoUrl = null;
        if (!empty($config['enquiryEmail'])) {
            $mailtoUrl = 'mailto:' . $config['enquiryEmail']
                . '?subject=' . rawurlencode('Home cleaning estimate ' . $reference)
                . '&body=' . rawurlencode($enquiryText);
        }

        return [
            'ok' => true, 'errors' => [], 'warnings' => array_values(array_unique($warnings)),
            'contactRequired' => $contactRequired, 'reference' => $reference,
            'estimateValidUntil' => $estimateValidUntil,
            'cleanType' => ['handle' => $cleanType['handle'], 'name' => $cleanType['name'],
                'multiplier' => (float)$cleanType['multiplier']],
            'frequency' => ['handle' => $frequency['handle'], 'name' => $frequency['name'],
                'discountPercent' => $discountPercent, 'recurring' => $isRecurring],
            'forcedOneTime' => $forcedOneTime, 'isRecurring' => $isRecurring,
            'condition' => $condition === null ? null : [
                'handle' => $condition['handle'], 'name' => $condition['name'],
                'multiplier' => $conditionMultiplier],
            'bedrooms' => $bedrooms, 'bathrooms' => $bathrooms, 'sqft' => $sqft,
            'homeBase' => $homeBase, 'homeAfterMultipliers' => $homeAfterMultipliers,
            'frequencyDiscountAmount' => $frequencyDiscountAmount,
            'discountedHome' => $discountedHome, 'firstVisitHome' => $firstVisitHome,
            'extraLines' => $extraLines,
            'firstExtrasTotal' => $firstExtrasTotal,
            'recurringExtrasTotal' => $recurringExtrasTotal,
            'petFeeTotal' => $petFeeTotal, 'travelFee' => $travelFee,
            'parkingFeeTotal' => $parkingFeeTotal,
            'distanceMiles' => $distanceMiles, 'parking' => $parking,
            'preferredDate' => $preferredDate, 'isWeekend' => $isWeekend,
            'weekendSurchargeFirst' => $first['surcharge'],
            'weekendSurchargeRecurring' => $recurring === null ? null : $recurring['surcharge'],
            'firstVisitSubtotal' => $firstVisitSubtotal,
            'recurringSubtotal' => $recurringSubtotal,
            'minimumAppliedFirst' => $first['minimumApplied'],
            'minimumAppliedRecurring' => $recurring === null ? false : $recurring['minimumApplied'],
            'taxFirst' => $first['tax'],
            'taxRecurring' => $recurring === null ? null : $recurring['tax'],
            'firstVisitTotal' => $firstVisitTotal, 'recurringTotal' => $recurringTotal,
            'total' => $firstVisitTotal, 'deposit' => $deposit, 'balance' => $balance,
            'enquiryText' => $enquiryText,
            'whatsappUrl' => $whatsappUrl, 'mailtoUrl' => $mailtoUrl,
        ];
    }

    public static function formatMoney(string $symbol, float $amount): string
    {
        $rounded = round($amount, 2);
        $sign = $rounded < 0 ? '-' : '';
        return $sign . $symbol . number_format(abs($rounded), 2, '.', ',');
    }

    public static function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return false;
        }
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

    public static function addDays(string $date, int $days): string
    {
        $dt = new \DateTimeImmutable($date . 'T00:00:00+00:00');
        return $dt->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
    }

    public static function isWeekend(string $date): bool
    {
        $dt = new \DateTimeImmutable($date . 'T00:00:00+00:00');
        return (int)$dt->format('N') >= 6;
    }

    private static function money(float $amount): float
    {
        return round($amount, 2, PHP_ROUND_HALF_UP);
    }

    private static function percentLabel(float $percent): string
    {
        $label = number_format($percent, 2, '.', '');
        return rtrim(rtrim($label, '0'), '.');
    }

    private static function numberLabel(float $number): string
    {
        return self::percentLabel($number);
    }

    private static function parseWhole(mixed $value): ?int
    {
        if (is_bool($value) || $value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $float = (float)$value;
        if (!is_finite($float) || $float !== floor($float) || abs($float) > 1000000) {
            return null;
        }
        return (int)$float;
    }

    private static function isMoney(mixed $value): bool
    {
        return !is_bool($value) && is_numeric($value) && is_finite((float)$value)
            && abs((float)$value) <= 100000;
    }

    private static function isPercent(mixed $value, float $max): bool
    {
        return !is_bool($value) && is_numeric($value) && is_finite((float)$value)
            && (float)$value >= 0 && (float)$value <= $max;
    }

    private static function isIntIn(mixed $value, int $min, int $max): bool
    {
        if (is_bool($value) || !is_numeric($value) || (float)$value !== floor((float)$value)) {
            return false;
        }
        return (int)$value >= $min && (int)$value <= $max;
    }

    private static function isEmail(string $email): bool
    {
        return strlen($email) <= 254
            && (bool)preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email);
    }

    private static function cleanText(mixed $value): ?string
    {
        if (is_bool($value) || (!is_string($value) && !is_numeric($value))) {
            return null;
        }
        return trim((string)$value);
    }

    private static function nameOk(mixed $value): bool
    {
        $name = self::cleanText($value);
        return $name !== null && $name !== '' && self::len($name) <= self::MAX_NAME_LENGTH;
    }

    private static function len(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
