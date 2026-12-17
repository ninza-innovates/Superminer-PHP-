<?php
/**
 * The fixed footer used to cover the coin list. body { overflow: hidden }
 * plus a viewport-locked list height made every coin past the fold
 * unreachable when JavaScript did not run. The page scrolls, and the list
 * keeps bottom space at least as tall as the footer.
 * Run from any working directory.
 */
$root = dirname(__DIR__);

$failed = false;

function assert_true($condition, $message) {
    global $failed;
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        $failed = true;
    }
}

function css_rule($css, $selector) {
    $pattern = '/' . preg_quote($selector, '/') . '\s*\{([^}]*)\}/';
    if (!preg_match($pattern, $css, $matches)) {
        return '';
    }
    return $matches[1];
}

$cssPath = $root . '/public/assets/css/style.css';
$jsPath = $root . '/public/assets/js/script.js';
$css = file_get_contents($cssPath);
$js = file_get_contents($jsPath);
if ($css === false || $js === false) {
    fwrite(STDERR, "Could not read the stylesheet or the page script\n");
    exit(1);
}

$body = css_rule($css, 'body');
$main = css_rule($css, '#main-content');
$html = css_rule($css, 'html');
$header = css_rule($css, '.hero-section');
assert_true($body !== '', 'stylesheet is missing the body rule');
assert_true($main !== '', 'stylesheet is missing the main content rule');
assert_true($html !== '', 'stylesheet is missing the scroll padding rule');
assert_true($header !== '', 'stylesheet is missing the header rule');
assert_true(
    preg_match('/position\s*:\s*sticky/', $header) === 1,
    'the header scrolls away, so the menu is unreachable while reading the list'
);
assert_true(
    preg_match('/overflow\s*:\s*hidden/', $body) !== 1,
    'body still hides overflow, so the coin list cannot scroll without JavaScript'
);
assert_true(
    preg_match('/padding-bottom\s*:\s*12rem/', $main) === 1,
    'main content has no fallback space under the fixed footer'
);
assert_true(
    preg_match('/scroll-padding-bottom\s*:\s*12rem/', $html) === 1,
    'a focused coin can still sit under the fixed footer'
);
assert_true(strpos($js, '100vh') === false, 'the coin list is still locked to the viewport height');
assert_true(strpos($js, 'mainContent.style.height') === false, 'the coin list height is still forced from JavaScript');
assert_true(
    strpos($js, 'mainContent.style.paddingBottom = space') !== false,
    'JavaScript does not pad the list by the footer height'
);
assert_true(
    strpos($js, 'document.documentElement.style.scrollPaddingBottom = space') !== false,
    'JavaScript does not keep focused coins above the footer'
);
assert_true(strpos($js, 'footer.offsetHeight') !== false, 'footer space is not measured from the footer');
assert_true(strpos($js, "addEventListener('resize', reserveFooterSpace)") !== false, 'footer space is not updated on resize');

foreach (['index.php', 'calculator.php'] as $page) {
    $source = file_get_contents($root . '/public/' . $page);
    assert_true($source !== false && strpos($source, 'id="main-content"') !== false, "$page is missing the main content");
    assert_true($source !== false && strpos($source, 'id="site-footer"') !== false, "$page is missing the footer");
    assert_true($source !== false && strpos($source, 'fixed-bottom') !== false, "$page footer is no longer fixed");
}

if ($failed) {
    exit(1);
}

echo "ok\n";
