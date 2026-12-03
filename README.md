# UAMS Embedded Forms

A WordPress plugin that embeds forms from allowed sites with a block. The frame is sized to the form by [iframe-resizer](https://iframe-resizer.com), so the page never shows a second scroll bar or a cut-off form. Built from [`UAMS-Web/wordpress-plugin-template`](https://github.com/UAMS-Web/wordpress-plugin-template) and runs alongside the `uams-2020` theme.

## Using the block

1. **Allow the form's origin.** Under Network Admin > Settings > Embedded Forms (Settings > Embedded Forms on a single site), add the form site's origin, one per line: `https://forms.example.org`. Only https is accepted. A form from any other origin does not render, and the editor says why.
2. **Add the block.** Insert **Embedded Form** and paste the form's address.
3. **Set the heading.** Choose its level (H2 to H6), and turn on **Hide the heading** to hide it on screen while screen readers still read it.

The frame's `title` starts as the heading (or "Embedded form" without one). iframe-resizer 5.5.9 then replaces it with the form page's own `<title>` once the form loads, even though the frame already has one, so the form page's title is what screen readers announce for the frame.

The plugin adds `embedded` to the form's address and keeps the rest of its query string (tracking tags and the like) and its fragment. An address that already carries `embedded` is left alone.

### What the form's site provides

- iframe-resizer's child script (`@iframe-resizer/child`, version 5), loaded on the form's pages.
- A `Content-Security-Policy: frame-ancestors` (or equivalent) that allows the embedding site.

### How it fits together

| Path | Purpose |
| --- | --- |
| `uamswp-embedded-forms.php` | The main file: plugin header, direct-access guard, PHP floor guard. |
| `includes/Origins.php` | Pure URL handling: a URL's origin, the allowed list, adding `embedded`. |
| `includes/Settings.php` | The allowed origins, a network option, and its screen. |
| `includes/Block.php` | Registers the scripts and the block, and renders it on the server. |
| `blocks/embedded-form/` | `block.json` and the block's front-end style. |
| `assets/js/editor.js` | The editor UI, written against the `wp.*` globals with no build step. |
| `assets/js/view.js` | Starts iframe-resizer on each frame, trusting only that frame's own origin. |
| `assets/vendor/iframe-resizer/` | iframe-resizer's parent script, 5.5.9, and its license. |
| `uninstall.php` | Deletes the allowed list and the version option. Multisite-aware. |
| `tests/` | Pest unit suite and PHPUnit 9.6 integration suite. |

The scripts load only on pages that render the block. Each frame's `checkOrigin` is that form's own origin, never `false`.

## Develop

```bash
composer install
composer setup:integration            # the integration suite's own Composer setup
composer test:unit                    # Pest
composer test:integration             # PHPUnit 9.6 against WordPress and a database
composer stan                         # PHPStan
composer test:pint                    # formatting (composer fix:pint to apply)
composer test:phpcs                   # WordPress security sniffs
composer test:refactor                # Rector, dry run
composer check:archive                # the download holds only what the plugin runs
npm ci && npm run spell               # cspell, with cspell.json and project-words.txt
LINT_PHP=/path/to/php8.2 composer lint:floor   # parse shipped files on the floor PHP
```

### The integration suite

It boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**.

1. Create a database you can afford to lose: `mysql -u root -e 'CREATE DATABASE uamswp_embedded_forms_tests'`.
2. Check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy: `wp core download --path=/tmp/wordpress --version=7.0.8`.
3. Run `composer test:integration`. Set `WP_MULTISITE=1` to run it as a multisite. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults. The bootstrap refuses to run against the install's own database.

## Public by default, and the switch for a private plugin

A plugin made from the template is **public** and runs its checks in GitHub Actions (`.github/workflows/ci.yml`), which calls the shared chain in `UAMS-Web/uams-ci-workflows`. [Continuous integration](docs/wiki/Continuous-integration.md) lists its jobs, the pins and the one check a ruleset requires.

To make a plugin **private**, follow [Making a plugin private](docs/wiki/Making-a-plugin-private.md): the checks move to the shared local CI runner, because private repositories pay for Actions minutes.

## Cut a release

[Cutting a release](docs/wiki/Cutting-a-release.md) covers raising the version, publishing the release, and the upload ZIP that `release.yml` attaches to it. Sites deploy a branch through WP Pusher, so nothing is built at deploy time.

## The download keep-list

`.gitattributes` excludes everything from a branch download and names back only what the plugin runs, and `composer check:archive` and CI fail a change that ships anything else. [Adding a runtime folder](docs/wiki/Adding-a-runtime-folder.md) explains why and how to add a folder to it.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- First Last

A plugin made from the template replaces the placeholder with its own developers: a person with a merged commit on the default branch, by full name, in alphabetical order by surname. Bots and AI tools are not listed. The header names UAMS Web Services as the `Author` and not individual developers, and a fork of a third-party project keeps the upstream `Author` and `Author URI` and credits UAMS Web Services' changes here instead.

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
