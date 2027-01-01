'use strict';
/*
 * Home Cleaning Quote Desk — dependency-free frontend logic + widget.
 * calculate() mirrors src/services/HomeCleaningQuoteDesk.php exactly
 * (parity-tested in tests/run.js / tests/run.php). Estimate enquiry
 * only: no payment, no booking, no visitor data stored, no external
 * requests. Visitor text is rendered with textContent only, never HTML.
 */
(function (global) {
  var PARKING_OPTIONS = ['free', 'paid', 'none-available'];
  var MAX_NAME_LENGTH = 80;
  var MAX_EXTRA_LINES = 50;
  var MAX_BEDROOMS = 20;
  var MAX_BATHROOMS = 15;
  var MAX_SQFT = 100000;
  var MAX_MILES = 1000;
  var MAX_PETS = 20;

  function isNum(v) {
    return typeof v !== 'boolean' && v !== null && v !== '' &&
      (typeof v === 'number' || typeof v === 'string') &&
      isFinite(Number(v)) && String(v).trim() !== '' && !isNaN(Number(v));
  }
  function cleanText(v) {
    if (typeof v === 'boolean' || v === null || v === undefined) return null;
    if (typeof v !== 'string' && typeof v !== 'number') return null;
    return String(v).trim();
  }
  function isMoney(v) { return isNum(v) && Math.abs(Number(v)) <= 100000; }
  function isPercent(v, max) { return isNum(v) && Number(v) >= 0 && Number(v) <= max; }
  function isIntIn(v, min, max) {
    return isNum(v) && Number(v) === Math.floor(Number(v)) && Number(v) >= min && Number(v) <= max;
  }
  function parseWhole(v) {
    if (!isNum(v)) return null;
    var f = Number(v);
    if (f !== Math.floor(f) || Math.abs(f) > 1000000) return null;
    return f;
  }
  function isEmail(email) {
    return email.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }
  function money(amount) {
    // Half-up (away from zero) to 2dp, matching PHP PHP_ROUND_HALF_UP.
    var sign = amount < 0 ? -1 : 1;
    return sign * Math.round((Math.abs(amount) + 1e-9) * 100) / 100;
  }
  function formatMoney(symbol, amount) {
    var rounded = money(amount);
    var sign = rounded < 0 ? '-' : '';
    var parts = Math.abs(rounded).toFixed(2).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return sign + symbol + parts.join('.');
  }
  function percentLabel(percent) {
    var label = Number(percent).toFixed(2);
    return label.replace(/0+$/, '').replace(/\.$/, '');
  }
  function numberLabel(n) { return percentLabel(n); }
  function isValidDate(date) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);
    if (!m) return false;
    var y = +m[1], mo = +m[2], d = +m[3];
    if (mo < 1 || mo > 12 || d < 1) return false;
    var dim = [31, (y % 4 === 0 && (y % 100 !== 0 || y % 400 === 0)) ? 29 : 28,
      31, 30, 31, 30, 31, 31, 30, 31, 30, 31][mo - 1];
    return d <= dim;
  }
  function addDays(date, days) {
    var p = date.split('-');
    var dt = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2]));
    dt.setUTCDate(dt.getUTCDate() + days);
    function pad(n) { return String(n).padStart(2, '0'); }
    return dt.getUTCFullYear() + '-' + pad(dt.getUTCMonth() + 1) + '-' + pad(dt.getUTCDate());
  }
  function isWeekend(date) {
    var p = date.split('-');
    var day = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])).getUTCDay();
    return day === 0 || day === 6;
  }
  function todayLocal() {
    var now = new Date();
    function pad(n) { return String(n).padStart(2, '0'); }
    return now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
  }
  function slugOk(id) { return typeof id === 'string' && /^[a-z0-9][a-z0-9\-]*$/.test(id); }
  function nameOk(v) {
    var name = cleanText(v);
    return name !== null && name !== '' && name.length <= MAX_NAME_LENGTH;
  }
  function has(obj, key) { return Object.prototype.hasOwnProperty.call(obj, key); }

  function validateConfig(config) {
    var errors = [];
    config = config || {};
    if (!nameOk(config.businessName)) {
      errors.push('Business name is required (max ' + MAX_NAME_LENGTH + ' characters).');
    }
    var symbol = cleanText(config.currencySymbol);
    if (symbol === null || symbol === '' || symbol.length > 5) {
      errors.push('Currency symbol is required (max 5 characters).');
    }
    var code = cleanText(config.currencyCode);
    if (code === null || !/^[A-Za-z]{3}$/.test(code)) {
      errors.push('Currency code must be a 3-letter ISO code.');
    }
    var whatsapp = cleanText(config.whatsappNumber === undefined ? '' : config.whatsappNumber);
    if (whatsapp === null || (whatsapp !== '' && !/^\+?[0-9\s\-()]{7,20}$/.test(whatsapp))) {
      errors.push('WhatsApp number must be 7-20 characters of digits, spaces, +, - or parentheses.');
    }
    var email = cleanText(config.enquiryEmail === undefined ? '' : config.enquiryEmail);
    if (email === null || (email !== '' && !isEmail(email))) {
      errors.push('Enquiry email must be a valid email address.');
    }
    if (!isIntIn(config.leadTimeDays, 0, 30)) {
      errors.push('Lead time must be a whole number of days between 0 and 30.');
    }
    if (!isIntIn(config.quoteValidityDays, 1, 90)) {
      errors.push('Quote validity must be a whole number of days between 1 and 90.');
    }
    var moneyFields = {
      basePrice: 'Base price', pricePerBedroom: 'Price per bedroom',
      pricePerBathroom: 'Price per bathroom',
      pricePerSqftOver: 'Price per sqft over the included amount',
      minimumCharge: 'Minimum charge', petFee: 'Pet fee',
      petCountFee: 'Fee per extra pet', pricePerMile: 'Price per mile',
      parkingFee: 'Parking fee'
    };
    Object.keys(moneyFields).forEach(function (key) {
      if (!isMoney(config[key]) || Number(config[key]) < 0) {
        errors.push(moneyFields[key] + ' must be a number between 0 and 100000.');
      }
    });
    if (!isIntIn(config.includedSqft, 0, MAX_SQFT)) {
      errors.push('Included sqft must be a whole number between 0 and ' + MAX_SQFT + '.');
    }
    [['freeMiles', 'Free miles'], ['maxMiles', 'Maximum miles']].forEach(function (pair) {
      if (!isMoney(config[pair[0]]) || Number(config[pair[0]]) < 0 || Number(config[pair[0]]) > MAX_MILES) {
        errors.push(pair[1] + ' must be a number between 0 and ' + MAX_MILES + '.');
      }
    });
    if (isMoney(config.freeMiles) && isMoney(config.maxMiles) &&
        Number(config.maxMiles) > 0 && Number(config.maxMiles) < Number(config.freeMiles)) {
      errors.push('Maximum miles must be 0 (no limit) or at least the free miles.');
    }
    if (!isNum(config.roundTo) || [0, 1, 5].indexOf(Number(config.roundTo)) === -1) {
      errors.push('Round to must be 0 (exact cents), 1 or 5.');
    }
    [['weekendSurchargePercent', 100], ['depositPercent', 100], ['taxPercent', 30]]
      .forEach(function (pair) {
        if (!isPercent(config[pair[0]], pair[1])) {
          errors.push(pair[0] + ' must be between 0 and ' + pair[1] + '.');
        }
      });
    if (!isNum(config.firstVisitMultiplier) || Number(config.firstVisitMultiplier) < 0.5 ||
        Number(config.firstVisitMultiplier) > 3) {
      errors.push('First-visit multiplier must be between 0.5 and 3.');
    }
    ['oneTimeUsesFirstVisitMultiplier', 'conditionEnabled'].forEach(function (key) {
      if (typeof config[key] !== 'boolean') errors.push(key + ' must be true or false.');
    });

    var blackouts = config.blackoutDates === undefined ? [] : config.blackoutDates;
    if (!Array.isArray(blackouts)) {
      errors.push('Blackout dates must be a list of YYYY-MM-DD dates.');
      blackouts = [];
    }
    for (var i = 0; i < blackouts.length; i++) {
      if (typeof blackouts[i] !== 'string' || !isValidDate(blackouts[i])) {
        errors.push('Blackout dates must be valid YYYY-MM-DD dates.');
        break;
      }
    }

    var cleanTypes = config.cleanTypes;
    var cleanTypeHandles = {};
    if (!Array.isArray(cleanTypes) || cleanTypes.length < 1 || cleanTypes.length > 20) {
      errors.push('Clean types must be a list of 1 to 20 clean types.');
      cleanTypes = Array.isArray(cleanTypes) ? cleanTypes : [];
    }
    cleanTypes.forEach(function (cleanType) {
      if (!cleanType || typeof cleanType !== 'object' || Array.isArray(cleanType)) {
        errors.push('Each clean type must be an object.');
        return;
      }
      var handle = cleanType.handle;
      if (!slugOk(handle)) {
        errors.push('Each clean type needs a lowercase slug handle.');
        return;
      }
      if (cleanTypeHandles[handle]) errors.push('Duplicate clean type handle: ' + handle + '.');
      cleanTypeHandles[handle] = true;
      if (!nameOk(cleanType.name)) errors.push('Clean type ' + handle + ' needs a name.');
      if (!isNum(cleanType.multiplier) || Number(cleanType.multiplier) < 0.5 ||
          Number(cleanType.multiplier) > 3) {
        errors.push('Clean type ' + handle + ' multiplier must be between 0.5 and 3.');
      }
      if (has(cleanType, 'frequencyAllowed') && typeof cleanType.frequencyAllowed !== 'boolean') {
        errors.push('Clean type ' + handle + ' frequencyAllowed must be true or false.');
      }
    });

    var frequencies = config.frequencies;
    var frequencyHandles = {};
    if (!Array.isArray(frequencies) || frequencies.length < 1 || frequencies.length > 20) {
      errors.push('Frequencies must be a list of 1 to 20 frequencies.');
      frequencies = Array.isArray(frequencies) ? frequencies : [];
    }
    frequencies.forEach(function (frequency) {
      if (!frequency || typeof frequency !== 'object' || Array.isArray(frequency)) {
        errors.push('Each frequency must be an object.');
        return;
      }
      var handle = frequency.handle;
      if (!slugOk(handle)) {
        errors.push('Each frequency needs a lowercase slug handle.');
        return;
      }
      if (frequencyHandles[handle]) errors.push('Duplicate frequency handle: ' + handle + '.');
      frequencyHandles[handle] = true;
      if (!nameOk(frequency.name)) errors.push('Frequency ' + handle + ' needs a name.');
      if (!isPercent(frequency.discountPercent, 60)) {
        errors.push('Frequency ' + handle + ' discount must be between 0 and 60.');
      }
      if (has(frequency, 'recurring') && typeof frequency.recurring !== 'boolean') {
        errors.push('Frequency ' + handle + ' recurring must be true or false.');
      }
    });

    var conditions = config.conditions === undefined ? [] : config.conditions;
    var conditionHandles = {};
    if (config.conditionEnabled === true &&
        (!Array.isArray(conditions) || conditions.length < 1 || conditions.length > 10)) {
      errors.push('Conditions must be a list of 1 to 10 conditions when condition pricing is enabled.');
      conditions = Array.isArray(conditions) ? conditions : [];
    }
    if (!Array.isArray(conditions)) {
      errors.push('Conditions must be a list.');
      conditions = [];
    }
    conditions.forEach(function (condition) {
      if (!condition || typeof condition !== 'object' || Array.isArray(condition)) {
        errors.push('Each condition must be an object.');
        return;
      }
      var handle = condition.handle;
      if (!slugOk(handle)) {
        errors.push('Each condition needs a lowercase slug handle.');
        return;
      }
      if (conditionHandles[handle]) errors.push('Duplicate condition handle: ' + handle + '.');
      conditionHandles[handle] = true;
      if (!nameOk(condition.name)) errors.push('Condition ' + handle + ' needs a name.');
      if (!isNum(condition.multiplier) || Number(condition.multiplier) < 0.5 ||
          Number(condition.multiplier) > 3) {
        errors.push('Condition ' + handle + ' multiplier must be between 0.5 and 3.');
      }
    });

    var extras = config.extras === undefined ? [] : config.extras;
    var extraHandles = {};
    if (!Array.isArray(extras) || extras.length > 30) {
      errors.push('Extras must be a list of at most 30 extras.');
      extras = Array.isArray(extras) ? extras : [];
    }
    extras.forEach(function (extra) {
      if (!extra || typeof extra !== 'object' || Array.isArray(extra)) {
        errors.push('Each extra must be an object.');
        return;
      }
      var handle = extra.handle;
      if (!slugOk(handle)) {
        errors.push('Each extra needs a lowercase slug handle.');
        return;
      }
      if (extraHandles[handle]) errors.push('Duplicate extra handle: ' + handle + '.');
      extraHandles[handle] = true;
      if (!nameOk(extra.name)) errors.push('Extra ' + handle + ' needs a name.');
      if (!isMoney(extra.price) || Number(extra.price) === 0) {
        errors.push('Extra ' + handle + ' price must be a non-zero number (negative is allowed).');
      }
      ['perUnit', 'recurring'].forEach(function (key) {
        if (has(extra, key) && typeof extra[key] !== 'boolean') {
          errors.push('Extra ' + handle + ' ' + key + ' must be true or false.');
        }
      });
      if (has(extra, 'maxQty') && !isIntIn(extra.maxQty, 1, 100)) {
        errors.push('Extra ' + handle + ' maxQty must be a whole number between 1 and 100.');
      }
      var allowedTypes = extra.cleanTypes === undefined ? [] : extra.cleanTypes;
      if (!Array.isArray(allowedTypes)) {
        errors.push('Extra ' + handle + ' cleanTypes must be a list (empty = all clean types).');
      } else {
        for (var j = 0; j < allowedTypes.length; j++) {
          if (typeof allowedTypes[j] !== 'string' || !cleanTypeHandles[allowedTypes[j]]) {
            errors.push('Extra ' + handle + ' references an unknown clean type.');
            break;
          }
        }
      }
    });

    ['disclaimerText', 'termsText'].forEach(function (key) {
      var text = cleanText(config[key] === undefined ? '' : config[key]);
      if (text === null || text.length > 1000) {
        errors.push(key + ' must be text of at most 1000 characters.');
      }
    });

    return errors;
  }

  function calculate(config, input, today) {
    config = config || {};
    input = input || {};
    function fail(errors) {
      return {
        ok: false, errors: errors, warnings: [], contactRequired: false,
        reference: null, estimateValidUntil: null, cleanType: null, frequency: null,
        forcedOneTime: false, isRecurring: false, condition: null,
        bedrooms: 0, bathrooms: 0, sqft: null, homeBase: 0, homeAfterMultipliers: 0,
        frequencyDiscountAmount: 0, discountedHome: 0, firstVisitHome: 0,
        extraLines: [], firstExtrasTotal: 0, recurringExtrasTotal: 0,
        petFeeTotal: 0, travelFee: 0, parkingFeeTotal: 0, distanceMiles: 0,
        parking: 'free', preferredDate: null, isWeekend: false,
        weekendSurchargeFirst: 0, weekendSurchargeRecurring: null,
        firstVisitSubtotal: 0, recurringSubtotal: null,
        minimumAppliedFirst: false, minimumAppliedRecurring: false,
        taxFirst: 0, taxRecurring: null, firstVisitTotal: null,
        recurringTotal: null, total: null, deposit: null, balance: null,
        enquiryText: '', whatsappUrl: null, mailtoUrl: null
      };
    }

    var configErrors = validateConfig(config);
    if (configErrors.length) return fail(configErrors);
    today = today || todayLocal();
    if (!isValidDate(today)) return fail(['Invalid reference date.']);

    var errors = [];
    var warnings = [];

    var cleanType = null;
    config.cleanTypes.forEach(function (candidate) {
      if (typeof input.cleanTypeHandle === 'string' && candidate.handle === input.cleanTypeHandle) {
        cleanType = candidate;
      }
    });
    if (!cleanType) errors.push('Please choose a clean type.');
    var forcedOneTime = !!cleanType && cleanType.frequencyAllowed === false;

    var frequencyHandle = input.frequencyHandle === undefined ? 'one-time' : input.frequencyHandle;
    var frequency = null;
    config.frequencies.forEach(function (candidate) {
      if (typeof frequencyHandle === 'string' && candidate.handle === frequencyHandle) {
        frequency = candidate;
      }
    });
    if (!frequency && !forcedOneTime) {
      errors.push('Please choose how often you would like cleaning.');
    }
    if (forcedOneTime) {
      frequency = { handle: 'one-time', name: 'One-time', discountPercent: 0, recurring: false };
      if (typeof frequencyHandle === 'string' && frequencyHandle !== 'one-time') {
        warnings.push(cleanType.name + ' is a one-time clean, so the frequency selection was ignored.');
      }
    }
    var isRecurring = !!frequency &&
      (frequency.recurring === undefined ? frequency.handle !== 'one-time' : frequency.recurring) === true;

    var condition = null;
    var conditionMultiplier = 1;
    if (config.conditionEnabled === true) {
      var conditionHandle = input.conditionHandle === undefined ? null : input.conditionHandle;
      config.conditions.forEach(function (candidate) {
        if (typeof conditionHandle === 'string' && candidate.handle === conditionHandle) {
          condition = candidate;
        }
      });
      if (!condition && conditionHandle !== null) {
        errors.push('Please choose the condition of the home.');
      }
      if (!condition) {
        config.conditions.forEach(function (candidate) {
          if (candidate.handle === 'standard') condition = candidate;
        });
        condition = condition || config.conditions[0];
      }
      conditionMultiplier = Number(condition.multiplier);
    }

    var bedrooms = parseWhole(input.bedrooms === undefined ? null : input.bedrooms);
    if (bedrooms === null || bedrooms < 0) {
      errors.push('Bedrooms must be a whole number (0 for a studio).');
      bedrooms = 0;
    } else if (bedrooms > MAX_BEDROOMS) {
      bedrooms = MAX_BEDROOMS;
      warnings.push('Bedrooms capped at ' + MAX_BEDROOMS + ' for this estimate.');
    }

    var bathrooms = 0;
    if (!isNum(input.bathrooms)) {
      errors.push('Bathrooms must be a number in half steps (minimum 0.5).');
    } else {
      bathrooms = Number(input.bathrooms);
      if (bathrooms < 0.5 || Math.abs(bathrooms * 2 - Math.round(bathrooms * 2)) > 1e-9) {
        errors.push('Bathrooms must be in half steps (minimum 0.5).');
      } else if (bathrooms > MAX_BATHROOMS) {
        bathrooms = MAX_BATHROOMS;
        warnings.push('Bathrooms capped at ' + MAX_BATHROOMS + ' for this estimate.');
      }
    }

    var sqft = null;
    var sqftInput = input.sqft === undefined ? null : input.sqft;
    if (sqftInput !== null && sqftInput !== '' && sqftInput !== 0 && sqftInput !== '0') {
      var parsedSqft = parseWhole(sqftInput);
      if (parsedSqft === null || parsedSqft < 0) {
        errors.push('Floor area must be a whole number of sqft.');
      } else {
        sqft = parsedSqft;
        if (sqft > MAX_SQFT) {
          sqft = MAX_SQFT;
          warnings.push('Floor area capped at 100,000 sqft for this estimate.');
        }
      }
    }

    var extraByHandle = {};
    (config.extras || []).forEach(function (extra) { extraByHandle[extra.handle] = extra; });
    var extrasInput = input.extras === undefined ? [] : input.extras;
    var selectedExtras = [];
    if (!Array.isArray(extrasInput)) {
      errors.push('Extras must be a list.');
    } else if (extrasInput.length > MAX_EXTRA_LINES) {
      errors.push('Too many extras selected.');
    } else {
      var merged = {};
      var mergedOrder = [];
      extrasInput.forEach(function (line) {
        if (!line || typeof line !== 'object' || typeof line.handle !== 'string' ||
            !extraByHandle[line.handle]) {
          errors.push('One of the selected extras is not available.');
          return;
        }
        var qty = parseWhole(line.qty === undefined ? 1 : line.qty);
        if (qty === null || qty < 1) {
          errors.push('Extra quantities must be whole numbers of at least 1.');
          return;
        }
        if (!has(merged, line.handle)) mergedOrder.push(line.handle);
        merged[line.handle] = (merged[line.handle] || 0) + qty;
      });
      mergedOrder.forEach(function (handle) {
        var extra = extraByHandle[handle];
        var qty = merged[handle];
        var maxQty = extra.maxQty === undefined ? 1 : Number(extra.maxQty);
        if (qty > maxQty) {
          qty = maxQty;
          warnings.push(extra.name + ' quantity capped at ' + maxQty + '.');
        }
        var allowedTypes = extra.cleanTypes || [];
        if (cleanType && allowedTypes.length && allowedTypes.indexOf(cleanType.handle) === -1) {
          errors.push(extra.name + ' is not available for this clean type.');
          return;
        }
        selectedExtras.push({ extra: extra, qty: qty });
      });
    }

    var petCount = parseWhole(input.petCount === undefined ? 0 : input.petCount);
    if (petCount === null || petCount < 0) {
      errors.push('Number of pets must be a whole number.');
      petCount = 0;
    } else if (petCount > MAX_PETS) {
      petCount = MAX_PETS;
      warnings.push('Pets capped at ' + MAX_PETS + ' for this estimate.');
    }

    var distanceMiles = 0;
    var distanceInput = input.distanceMiles === undefined ? 0 : input.distanceMiles;
    if (!isNum(distanceInput) || Number(distanceInput) < 0) {
      errors.push('Distance must be a number of miles (0 or more).');
    } else {
      distanceMiles = Number(distanceInput);
      if (distanceMiles > MAX_MILES) {
        distanceMiles = MAX_MILES;
        warnings.push('Distance capped at ' + MAX_MILES + ' miles for this estimate.');
      }
    }

    var parking = input.parking === undefined ? 'free' : input.parking;
    if (typeof parking !== 'string' || PARKING_OPTIONS.indexOf(parking) === -1) {
      errors.push('Please choose the parking situation.');
      parking = 'free';
    }

    var preferredDate = input.preferredDate === undefined ? null : input.preferredDate;
    var dateFlags = [];
    if (typeof preferredDate !== 'string' || !isValidDate(preferredDate)) {
      errors.push('Please choose a valid preferred date.');
      preferredDate = null;
    } else {
      if (preferredDate < today) {
        dateFlags.push('that date has already passed');
      } else if (preferredDate < addDays(today, Number(config.leadTimeDays))) {
        dateFlags.push('inside our usual ' + Number(config.leadTimeDays) + '-day lead time');
      }
      if (preferredDate > addDays(today, 365)) dateFlags.push('more than a year ahead');
      if ((config.blackoutDates || []).indexOf(preferredDate) !== -1) {
        dateFlags.push('a day we are usually closed');
      }
      dateFlags.forEach(function (flag) {
        warnings.push('Preferred date is ' + flag + ' — please confirm with us.');
      });
    }

    if (errors.length) {
      return fail(errors.filter(function (e, idx) { return errors.indexOf(e) === idx; }));
    }

    var estimateValidUntil = addDays(today, Number(config.quoteValidityDays));
    var reference = 'HC-' + preferredDate.replace(/-/g, '') + '-' + bedrooms + 'B' +
      numberLabel(bathrooms) + 'BA-' + cleanType.handle;
    var weekend = isWeekend(preferredDate);
    var contactRequired = Number(config.maxMiles) > 0 && distanceMiles > Number(config.maxMiles);

    var sqftOver = sqft === null ? 0 : Math.max(0, sqft - Number(config.includedSqft));
    var homeBase = money(Number(config.basePrice) +
      bedrooms * Number(config.pricePerBedroom) +
      bathrooms * Number(config.pricePerBathroom) +
      sqftOver * Number(config.pricePerSqftOver));
    var homeAfterMultipliers = money(homeBase * Number(cleanType.multiplier) * conditionMultiplier);
    var discountPercent = forcedOneTime ? 0 : Number(frequency.discountPercent);
    var discountedHome = money(homeAfterMultipliers * (1 - discountPercent / 100));
    var frequencyDiscountAmount = money(homeAfterMultipliers - discountedHome);

    var applyFirstVisitMultiplier = isRecurring ||
      (config.oneTimeUsesFirstVisitMultiplier === true && !forcedOneTime);
    var firstVisitHome = applyFirstVisitMultiplier
      ? money(discountedHome * Number(config.firstVisitMultiplier))
      : discountedHome;

    var extraLines = [];
    var firstExtrasTotal = 0;
    var recurringExtrasTotal = 0;
    selectedExtras.forEach(function (line) {
      var extra = line.extra;
      var lineTotal = money(Number(extra.price) * line.qty);
      var recurring = extra.recurring === undefined ? true : extra.recurring === true;
      extraLines.push({
        handle: extra.handle, name: extra.name, qty: line.qty,
        unitPrice: money(Number(extra.price)), lineTotal: lineTotal, recurring: recurring
      });
      firstExtrasTotal = money(firstExtrasTotal + lineTotal);
      if (recurring) recurringExtrasTotal = money(recurringExtrasTotal + lineTotal);
    });

    var petFeeTotal = petCount > 0
      ? money(Number(config.petFee) + (petCount - 1) * Number(config.petCountFee)) : 0;
    var travelFee = money(Math.max(0, distanceMiles - Number(config.freeMiles)) *
      Number(config.pricePerMile));
    var parkingFeeTotal = parking === 'free' ? 0 : money(Number(config.parkingFee));

    function visit(subtotal) {
      var surcharge = weekend
        ? money(subtotal * Number(config.weekendSurchargePercent) / 100) : 0;
      var total = money(subtotal + surcharge);
      var minimumApplied = total < Number(config.minimumCharge);
      if (minimumApplied) total = money(Number(config.minimumCharge));
      var roundTo = Number(config.roundTo);
      if (roundTo > 0) {
        total = money(Math.round(total / roundTo + 1e-9) * roundTo);
        if (total < Number(config.minimumCharge)) {
          total = money(Math.ceil(Number(config.minimumCharge) / roundTo) * roundTo);
        }
      }
      var tax = money(total * Number(config.taxPercent) / 100);
      return {
        surcharge: surcharge, minimumApplied: minimumApplied,
        tax: tax, total: money(total + tax)
      };
    }

    var firstVisitSubtotal = money(firstVisitHome + firstExtrasTotal +
      petFeeTotal + travelFee + parkingFeeTotal);
    var first = visit(firstVisitSubtotal);
    var recurringSubtotal = null;
    var recurring = null;
    if (isRecurring) {
      recurringSubtotal = money(discountedHome + recurringExtrasTotal +
        petFeeTotal + travelFee + parkingFeeTotal);
      recurring = visit(recurringSubtotal);
    }

    var firstVisitTotal = contactRequired ? null : first.total;
    var recurringTotal = (contactRequired || !recurring) ? null : recurring.total;
    var deposit = contactRequired ? null
      : money(first.total * Number(config.depositPercent) / 100);
    var balance = contactRequired ? null : money(first.total - deposit);

    var symbol = config.currencySymbol;
    var lines = [];
    lines.push('Home cleaning estimate — ' + config.businessName);
    lines.push('Reference: ' + reference);
    lines.push('Estimate valid until: ' + estimateValidUntil);
    var cleanLine = 'Clean type: ' + cleanType.name;
    if (forcedOneTime) {
      cleanLine += ' · One-time';
    } else if (isRecurring) {
      cleanLine += ' · ' + frequency.name + ' (-' + percentLabel(discountPercent) + '%)';
    } else {
      cleanLine += ' · ' + frequency.name;
    }
    lines.push(cleanLine);
    var homeLine = 'Home: ' + (bedrooms === 0 ? 'Studio'
      : bedrooms + ' bedroom' + (bedrooms === 1 ? '' : 's')) +
      ', ' + numberLabel(bathrooms) + ' bathroom' + (bathrooms === 1 ? '' : 's');
    if (sqft !== null) {
      homeLine += ', ' + String(sqft).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' sqft';
    }
    lines.push(homeLine);
    if (condition && conditionMultiplier !== 1) {
      lines.push('Condition: ' + condition.name);
    }
    if (extraLines.length) {
      var names = extraLines.map(function (line) {
        var name = line.name + (line.qty > 1 ? ' x ' + line.qty : '');
        if (isRecurring && !line.recurring) name += ' (first visit only)';
        return name;
      });
      lines.push('Extras: ' + names.join(', '));
    }
    lines.push('Pets in home: ' + (petCount > 0 ? 'Yes (' + petCount + ')' : 'No'));
    var travelLine = 'Travel: ' + numberLabel(distanceMiles) + ' mile' +
      (distanceMiles === 1 ? '' : 's');
    if (contactRequired) {
      travelLine += ' (beyond our usual area)';
    } else if (travelFee > 0) {
      travelLine += ' (' + numberLabel(distanceMiles - Number(config.freeMiles)) +
        ' miles beyond free area: ' + formatMoney(symbol, travelFee) + ')';
    } else {
      travelLine += ' (within free area)';
    }
    var parkingLabel = { free: 'Free on street', paid: 'Paid parking',
      'none-available': 'No parking available' }[parking];
    travelLine += ' · Parking: ' + parkingLabel +
      (parkingFeeTotal > 0 ? ' (' + formatMoney(symbol, parkingFeeTotal) + ')' : '');
    lines.push(travelLine);
    var dateLine = 'Preferred date: ' + preferredDate + ' (subject to availability';
    if (dateFlags.length) {
      dateLine += ' — note: ' + dateFlags.join('; ') + ', please confirm';
    }
    lines.push(dateLine + ')');

    if (contactRequired) {
      lines.push('This home is beyond our usual travel area, so please contact ' +
        config.businessName + ' for a quote — no estimate is shown.');
    } else {
      if (first.surcharge > 0 || (recurring && recurring.surcharge > 0)) {
        lines.push('Weekend surcharge (' +
          percentLabel(Number(config.weekendSurchargePercent)) + '%) included.');
      }
      if (Number(config.taxPercent) > 0) {
        var taxLine = 'Tax (' + percentLabel(Number(config.taxPercent)) + '%): ' +
          formatMoney(symbol, first.tax);
        if (recurring) {
          taxLine += ' first visit, ' + formatMoney(symbol, recurring.tax) +
            ' per visit after';
        }
        lines.push(taxLine + ' (included in totals)');
      }
      if (isRecurring) {
        lines.push('First visit: ' + formatMoney(symbol, first.total) +
          ' · Then per visit: ' + formatMoney(symbol, recurring.total));
      } else {
        lines.push('Total: ' + formatMoney(symbol, first.total) + ' ' +
          String(config.currencyCode).toUpperCase());
      }
      if (Number(config.depositPercent) > 0) {
        lines.push('Deposit to confirm: ' + formatMoney(symbol, deposit) +
          ' · Balance: ' + formatMoney(symbol, balance));
      }
    }
    var disclaimer = String(config.disclaimerText || '').trim();
    if (disclaimer === '') {
      disclaimer = 'This is an estimate only — final price confirmed by {businessName} ' +
        'after checking the home. No booking or payment has been taken.';
    }
    lines.push(disclaimer.split('{businessName}').join(config.businessName));
    var enquiryText = lines.join('\n');

    var whatsappUrl = null;
    var digits = String(config.whatsappNumber || '').replace(/\D+/g, '');
    if (digits !== '') {
      whatsappUrl = 'https://wa.me/' + digits + '?text=' + encodeURIComponent(enquiryText);
    }
    var mailtoUrl = null;
    if (config.enquiryEmail) {
      mailtoUrl = 'mailto:' + config.enquiryEmail +
        '?subject=' + encodeURIComponent('Home cleaning estimate ' + reference) +
        '&body=' + encodeURIComponent(enquiryText);
    }

    return {
      ok: true, errors: [],
      warnings: warnings.filter(function (w, idx) { return warnings.indexOf(w) === idx; }),
      contactRequired: contactRequired, reference: reference,
      estimateValidUntil: estimateValidUntil,
      cleanType: { handle: cleanType.handle, name: cleanType.name,
        multiplier: Number(cleanType.multiplier) },
      frequency: { handle: frequency.handle, name: frequency.name,
        discountPercent: discountPercent, recurring: isRecurring },
      forcedOneTime: forcedOneTime, isRecurring: isRecurring,
      condition: condition ? { handle: condition.handle, name: condition.name,
        multiplier: conditionMultiplier } : null,
      bedrooms: bedrooms, bathrooms: bathrooms, sqft: sqft,
      homeBase: homeBase, homeAfterMultipliers: homeAfterMultipliers,
      frequencyDiscountAmount: frequencyDiscountAmount,
      discountedHome: discountedHome, firstVisitHome: firstVisitHome,
      extraLines: extraLines, firstExtrasTotal: firstExtrasTotal,
      recurringExtrasTotal: recurringExtrasTotal, petFeeTotal: petFeeTotal,
      travelFee: travelFee, parkingFeeTotal: parkingFeeTotal,
      distanceMiles: distanceMiles, parking: parking,
      preferredDate: preferredDate, isWeekend: weekend,
      weekendSurchargeFirst: first.surcharge,
      weekendSurchargeRecurring: recurring ? recurring.surcharge : null,
      firstVisitSubtotal: firstVisitSubtotal, recurringSubtotal: recurringSubtotal,
      minimumAppliedFirst: first.minimumApplied,
      minimumAppliedRecurring: recurring ? recurring.minimumApplied : false,
      taxFirst: first.tax, taxRecurring: recurring ? recurring.tax : null,
      firstVisitTotal: firstVisitTotal, recurringTotal: recurringTotal,
      total: firstVisitTotal, deposit: deposit, balance: balance,
      enquiryText: enquiryText, whatsappUrl: whatsappUrl, mailtoUrl: mailtoUrl
    };
  }

  var api = {
    validateConfig: validateConfig,
    calculate: calculate,
    formatMoney: formatMoney,
    isValidDate: isValidDate,
    addDays: addDays,
    isWeekend: isWeekend
  };
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  global.HomeCleaningQuoteDesk = api;

  // ---- Browser widget (skipped under Node) ----
  if (typeof document === 'undefined') return;

  function initWidget(root) {
    var config;
    try {
      config = JSON.parse(root.getAttribute('data-hcqd-config'));
    } catch (e) {
      return;
    }
    var form = root.querySelector('[data-hcqd-form]');
    if (!form) return;
    var errorsEl = root.querySelector('[data-hcqd-errors]');
    var warningsEl = root.querySelector('[data-hcqd-warnings]');
    var summaryEl = root.querySelector('[data-hcqd-summary]');
    var whatsappBtn = root.querySelector('[data-hcqd-whatsapp]');
    var emailBtn = root.querySelector('[data-hcqd-email]');
    var printBtn = root.querySelector('[data-hcqd-print]');

    function field(name) { return form.querySelector('[name="' + name + '"]'); }
    function checkedValue(name) {
      var el = form.querySelector('[name="' + name + '"]:checked');
      return el ? el.value : '';
    }

    function gather() {
      var extras = [];
      form.querySelectorAll('[data-hcqd-extra]').forEach(function (box) {
        if (!box.checked) return;
        var handle = box.getAttribute('data-hcqd-extra');
        var qtyInput = form.querySelector('[data-hcqd-extra-qty="' + handle + '"]');
        extras.push({ handle: handle, qty: qtyInput ? qtyInput.value : 1 });
      });
      var petsBox = field('pets');
      var petCountInput = field('petCount');
      return {
        cleanTypeHandle: checkedValue('cleanTypeHandle'),
        frequencyHandle: checkedValue('frequencyHandle'),
        conditionHandle: field('conditionHandle') ? field('conditionHandle').value : undefined,
        bedrooms: field('bedrooms').value,
        bathrooms: field('bathrooms').value,
        sqft: field('sqft').value,
        extras: extras,
        petCount: petsBox && petsBox.checked ? (petCountInput ? petCountInput.value : 1) : 0,
        distanceMiles: field('distanceMiles').value,
        parking: field('parking').value,
        preferredDate: field('preferredDate').value
      };
    }

    function update() {
      var result = calculate(config, gather());
      if (!result.ok) {
        errorsEl.textContent = result.errors.join(' ');
        if (warningsEl) warningsEl.textContent = '';
        summaryEl.textContent = '';
        if (whatsappBtn) whatsappBtn.removeAttribute('href');
        if (emailBtn) emailBtn.removeAttribute('href');
        return;
      }
      errorsEl.textContent = '';
      if (warningsEl) warningsEl.textContent = result.warnings.join(' ');
      summaryEl.textContent = result.enquiryText;
      if (whatsappBtn && result.whatsappUrl) whatsappBtn.href = result.whatsappUrl;
      if (emailBtn && result.mailtoUrl) emailBtn.href = result.mailtoUrl;
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', function (event) { event.preventDefault(); });
    if (printBtn) {
      printBtn.addEventListener('click', function () { global.print(); });
    }
    update();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-hcqd-root]').forEach(initWidget);
  });
})(typeof window !== 'undefined' ? window : globalThis);
