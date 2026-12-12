# UAMS Embedded Forms

A WordPress plugin that embeds forms from allowed sites with two blocks. A form whose page answers [iframe-resizer](https://iframe-resizer.com) is sized to fit, with no second scroll bar. One that does not answer shows in a frame that scrolls, with a link to open it in a new tab. Built from [`UAMS-Web/wordpress-plugin-template`](https://github.com/UAMS-Web/wordpress-plugin-template) and runs alongside the `uams-2020` theme.

The [wiki](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki) holds the guides, the reference and troubleshooting.

## Requirements

- WordPress 6.8 or newer.
- PHP 8.2 or newer.

## Installation

1. Deploy the plugin folder to `wp-content/plugins/` (sites deploy a branch through WP Pusher), or upload a release ZIP on the Plugins screen.
2. Activate the plugin. On a multisite network, activate it for the network or for a single site.

## Using the blocks

There are two blocks. **UAMS Embedded Form (Inline)** is the form alone, for basic text pages and for the inside of a `UAMS Section`. **UAMS Embedded Form (Block)** is a landing page module with its own heading, description and background color, for the Marketing Landing Page template.

1. **Allow the form's origin.** Under Network Admin > Settings > Embedded Forms (Settings > Embedded Forms on a single site), add the form site's origin, one per line: `https://forms.example.org`.
2. **Add a block.** Insert **UAMS Embedded Form (Inline)** or **UAMS Embedded Form (Block)** and paste the form's address.
3. **Fill in the module (UAMS Embedded Form (Block) only).** Set the **Module Heading**, an optional **Description** (290 characters) and the **Background Color**. **Hide the Module Heading?** hides it from all but screen readers and search engines; leave it visible in most cases.
4. **Add the fallback link if wanted.** Check **Show the "Trouble with the form? Open it in a new tab." link** to print that link under the form from the start. It is off by default; the link then shows only when the form has not answered after about ten seconds, and goes again if the form answers later.
5. **Set the starting height if wanted.** **Starting height (pixels)**, from 200 to 5000, is how tall the frame is before the form answers. Empty, it is one screen tall. A form that answers is sized to fit whatever this says, so it matters most for a form that never answers.
6. **Preview.** The block toolbar's **Switch to preview** and **Switch to edit** button moves between the fields and the published layout. The preview puts a box where the form goes, so the editor never loads the form.

[The Embedded Form block](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/The-Embedded-Form-block) describes the two blocks and what the plugin does with the address and the frame.

### What the form's site provides

- iframe-resizer's child script (`@iframe-resizer/child`, version 5), loaded on the form's pages.
- A `Content-Security-Policy: frame-ancestors` (or equivalent) that allows the embedding site.

The form shows only if its site allows the embedding site to frame it. The script is what sizes the frame. Where it cannot be added, as on a hosted form service, the frame keeps its starting height (one screen, unless the block sets another) and scrolls, and the fallback link appears after about ten seconds. [What a visitor sees](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/What-a-visitor-sees) lists each case.

[File layout](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/File-layout) lists where each part of the plugin lives.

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

The integration suite **drops and rebuilds every table in its test database**. Read [Running the integration suite](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/Running-the-integration-suite) before the first run.

## Checks

This repository is public. Its `CI` workflow (`.github/workflows/ci.yml`) runs the shared chain from `UAMS-Web/uams-ci-workflows` on every pull request and on every push to `main`. `main` requires a pull request and three passing checks: `CI`, `Attribution footer` and `Closing keywords`. [Continuous integration](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/Continuous-integration) lists the jobs.

## Cut a release

[Cutting a release](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/Cutting-a-release) covers raising the version, publishing the release, and the upload ZIP that `release.yml` attaches to it. Sites deploy a branch through WP Pusher, so nothing is built at deploy time.

## The download keep-list

`.gitattributes` excludes everything from a branch download and names back only what the plugin runs, and `composer check:archive` and CI fail a change that ships anything else. [Adding a runtime folder](https://github.com/UAMS-Web/uamswp-embedded-forms/wiki/Adding-a-runtime-folder) explains why and how to add a folder to it.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Todd McKee

Developers are listed by full name, in alphabetical order by surname: each person with a merged commit on the default branch. Bots and AI tools are not listed. The plugin header names UAMS Web Services as the `Author`, not individual developers.

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
