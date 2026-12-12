The plugin has two blocks that share the allowed list, the frame and the fallback link. [Using the blocks (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#using-the-blocks) gives the steps for adding one.

| Block | For | Fields |
| --- | --- | --- |
| **UAMS Embedded Form (Inline)** | Basic text pages and the inside of a `UAMS Section` | Form URL, starting height, fallback link |
| **UAMS Embedded Form (Block)** | The Marketing Landing Page template | Module heading, **Hide the Module Heading?**, description, background color, form URL, starting height, fallback link |

## In the editor

A block with no form address opens on its fields; one with an address opens on a preview. The toolbar button, **Switch to edit** or **Switch to preview**, moves between them. The preview shows the heading, description, background color and fallback link as published, with a box holding the form's address where the form goes. The editor never loads or submits the form. The sidebar panels hold the same fields in both views.

## Allowed origins

The allowed list holds one origin per line, such as `https://forms.example.org`. Only https is accepted. On a multisite network the list is edited under Network Admin > Settings > Embedded Forms; on a single site, under Settings > Embedded Forms. A form from any other origin does not render, and the editor says why.

## The module block

The markup follows the theme's Stacked Image & Text block, with the form where that block's cards sit, so the theme's module styles apply. The heading is an H2. **Hide the Module Heading?** hides it on screen while screen readers and search engines still read it. The heading is needed for the page's hierarchy even when hidden, and a visible heading is the better choice in most cases. The background color is Auto, White or Gray.

## Where each block can be inserted

The plugin adds **UAMS Embedded Form (Inline)** to the blocks a `UAMS Section` may hold, and **UAMS Embedded Form (Block)** to the blocks allowed on a page using the Marketing Landing Page template. On such a page, **UAMS Embedded Form (Inline)** goes inside a `UAMS Section` and is not offered at the top level. On pages with other templates it can be inserted at the top level.

## Blocks saved before 0.3.0

The **UAMS Embedded Form (Inline)** block had a heading, a heading level and **Hide the Module Heading?**. A saved block keeps its form address and fallback link setting and no longer prints the heading.

## The starting height

**Starting height (pixels)** sets how tall the frame is before the form answers iframe-resizer. Left empty, the frame starts one screen tall. It takes a whole number from 200 to 5000; anything else is ignored and the default applies. A form that answers is sized to its own content, whatever the setting says. The setting matters most for a form that never answers, such as one on a hosted form service, because that form keeps the starting height and scrolls inside it.

## The fallback link

Since v0.2.0. With **Show the "Trouble with the form? Open it in a new tab." link** checked, that link prints under the form and opens the form's own address in a new tab. It is unchecked by default, and blocks saved under v0.1.0 take the default.

With the box unchecked, the link still shows by itself when the form has not answered iframe-resizer after about ten seconds: the form's site does not allow framing, or its page does not load the child script. An answer that arrives later hides it again. Only the form's first answer is waited for, so a later step that goes silent or is refused does not bring the link. [What a visitor sees](What-a-visitor-sees.md) lists the result for each way a form's site can be set up.

## The frame's title

The frame's `title` starts as the module heading (or "Embedded form" for the inline block, or a module without a heading). iframe-resizer 5.5.9 then replaces it with the form page's own `<title>` once the form loads, even though the frame already has one, so the form page's title is what screen readers announce for the frame.

## The form's address

The plugin adds `embedded` to the form's address and keeps the rest of its query string (tracking tags and the like) and its fragment. An address that already carries `embedded` is left alone.
