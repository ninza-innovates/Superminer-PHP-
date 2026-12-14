<?php
/**
 * Phones had no way between the coin list and the calculator. The menu
 * used d-md-flex, so it was hidden below 768px, and the control was an
 * unlabeled link. Both pages should show a named menu button below the
 * desktop breakpoint, with the menu aligned to that button.
 * Run from any working directory.
 */
$root = dirname(__DIR__);
if (!is_file($root . '/.env')) {
    if (!copy($root . '/.env.example', $root . '/.env')) {
        fwrite(STDERR, "Could not create .env from .env.example\n");
        exit(1);
    }
}

$failed = false;

function assert_true($condition, $message) {
    global $failed;
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        $failed = true;
    }
}

function render_public($script) {
    global $root;
    $cwd = getcwd();
    chdir($root . '/public');
    ob_start();
    try {
        require $root . '/public/' . $script;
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

function site_menu($html) {
    if (!preg_match('/<div class="dropdown d-flex d-lg-none">.*?<\/div>/s', $html, $matches)) {
        return '';
    }
    return $matches[0];
}

function assert_site_menu($html, $page, $activeHref) {
    assert_true(strpos($html, 'd-md-flex') === false, "$page still hides the menu below the md breakpoint");
    assert_true(strpos($html, 'header-nav d-lg-flex d-none') !== false, "$page dropped the desktop nav");
    $menu = site_menu($html);
    assert_true($menu !== '', "$page is missing the phone menu");
    assert_true(strpos($menu, '<button type="button"') !== false, "$page menu is not a button");
    assert_true(strpos($menu, 'aria-label="Menu"') !== false, "$page menu button has no accessible name");
    assert_true(strpos($menu, 'aria-hidden="true"') !== false, "$page menu icon is not hidden from assistive tech");
    assert_true(strpos($menu, 'href="#"') === false, "$page menu still uses a hash link");
    assert_true(strpos($menu, 'dropdown-menu-end') !== false, "$page menu can open off the right edge");
    assert_true(strpos($menu, 'href="./"') !== false, "$page menu is missing the coin list");
    assert_true(strpos($menu, 'href="calculator.php"') !== false, "$page menu is missing the calculator");
    assert_true(
        strpos($menu, 'dropdown-item active" href="' . $activeHref . '"') !== false,
        "$page menu does not mark $activeHref current"
    );
}

$cacheFile = $root . '/config/coins.json';
$originalMtime = filemtime($cacheFile);
if ($originalMtime === false || touch($cacheFile) === false) {
    fwrite(STDERR, "Could not refresh coin cache mtime\n");
    exit(1);
}

try {
    $home = render_public('index.php');
    $calculator = render_public('calculator.php');
} catch (Throwable $e) {
    fwrite(STDERR, "page render failed: " . $e->getMessage() . "\n");
    $home = '';
    $calculator = '';
} finally {
    touch($cacheFile, $originalMtime);
}

assert_site_menu($home, 'home page', './');
assert_site_menu($calculator, 'calculator', 'calculator.php');

if ($failed) {
    exit(1);
}

echo "ok\n";
