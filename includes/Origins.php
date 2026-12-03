<?php

/**
 * Form URLs and the origins they are allowed to come from.
 *
 * Pure string handling with no WordPress calls, so the Unit suite covers it
 * without mocks. An origin here is always `https://host` or `https://host:port`,
 * lower case, with no path: the same shape iframe-resizer's `checkOrigin` list
 * and the browser's `MessageEvent.origin` use.
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class Origins
{
    /** The query parameter that tells a form it is embedded. */
    public const EMBED_PARAMETER = 'embedded';

    /**
     * The origin of an https URL, or null when the URL is not an https URL.
     *
     * A bare host (`forms.example.org`) is read as https, so an administrator
     * can paste either a host or a full URL into the allowed list.
     */
    public static function origin_of(string $url): ?string
    {
        $url = trim($url);

        if (! str_contains($url, '://')) {
            $url = 'https://'.$url;
        }

        $parts = parse_url($url);

        // parse_url() returns false for what it cannot parse, and isset() is false on false too.
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (strtolower($parts['scheme']) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower($parts['host']);

        if (preg_match('/^[a-z0-9.-]+$/', $host) !== 1) {
            return null;
        }

        $port = isset($parts['port']) && $parts['port'] !== 443 ? ':'.$parts['port'] : '';

        return 'https://'.$host.$port;
    }

    /**
     * Turn the allowed list as typed (one origin or host per line) into a
     * clean, de-duplicated list of origins. Lines that are not https are dropped.
     *
     * @return list<string>
     */
    public static function parse_list(string $raw): array
    {
        $origins = [];

        foreach (preg_split('/[\s,]+/', $raw) ?: [] as $line) {
            $origin = self::origin_of($line);

            if ($origin !== null && ! in_array($origin, $origins, true)) {
                $origins[] = $origin;
            }
        }

        return $origins;
    }

    /**
     * The URL's origin when it is on the allowed list, otherwise null.
     *
     * @param  list<string>  $allowed
     */
    public static function allowed_origin(string $url, array $allowed): ?string
    {
        if (! str_contains($url, '://')) {
            // A form URL must be absolute: a bare host is accepted only in the allowed list.
            return null;
        }

        $origin = self::origin_of($url);

        return $origin !== null && in_array($origin, $allowed, true) ? $origin : null;
    }

    /**
     * The URL with the `embedded` flag added, keeping its existing query string
     * (tracking tags and the like) and fragment as they are.
     *
     * A URL that already carries `embedded`, with or without a value, is left alone.
     */
    public static function embed_url(string $url): string
    {
        $url = trim($url);
        $fragment = '';
        $hash = strpos($url, '#');

        if ($hash !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        $query = parse_url($url, PHP_URL_QUERY);
        $params = [];

        if (is_string($query)) {
            parse_str($query, $params);
        }

        if (array_key_exists(self::EMBED_PARAMETER, $params)) {
            return $url.$fragment;
        }

        if (! str_contains($url, '?')) {
            $separator = '?';
        } elseif (str_ends_with($url, '?') || str_ends_with($url, '&')) {
            $separator = '';
        } else {
            $separator = '&';
        }

        return $url.$separator.self::EMBED_PARAMETER.$fragment;
    }
}
