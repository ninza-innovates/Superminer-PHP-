<?php
/**
 * The calculator Explorer control used to be href="#" with target=_blank,
 * so a click opened another copy of the calculator. It should open the
 * selected coin's http(s) URL, and stay inert when that URL is rejected.
 * Run from any working directory.
 */
$root = dirname(__DIR__);
if (!is_file($root . '/.env')) {
    if (!copy($root . '/.env.example', $root . '/.env')) {
        fwrite(STDERR, "Could not create .env from .env.example\n");
        exit(1);
    }
}

require_once $root . '/includes/html.php';

$failed = false;

function assert_true($condition, $message) {
    global $failed;
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        $failed = true;
    }
}

function assert_same($actual, $expected, $message) {
    assert_true($actual === $expected, $message . " (got " . var_export($actual, true) . ")");
}

assert_same(calculatorExplorerHref(null, 'Grin-CT32'), '#', 'missing coin list should not build an explorer URL');
assert_same(calculatorExplorerHref([], ''), '#', 'empty coin list should not build an explorer URL');
assert_same(
    calculatorExplorerHref(['Grin-CT32' => ['link' => 'https://whattomine.com/coins/324-grin-cuckatoo32']], ''),
    'https://whattomine.com/coins/324-grin-cuckatoo32',
    'a fresh form should use the first coin URL'
);
assert_same(
    calculatorExplorerHref(
        [
            'Bad' => ['link' => 'javascript:alert(1)'],
            'Good' => ['link' => 'https://example.com/ok'],
        ],
        'Good'
    ),
    'https://example.com/ok',
    'a posted coin should keep its own explorer URL'
);
assert_same(
    calculatorExplorerHref(['Bad' => ['link' => 'javascript:alert(1)']], 'Bad'),
    '#',
    'a rejected coin URL should not become an explorer link'
);
assert_same(
    calculatorExplorerHref(['Broken' => 'nope'], ''),
    '#',
    'a non-array coin should not build an explorer URL'
);

function render_calculator() {
    global $root;
    $cwd = getcwd();
    chdir($root . '/public');
    ob_start();
    try {
        require $root . '/public/calculator.php';
        return ob_get_clean();
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    } finally {
        if ($cwd !== false) {
            chdir($cwd);
        }
    }
}

function explorer_tag($html) {
    if (!preg_match('/<a\b[^>]*\bid="explorer_btn"[^>]*>/', $html, $matches)) {
        return '';
    }
    return $matches[0];
}

$cacheFile = $root . '/config/coins.json';
$original = file_get_contents($cacheFile);
$originalMtime = filemtime($cacheFile);
if ($original === false || $originalMtime === false) {
    fwrite(STDERR, "Could not read config/coins.json\n");
    exit(1);
}
$originalCoins = json_decode($original, true);
if (!is_array($originalCoins) || $originalCoins === []) {
    fwrite(STDERR, "config/coins.json needs a coin list\n");
    exit(1);
}
$firstName = array_key_first($originalCoins);
$firstLink = httpUrlOrHash($originalCoins[$firstName]['link'] ?? null);
$secondName = null;
$secondLink = '#';
foreach ($originalCoins as $name => $data) {
    if ($name === $firstName || !is_array($data)) {
        continue;
    }
    $secondName = $name;
    $secondLink = httpUrlOrHash($data['link'] ?? null);
    break;
}

