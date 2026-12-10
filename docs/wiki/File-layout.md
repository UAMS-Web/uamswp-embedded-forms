Where each part of the plugin lives.

| Path | Purpose |
| --- | --- |
| `uamswp-embedded-forms.php` | The main file: plugin header, direct-access guard, PHP floor guard. |
| `includes/Origins.php` | Pure URL handling: a URL's origin, the allowed list, adding `embedded`. |
| `includes/Settings.php` | The allowed origins, a network option, and its screen. |
| `includes/Block.php` | Registers the scripts and both blocks, and renders the inline block and the shared frame. |
| `includes/ModuleBlock.php` | Renders the landing page module block. |
| `includes/AllowedBlocks.php` | Adds the blocks to the theme's section and marketing template allow lists. |
| `blocks/embedded-form/` | The inline block's `block.json` and the front-end style both blocks use. |
| `blocks/embedded-form-module/` | The module block's `block.json` and its own style. |
| `assets/js/editor.js` | The editor UI of both blocks, written against the `wp.*` globals with no build step. |
| `assets/js/view.js` | Starts iframe-resizer on each frame, trusting only that frame's own origin. |
| `assets/vendor/iframe-resizer/` | iframe-resizer's parent script, 5.5.9, and its license. |
| `uninstall.php` | Deletes the allowed list and the version option. Multisite-aware. |
| `tests/` | Pest unit suite and PHPUnit 9.6 integration suite. |

The scripts load only on pages that render the block. Each frame's `checkOrigin` is that form's own origin, never `false`.
