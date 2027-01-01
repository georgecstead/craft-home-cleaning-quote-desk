<?php

namespace georgecstead\homecleaningquotedesk\models;

use craft\base\Model;
use georgecstead\homecleaningquotedesk\services\HomeCleaningQuoteDesk;

/**
 * Home Cleaning Quote Desk settings, edited in Settings → Plugins.
 * Clean types, frequencies, conditions, extras and blackout dates are
 * stored as validated JSON so agencies can version them in project
 * config; validation reuses HomeCleaningQuoteDesk::validateConfig(),
 * the same rules the widget uses.
 *
 * The plugin builds estimate enquiries only: no payment is taken, no
 * booking is made and no visitor data is stored.
 */
class Settings extends Model
{
    public string $businessName = 'BrightNest Home Cleaning';
    public string $currencySymbol = '$';
    public string $currencyCode = 'USD';
    public string $whatsappNumber = '';
    public string $enquiryEmail = '';
    public int $leadTimeDays = 2;
    public int $quoteValidityDays = 14;
    public float $basePrice = 70.0;
    public float $pricePerBedroom = 25.0;
    public float $pricePerBathroom = 30.0;
    public int $includedSqft = 0;
    public float $pricePerSqftOver = 0.0;
    public float $minimumCharge = 100.0;
    public float $roundTo = 0.0;
    public float $firstVisitMultiplier = 1.4;
    public bool $oneTimeUsesFirstVisitMultiplier = false;
    public bool $conditionEnabled = true;
    public float $petFee = 20.0;
    public float $petCountFee = 0.0;
    public float $freeMiles = 10.0;
    public float $pricePerMile = 1.5;
    public float $maxMiles = 30.0;
    public float $parkingFee = 15.0;
    public float $weekendSurchargePercent = 0.0;
    public float $depositPercent = 25.0;
    public float $taxPercent = 0.0;

    /** @var string JSON list of YYYY-MM-DD closed dates */
    public string $blackoutDatesJson = '[]';

    /** @var string JSON list of clean types {handle,name,multiplier,frequencyAllowed} */
    public string $cleanTypesJson = '[{"handle":"regular","name":"Regular clean","multiplier":1,"frequencyAllowed":true},{"handle":"deep","name":"Deep clean","multiplier":1.5,"frequencyAllowed":true},{"handle":"end-of-tenancy","name":"End-of-tenancy / move-in-out","multiplier":1.8,"frequencyAllowed":false},{"handle":"after-party","name":"After-party / event","multiplier":1.3,"frequencyAllowed":true},{"handle":"post-construction","name":"Post-construction","multiplier":1.8,"frequencyAllowed":false}]';

    /** @var string JSON list of frequencies {handle,name,discountPercent,recurring} */
    public string $frequenciesJson = '[{"handle":"one-time","name":"One-time","discountPercent":0,"recurring":false},{"handle":"weekly","name":"Weekly","discountPercent":20,"recurring":true},{"handle":"every-2-weeks","name":"Every 2 weeks","discountPercent":15,"recurring":true},{"handle":"every-3-weeks","name":"Every 3 weeks","discountPercent":12,"recurring":true},{"handle":"every-4-weeks","name":"Every 4 weeks","discountPercent":10,"recurring":true}]';

    /** @var string JSON list of conditions {handle,name,multiplier} */
    public string $conditionsJson = '[{"handle":"light","name":"Light (well kept)","multiplier":0.95},{"handle":"standard","name":"Standard","multiplier":1},{"handle":"heavy","name":"Heavy soiling","multiplier":1.25}]';

    /** @var string JSON list of extras {handle,name,price,perUnit,maxQty,recurring,cleanTypes?} */
    public string $extrasJson = '[{"handle":"inside-oven","name":"Inside oven","price":35,"perUnit":false,"maxQty":1,"recurring":false},{"handle":"inside-fridge","name":"Inside fridge","price":25,"perUnit":false,"maxQty":1,"recurring":false},{"handle":"inside-windows","name":"Inside windows","price":40,"perUnit":false,"maxQty":1,"recurring":true},{"handle":"ironing","name":"Ironing (per hour)","price":20,"perUnit":true,"maxQty":8,"recurring":true},{"handle":"laundry-load","name":"Laundry load","price":15,"perUnit":true,"maxQty":10,"recurring":true},{"handle":"inside-cabinets","name":"Inside cabinets","price":35,"perUnit":false,"maxQty":1,"recurring":false},{"handle":"carpet-shampoo","name":"Carpet shampoo (per room)","price":30,"perUnit":true,"maxQty":10,"recurring":true},{"handle":"eco-products","name":"Eco products","price":10,"perUnit":false,"maxQty":1,"recurring":true},{"handle":"supplies-by-client","name":"Supplies provided by client","price":-10,"perUnit":false,"maxQty":1,"recurring":true}]';

