<?php

/**
 * UAMSWeb\EmbeddedForms\Origins: pure string handling, no WordPress.
 *
 * @see includes/Origins.php
 */

declare(strict_types=1);

use UAMSWeb\EmbeddedForms\Origins;

it('reads the origin of an https URL', function (string $url, ?string $origin): void {
    expect(Origins::origin_of($url))->toBe($origin);
})->with([
    'path and query' => ['https://Forms.Example.org/a/b?x=1', 'https://forms.example.org'],
    'bare host' => ['forms.example.org', 'https://forms.example.org'],
    'default port dropped' => ['https://forms.example.org:443/x', 'https://forms.example.org'],
    'other port kept' => ['https://forms.example.org:8443/x', 'https://forms.example.org:8443'],
    'http refused' => ['http://forms.example.org', null],
    'javascript refused' => ['javascript:alert(1)', null],
    'credentials refused' => ['https://user:pass@forms.example.org', null],
    'user alone refused' => ['https://user@forms.example.org', null],
    'scheme in capitals' => ['HTTPS://forms.example.org', 'https://forms.example.org'],
    'surrounding spaces' => ['  https://forms.example.org/x  ', 'https://forms.example.org'],
    'host with an underscore refused' => ['https://forms_example.org', null],
    'empty' => ['  ', null],
    'not a URL' => ['https://', null],
]);

it('cleans and de-duplicates the allowed list', function (): void {
    $raw = "https://forms.example.org/path\nforms.example.org\n\nhttp://insecure.example.org, other.example.org";

    expect(Origins::parse_list($raw))->toBe(['https://forms.example.org', 'https://other.example.org']);
});

it('allows only absolute URLs from a listed origin', function (string $url, ?string $origin): void {
    expect(Origins::allowed_origin($url, ['https://forms.example.org']))->toBe($origin);
})->with([
    'listed' => ['https://forms.example.org/referral?embedded', 'https://forms.example.org'],
    'not listed' => ['https://evil.example.org/form', null],
    'look-alike host' => ['https://forms.example.org.evil.example/form', null],
    'bare host is not a form URL' => ['forms.example.org/referral', null],
    'http' => ['http://forms.example.org/referral', null],
    'surrounding spaces' => ['  https://forms.example.org/referral', 'https://forms.example.org'],
]);

it('adds the embedded flag and keeps the query string and fragment', function (string $url, string $expected): void {
    expect(Origins::embed_url($url))->toBe($expected);
})->with([
    'no query' => ['https://f.example.org/form', 'https://f.example.org/form?embedded'],
    'query kept' => ['https://f.example.org/form?utm_source=web&utm_campaign=x', 'https://f.example.org/form?utm_source=web&utm_campaign=x&embedded'],
    'fragment kept' => ['https://f.example.org/form?a=1#top', 'https://f.example.org/form?a=1&embedded#top'],
    'already bare' => ['https://f.example.org/form?embedded', 'https://f.example.org/form?embedded'],
    'already present, fragment kept' => ['https://f.example.org/form?embedded#top', 'https://f.example.org/form?embedded#top'],
    'already with a value' => ['https://f.example.org/form?embedded=1&a=2', 'https://f.example.org/form?embedded=1&a=2'],
    'trailing question mark' => ['https://f.example.org/form?', 'https://f.example.org/form?embedded'],
    'trailing ampersand' => ['https://f.example.org/form?a=1&', 'https://f.example.org/form?a=1&embedded'],
    'surrounding spaces' => [' https://f.example.org/form ', 'https://f.example.org/form?embedded'],
    'a key that only contains the word' => ['https://f.example.org/form?not_embedded=1', 'https://f.example.org/form?not_embedded=1&embedded'],
]);
