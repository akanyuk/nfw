<?php
/**
 * Regression tests for the NFW High-severity security fixes.
 *
 * Run: php tests/request_security_test.php
 */

$root = dirname(__DIR__);
$helpers = $root . '/helpers/request_security.php';

$failures = 0;
$assertions = 0;

function assert_same(string $name, $expected, $actual): void {
    global $failures, $assertions;
    $assertions++;
    if ($expected === $actual) {
        echo "ok - $name\n";
    } else {
        $failures++;
        echo "not ok - $name\n";
        echo "    expected: " . var_export($expected, true) . "\n";
        echo "    actual:   " . var_export($actual, true) . "\n";
    }
}

function assert_source_contains(string $name, string $needle, string $file): void {
    global $root;
    $path = $root . '/' . $file;
    $source = file_exists($path) ? file_get_contents($path) : '';
    assert_same($name, true, strpos($source, $needle) !== false);
}

function assert_source_not_contains(string $name, string $needle, string $file): void {
    global $root;
    $path = $root . '/' . $file;
    $source = file_exists($path) ? file_get_contents($path) : '';
    assert_same($name, false, strpos($source, $needle) !== false);
}

assert_same('request security helpers exist', true, file_exists($helpers));
if (file_exists($helpers)) {
    require_once $helpers;

    assert_same('site_url wins over Host', 'https://events.retroscene.org',
        nfw_site_url('https://events.retroscene.org/', 'http', 'evil.example'));
    assert_same('site_url falls back to host', 'https://example.org',
        nfw_site_url('', 'https', 'example.org'));

    assert_same('accepts local admin path', '/admin/users?x=1', nfw_safe_local_path('/admin/users?x=1'));
    assert_same('rejects protocol relative redirect', '', nfw_safe_local_path('//evil.example/x'));
    assert_same('rejects absolute redirect', '', nfw_safe_local_path('https://evil.example/x'));
    assert_same('rejects header injection in redirect', '', nfw_safe_local_path("/x\r\nSet-Cookie: a=b"));

    assert_same('int list filters injection', '1,2,3', nfw_sql_int_in(array('1', '2 OR 1=1', array('x'), 3.9)));
    assert_same('int list keeps negative values', '-1,0', nfw_sql_int_in(array('-1', '0')));
}

assert_source_contains(
    'NFW uses site_url for absolute_path',
    'nfw_site_url(',
    'NFW.php'
);
assert_source_contains(
    'active_record does not echo raw ids in load errors',
    "'Record not found ('.intval(\$id).')'",
    'modules/active_record.php'
);
assert_source_contains(
    'logs::fetch casts array filters to int',
    'nfw_sql_int_in(',
    'modules/logs.php'
);
assert_source_contains(
    'logs::fetch escapes string filters',
    "NFW::i()->db->escape(\$filter['message'])",
    'modules/logs.php'
);
assert_source_not_contains(
    'users read alias no longer grants admin',
    "'read' => array(",
    'modules/users.php'
);

echo "\n1..$assertions\n";
if ($failures) {
    echo "not ok - $failures of $assertions assertions failed\n";
    exit(1);
}

echo "ok - all $assertions assertions passed\n";
exit(0);
