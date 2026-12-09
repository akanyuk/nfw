<?php
/**
 * Regression tests for the NFW media security helpers.
 *
 * Run: php tests/media_security_test.php
 */

$root = dirname(__DIR__);
$helpers = $root . '/helpers/media_security.php';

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

assert_same('media security helpers exist', true, file_exists($helpers));
if (file_exists($helpers)) {
    require_once $helpers;

    // Non-secure uploads land in the public webroot: no executable/web-rendered types.
    assert_same('allows png in webroot', true, nfw_media_upload_basename_allowed('preview.png', false));
    assert_same('allows zip in webroot', true, nfw_media_upload_basename_allowed('release.zip', false));
    assert_same('rejects html in webroot', false, nfw_media_upload_basename_allowed('evil.html', false));
    assert_same('rejects tpl in webroot', false, nfw_media_upload_basename_allowed('evil.tpl', false));
    assert_same('rejects php in webroot', false, nfw_media_upload_basename_allowed('evil.php', false));
    assert_same('rejects php hidden behind a dot', false, nfw_media_upload_basename_allowed('evil.php.jpg', false));
    assert_same('rejects uppercase extension', false, nfw_media_upload_basename_allowed('evil.SVG', false));
    assert_same('rejects path separators', false, nfw_media_upload_basename_allowed('../evil.png', false));
    assert_same('rejects empty name', false, nfw_media_upload_basename_allowed('', false));
    assert_same('secure storage keeps demo file names', true, nfw_media_upload_basename_allowed('demo.html', true));

    // Only known record templates may be rendered by media action=list.
    assert_same('allows records.js template', true, nfw_media_records_template_allowed('records.js'));
    assert_same('allows CKE_list template', true, nfw_media_records_template_allowed('CKE_list'));
    assert_same('rejects traversal template', false, nfw_media_records_template_allowed('../../../public_html/media/events/rce'));
    assert_same('rejects arbitrary template', false, nfw_media_records_template_allowed('evil'));

    // Template lookup must stay inside the templates directory.
    $templates = $root . '/templates';
    assert_same('template path inside root', true, nfw_template_path_is_safe($templates, 'admin.tpl'));
    assert_same('template path traversal rejected', false, nfw_template_path_is_safe($templates, '../../../public_html/index.php'));
}

echo "\n1..$assertions\n";
if ($failures) {
    echo "not ok - $failures of $assertions assertions failed\n";
    exit(1);
}

echo "ok - all $assertions assertions passed\n";
exit(0);
