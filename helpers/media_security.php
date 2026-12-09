<?php
/**
 * Security helpers for the media module and template lookup.
 *
 * They are pure functions so they can be covered by tests without a database.
 * The code keeps the framework's PHP 5.4 compatibility (no type hints).
 */

/**
 * File extensions that must never be written into a public webroot.
 *
 * @return array
 */
function nfw_media_dangerous_extensions() {
    static $extensions = array(
        'php', 'php3', 'php4', 'php5', 'php7', 'php8',
        'phtml', 'pht', 'phar', 'inc',
        'cgi', 'fcgi', 'pl', 'py', 'rb', 'sh', 'bash',
        'htaccess', 'htpasswd',
        'html', 'htm', 'xhtml', 'shtml', 'shtm',
        'svg', 'svgz', 'xml', 'xsl', 'xslt',
        'js', 'mjs', 'tpl', 'twig',
        'asp', 'aspx', 'jsp', 'jspx',
    );

    return $extensions;
}

/**
 * Whether a file basename may be stored by the media module.
 *
 * Non-secure storage is served directly by the web server, so executable and
 * web-rendered extensions are rejected there. Secure storage keeps files
 * outside the webroot and serves them through the media controller.
 *
 * @param string $basename
 * @param bool $secureStorage
 * @return bool
 */
function nfw_media_upload_basename_allowed($basename, $secureStorage) {
    if (!is_string($basename)) {
        return false;
    }

    $basename = trim($basename);
    if ($basename === '' || $basename === '.' || $basename === '..') {
        return false;
    }

    if (strpbrk($basename, "/\\") !== false) {
        return false;
    }

    if ($secureStorage) {
        return true;
    }

    $parts = explode('.', strtolower($basename));
    array_shift($parts);
    $dangerous = nfw_media_dangerous_extensions();
    foreach ($parts as $extension) {
        if (in_array($extension, $dangerous, true)) {
            return false;
        }
    }

    return true;
}

/**
 * Records templates that `media::actionList` is allowed to render.
 *
 * @param string $template
 * @return bool
 */
function nfw_media_records_template_allowed($template) {
    return is_string($template)
        && in_array($template, array('records.js', 'CKE_list'), true);
}

/**
 * Whether `$relative` resolves to a file inside `$templatesRoot`.
 *
 * Used by NFW::findTemplatePath() so a user supplied template name cannot
 * include PHP files from outside the templates directory.
 *
 * @param string $templatesRoot
 * @param string $relative
 * @return bool
 */
function nfw_template_path_is_safe($templatesRoot, $relative) {
    if (!is_string($templatesRoot) || !is_string($relative)) {
        return false;
    }

    $root = realpath($templatesRoot);
    if ($root === false) {
        return false;
    }

    $full = realpath($templatesRoot . '/' . $relative);
    if ($full === false || !is_file($full)) {
        return false;
    }

    $root = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    return strpos($full, $root) === 0;
}
