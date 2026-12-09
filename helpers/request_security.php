<?php
/**
 * Request/URL security helpers.
 *
 * Pure functions, PHP 5.4 compatible, covered by tests/request_security_test.php.
 */

/**
 * Returns the configured absolute site URL, or falls back to scheme + host.
 *
 * A configured `site_url` must win over the request Host header so generated
 * links (emails, tokens, redirects) cannot be poisoned by an attacker.
 *
 * @param mixed $configured
 * @param string $scheme
 * @param string $host
 * @return string
 */
function nfw_site_url($configured, $scheme, $host) {
    if (is_string($configured) && trim($configured) !== '') {
        return rtrim(trim($configured), '/');
    }

    $scheme = ($scheme === 'https') ? 'https' : 'http';
    $host = is_string($host) && $host !== '' ? $host : 'localhost';

    return $scheme . '://' . $host;
}

/**
 * Returns a local path suitable for a redirect, or an empty string.
 *
 * Rejects absolute URLs, protocol-relative URLs and header injection.
 *
 * @param mixed $value
 * @return string
 */
function nfw_safe_local_path($value) {
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    if ($value === '' || $value[0] !== '/') {
        return '';
    }

    if (substr($value, 0, 2) === '//') {
        return '';
    }

    if (strpbrk($value, "\r\n") !== false) {
        return '';
    }

    return $value;
}

/**
 * Builds a comma separated list of integers for an SQL `IN (...)` clause.
 *
 * Non-scalar values are skipped, every scalar is cast with intval().
 *
 * @param mixed $values
 * @return string
 */
function nfw_sql_int_in($values) {
    if (!is_array($values)) {
        return '';
    }

    $result = array();
    foreach ($values as $value) {
        if (!is_scalar($value)) {
            continue;
        }
        $result[] = (string) intval($value);
    }

    return implode(',', $result);
}
