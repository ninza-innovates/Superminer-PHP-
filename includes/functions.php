<?php
// /var/www/html/superminer/includes/functions.php
require_once 'config.php';

/**
 * Load a config JSON object. A missing or invalid file yields an empty list
 * so the calculator can render instead of fatalling on the decode.
 *
 * @param string $path
 * @return array
 */
function readConfigJson($path) {
    if (!is_readable($path)) {
        return [];
    }
    $decoded = json_decode(file_get_contents($path), true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Calculates daily ROI based on hash rate, power cost, usage, and coin profitability.
 * @param float $hashRate Hash rate in MH/s
 * @param float $powerCost Power cost in $/kWh
 * @param float $powerUsage Power usage in watts
 * @param float $profitPerDay Daily profit from coin data
 * @return float Net daily profit
 */
function calculateROI($hashRate, $powerCost, $powerUsage, $profitPerDay) {
    $dailyCost = ($powerUsage / 1000) * $powerCost * 24; // Convert W to kW, cost per day
    $netProfit = ($profitPerDay * $hashRate) - $dailyCost; // Adjust profit by hash rate
    return round($netProfit, 2);
}

/**
 * Dollar text for an ROI result. A loss used to render as "$-7.8" inside a
 * success banner. The sign stays in front of the currency, and thousands
 * separators match the coin stats.
 *
 * @param mixed $amount
 * @return string
 */
function formatSignedUsd($amount) {
    if (!is_int($amount) && !is_float($amount)) {
        return '';
    }
    if (!is_finite($amount)) {
        return '';
    }
    $negative = $amount < 0;
    $text = number_format(abs($amount), 2);
    return ($negative ? '-$' : '$') . $text;
}

/**
 * Break-even label for a positive daily profit.
 * One decimal used to print "0 days" once the hardware paid for itself
 * in under about an hour. Longer paybacks stay in days. A shorter one
 * is shown in hours, or as under 0.1 hours when even that rounds to zero.
 *
 * @param mixed $hardwareCost
 * @param mixed $dailyProfit
 * @return string
 */
function formatBreakEvenDays($hardwareCost, $dailyProfit) {
    if (!is_int($hardwareCost) && !is_float($hardwareCost)) {
        return '';
    }
    if (!is_int($dailyProfit) && !is_float($dailyProfit)) {
        return '';
    }
    if (!is_finite($hardwareCost) || !is_finite($dailyProfit) || $dailyProfit <= 0 || $hardwareCost <= 0) {
        return '';
    }
    $days = $hardwareCost / $dailyProfit;
    if (!is_finite($days) || $days <= 0) {
        return '';
    }
    $roundedDays = round($days, 1);
    if (is_finite($roundedDays) && $roundedDays > 0) {
        return $roundedDays . ' days';
    }
    $roundedHours = round($days * 24, 1);
    if (!is_finite($roundedHours) || $roundedHours <= 0) {
        return 'Under 0.1 hours';
    }
    if ($roundedHours === 1.0) {
        return '1 hour';
    }
    return $roundedHours . ' hours';
}

/**
 * Hash rate, power cost, wattage, and hardware cost must be positive finite numbers.
 * Empty, non-numeric, zero, negative, and non-finite values are rejected.
 *
 * @param mixed $raw
 * @return float|null
 */
function positiveCalculatorNumber($raw) {
    if (is_int($raw) || is_float($raw)) {
        $value = (float) $raw;
    } elseif (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '' || !is_numeric($raw)) {
            return null;
        }
        $value = (float) $raw;
    } else {
        return null;
    }

    if (!is_finite($value) || $value <= 0) {
        return null;
    }
    return $value;
}

/**
 * Hash rate or wattage from a hardware preset, safe to copy into the form.
 * Nested values used to cast to "Array" and warn, which aborted the page
 * when warnings are exceptions. Only a finite number is returned.
 *
 * @param mixed $value
 * @return string|null
 */
function hardwarePresetNumber($value) {
    if (is_int($value)) {
        return (string) $value;
    }
    if (is_float($value)) {
        if (!is_finite($value)) {
            return null;
        }
        $text = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        return ($text === '' || $text === '-') ? '0' : $text;
    }
    if (!is_string($value)) {
        return null;
    }
    $value = trim($value);
    if ($value === '' || !is_numeric($value)) {
        return null;
    }
    $number = (float) $value;
    if (!is_finite($number)) {
        return null;
    }
    return $value;
}

/**
 * Profitability for a coin the calculator actually lists.
 * Cached rewards are often numeric strings, so those are accepted.
 *
 * @param mixed $coins
 * @param mixed $coin
 * @return float|null
 */
function calculatorCoinProfit($coins, $coin) {
    if (!is_string($coin) || $coin === '' || !is_array($coins) || !isset($coins[$coin]) || !is_array($coins[$coin])) {
        return null;
    }
    $profit = $coins[$coin]['profitability'] ?? null;
    if (!is_numeric($profit)) {
        return null;
    }
    $value = (float) $profit;
    if (!is_finite($value)) {
        return null;
    }
    return $value;
}

/**
 * Format a cached coin stat for the home page.
 * number_format() throws when profitability or difficulty is not a number,
 * so those values become null and the page can show a placeholder.
 *
 * @param mixed $value
 * @param int $decimals
 * @return string|null
 */
function formatCoinNumber($value, $decimals) {
    if (is_string($value)) {
        $value = trim($value);
    }
    if (is_int($value) || is_float($value)) {
        $number = (float) $value;
    } elseif (is_string($value) && is_numeric($value)) {
        $number = (float) $value;
    } else {
        return null;
    }
    if (!is_finite($number)) {
        return null;
    }
    return number_format($number, (int) $decimals);
}
?>