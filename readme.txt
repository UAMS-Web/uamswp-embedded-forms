=== UAMS Embedded Forms ===
Contributors: uams
Tags: forms, iframe, embed, block
Requires at least: 6.8
Tested up to: 7.0
Requires PHP: 8.2
Stable tag: 0.2.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Embeds forms from allowed sites with a block, sized to the form by iframe-resizer.

== Description ==

There are two blocks. The UAMS Embedded Form (Inline) block takes a form's address and an option to show a link that opens the form in a new tab; it is for basic text pages and the inside of a UAMS Section. The UAMS Embedded Form (Block) block is a landing page module for the Marketing Landing Page template, with a module heading, an option to hide that heading on screen while screen readers still read it, a description, a background color, the form's address and the same link option. With the option off, the link still shows when a form has not answered after about ten seconds, such as when the form's site does not allow framing. The plugin adds `embedded` to the form's address, keeps any other query string, and sizes the frame to a form that answers iframe-resizer. Each block also takes a starting height in pixels for the frame, which matters most for a form that never answers; left empty, the frame starts one screen tall. In the editor, a toolbar button switches each block between its fields and a preview of the layout; the preview does not load the form.

A form shows only when its origin is on the allowed list under Network Admin > Settings > Embedded Forms (Settings > Embedded Forms on a single site). The form's own site allows the embedding site to frame it, and loads iframe-resizer's child script for the frame to be sized; without the script the form shows in a scrolling frame.

== Installation ==

1. Deploy the plugin folder to `/wp-content/plugins/`, or upload the release ZIP on the Plugins screen.
2. Activate the plugin on the Plugins screen. On a multisite network, activate it for the network or for a single site.
3. Add each form's origin to the allowed list.

== Credits ==

Bundles iframe-resizer's parent script 5.5.9 (https://iframe-resizer.com), by David J. Bradshaw, under the GPL v3.

== Changelog ==

= 0.2.0 =
* The "Trouble with the form? Open it in a new tab." link is now an option on each block, off by default. Blocks saved under 0.1.0 no longer show it until the option is turned on.
* New help text for the heading and the hide-heading toggle.

= 0.1.0 =
* First version: the Embedded Form block and the network's allowed origins.