    public string $disclaimerText = 'This is an estimate only — final price confirmed by '
        . '{businessName} after checking the home. No booking or payment has been taken.';

    public string $termsText = 'Estimate enquiries only — no payment is taken and no booking '
        . 'is made on this site. The deposit shown is payable to confirm once we reply. '
        . 'Please quote your estimate reference.';

    public function rules(): array
    {
        return [
            [['businessName', 'currencySymbol', 'currencyCode'], 'required'],
            [['currencyCode'], 'string', 'length' => 3],
            [['leadTimeDays', 'quoteValidityDays', 'includedSqft'], 'integer'],
            [[
                'basePrice', 'pricePerBedroom', 'pricePerBathroom', 'pricePerSqftOver',
                'minimumCharge', 'roundTo', 'firstVisitMultiplier', 'petFee',
                'petCountFee', 'freeMiles', 'pricePerMile', 'maxMiles', 'parkingFee',
                'weekendSurchargePercent', 'depositPercent', 'taxPercent',
            ], 'number'],
            [['oneTimeUsesFirstVisitMultiplier', 'conditionEnabled'], 'boolean'],
            [['cleanTypesJson'], 'validateJsonConfig'],
        ];
    }

    public function validateJsonConfig(string $attribute): void
    {
        $jsonFields = [
            'cleanTypesJson' => 'Clean types must be a JSON list of clean type objects.',
            'frequenciesJson' => 'Frequencies must be a JSON list of frequency objects.',
            'conditionsJson' => 'Conditions must be a JSON list of condition objects.',
            'extrasJson' => 'Extras must be a JSON list of extra objects.',
            'blackoutDatesJson' => 'Blackout dates must be a JSON list of dates, e.g. ["2026-12-25"].',
        ];
        foreach ($jsonFields as $field => $message) {
            if (!is_array(json_decode($this->$field, true))) {
                $this->addError($attribute, $message);
                return;
            }
        }
        foreach (HomeCleaningQuoteDesk::validateConfig($this->toConfig()) as $error) {
            $this->addError($attribute, $error);
        }
    }

    /** Config array consumed by HomeCleaningQuoteDesk and the frontend widget. */
    public function toConfig(): array
    {
        return [
            'businessName' => $this->businessName,
            'currencySymbol' => $this->currencySymbol,
            'currencyCode' => strtoupper($this->currencyCode),
            'whatsappNumber' => $this->whatsappNumber,
            'enquiryEmail' => $this->enquiryEmail,
            'leadTimeDays' => $this->leadTimeDays,
            'quoteValidityDays' => $this->quoteValidityDays,
            'basePrice' => $this->basePrice,
            'pricePerBedroom' => $this->pricePerBedroom,
            'pricePerBathroom' => $this->pricePerBathroom,
            'includedSqft' => $this->includedSqft,
            'pricePerSqftOver' => $this->pricePerSqftOver,
            'minimumCharge' => $this->minimumCharge,
            'roundTo' => $this->roundTo,
            'firstVisitMultiplier' => $this->firstVisitMultiplier,
            'oneTimeUsesFirstVisitMultiplier' => (bool)$this->oneTimeUsesFirstVisitMultiplier,
            'conditionEnabled' => (bool)$this->conditionEnabled,
            'petFee' => $this->petFee,
            'petCountFee' => $this->petCountFee,
            'freeMiles' => $this->freeMiles,
            'pricePerMile' => $this->pricePerMile,
            'maxMiles' => $this->maxMiles,
            'parkingFee' => $this->parkingFee,
            'weekendSurchargePercent' => $this->weekendSurchargePercent,
            'depositPercent' => $this->depositPercent,
            'taxPercent' => $this->taxPercent,
            'blackoutDates' => json_decode($this->blackoutDatesJson, true) ?: [],
            'disclaimerText' => $this->disclaimerText,
            'termsText' => $this->termsText,
            'cleanTypes' => json_decode($this->cleanTypesJson, true) ?: [],
            'frequencies' => json_decode($this->frequenciesJson, true) ?: [],
            'conditions' => json_decode($this->conditionsJson, true) ?: [],
            'extras' => json_decode($this->extrasJson, true) ?: [],
        ];
    }
}
