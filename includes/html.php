<?php
/**
 * Coin links from the WhatToMine cache, and affiliate footer URLs from .env,
 * are copied into href and data-href. Only an http(s) URL without spaces,
 * quotes, or brackets is safe to emit. Anything else becomes "#" so a
 * javascript: link or a broken-out attribute cannot run from that value.
 *
 * @param mixed $link
 * @return string
 */
function httpUrlOrHash($link) {
    if (!is_string($link)) {
        return '#';
    }
    $link = trim($link);
    if (preg_match('#\Ahttps?://#i', $link) !== 1) {
        return '#';
    }
    if (preg_match('/[\x00-\x20\x7F"\'<>\\\\]/', $link) === 1) {
        return '#';
    }
    return $link;
}

/**
 * Explorer URL for the coin the calculator is showing.
 * A fresh form leaves every option unselected, so the browser shows the
 * first coin. A posted coin that is still listed stays selected. A missing
 * or rejected link becomes "#" so the button can stay off a blank tab.
 *
 * @param mixed $coins
 * @param mixed $selectedCoin
 * @return string
 */
function calculatorExplorerHref($coins, $selectedCoin) {
    if (!is_array($coins) || $coins === []) {
        return '#';
    }
    $coin = null;
    if (is_string($selectedCoin) && $selectedCoin !== '' && array_key_exists($selectedCoin, $coins)) {
        $coin = $selectedCoin;
    } else {
        foreach ($coins as $name => $_) {
            $coin = $name;
            break;
        }
    }
    $data = $coins[$coin] ?? null;
    return httpUrlOrHash(is_array($data) ? ($data['link'] ?? null) : null);
}
?>
