Written against the unreleased `main` branch.

Where each part of the plugin lives.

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