try {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $fresh = render_calculator();
    $freshExplorer = explorer_tag($fresh);
    assert_true($freshExplorer !== '', 'GET calculator is missing the Explorer control');
    assert_true(strpos($fresh, 'href="#" target="_blank"') === false, 'GET Explorer still opens a blank tab to this page');
    if ($firstLink !== '#') {
        $escaped = htmlspecialchars($firstLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        assert_true(strpos($freshExplorer, 'href="' . $escaped . '"') !== false, 'GET Explorer did not use the first coin URL');
        assert_true(strpos($freshExplorer, 'target="_blank"') !== false, 'GET Explorer should still open a safe coin URL in a new tab');
        assert_true(strpos($freshExplorer, 'rel="noopener noreferrer"') !== false, 'GET Explorer should not keep the opener');
        assert_true(strpos($freshExplorer, 'aria-disabled="true"') === false, 'GET Explorer was disabled for a safe first coin');
    }

    if ($secondName !== null && $secondLink !== '#') {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'coin' => $secondName,
            'hardware' => '',
            'hashRate' => '100',
            'powerCost' => '0.1',
            'powerUsage' => '320',
            'hardwareCost' => '500',
        ];
        $posted = render_calculator();
        $postedExplorer = explorer_tag($posted);
        $escapedSecond = htmlspecialchars($secondLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        assert_true(strpos($postedExplorer, 'href="' . $escapedSecond . '"') !== false, 'POST Explorer did not follow the selected coin');
        assert_true(strpos($postedExplorer, 'rel="noopener noreferrer"') !== false, 'POST Explorer dropped rel=noopener');
    }

    $hostile = [
        'BadFirst' => [
            'link' => 'javascript:alert(1)',
            'profitability' => '1.25',
            'difficulty' => 10,
        ],
        'AmpCoin' => [
            'link' => 'https://example.com/a?b=1&c=2',
            'profitability' => '2',
            'difficulty' => 11,
        ],
        'Quoted' => [
            'link' => 'https://example.com/x" onclick="alert(1)',
            'profitability' => '3',
            'difficulty' => 12,
        ],
    ];
    if (file_put_contents($cacheFile, json_encode($hostile)) === false) {
        throw new RuntimeException('Could not write hostile coin cache');
    }

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $hostileGet = render_calculator();
    $hostileExplorer = explorer_tag($hostileGet);
    assert_true($hostileExplorer !== '', 'hostile cache dropped the Explorer control');
    assert_true(strpos($hostileExplorer, 'href=') === false, 'rejected first-coin URL was still an Explorer href');
    assert_true(strpos($hostileExplorer, 'target="_blank"') === false, 'rejected first-coin URL still opens a new tab');
    assert_true(strpos($hostileExplorer, 'aria-disabled="true"') !== false, 'rejected first-coin URL did not disable Explorer');
    assert_true(strpos($hostileGet, 'javascript:') === false, 'calculator kept a javascript Explorer URL');
    assert_true(strpos($hostileExplorer, 'href="#"') === false, 'rejected Explorer URL still points at this page');

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'coin' => 'AmpCoin',
        'hardware' => '',
        'hashRate' => '100',
        'powerCost' => '0.1',
        'powerUsage' => '320',
        'hardwareCost' => '500',
    ];
    $ampPosted = render_calculator();
    $ampExplorer = explorer_tag($ampPosted);
    assert_true(
        strpos($ampExplorer, 'href="https://example.com/a?b=1&amp;c=2"') !== false,
        'Explorer did not escape an ampersand in the selected coin URL'
    );
    assert_true(strpos($ampPosted, 'https://example.com/a?b=1&c=2') === false, 'Explorer emitted a raw ampersand');

    $_POST['coin'] = 'Quoted';
    $quoted = render_calculator();
    $quotedExplorer = explorer_tag($quoted);
    assert_true(strpos($quotedExplorer, 'href=') === false, 'quoted coin URL was still an Explorer href');
    assert_true(strpos($quoted, 'onclick="') === false, 'quoted coin URL broke out of the Explorer attribute');

    if (file_put_contents($cacheFile, '{}') === false) {
        throw new RuntimeException('Could not write empty coin cache');
    }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $empty = render_calculator();
    $emptyExplorer = explorer_tag($empty);
    assert_true($emptyExplorer !== '', 'empty coin list dropped the Explorer control');
    assert_true(strpos($emptyExplorer, 'target="_blank"') === false, 'empty coin list still opens Explorer in a new tab');
    assert_true(strpos($emptyExplorer, 'aria-disabled="true"') !== false, 'empty coin list did not disable Explorer');
} finally {
    file_put_contents($cacheFile, $original);
    touch($cacheFile, $originalMtime);
}

$js = file_get_contents($root . '/public/assets/js/script.js');
assert_true($js !== false, 'Could not read the page script');
assert_true(strpos($js, 'syncExplorerButton') !== false, 'page script does not sync the Explorer control');
assert_true(
    strpos($js, "document.getElementById('explorer_btn').href = dataHref") === false,
    'page script still copies a rejected data-href onto Explorer'
);
assert_true(
    strpos($js, "btn.removeAttribute('href')") !== false,
    'page script does not take Explorer off a rejected URL'
);

if ($failed) {
    exit(1);
}

echo "ok\n";
