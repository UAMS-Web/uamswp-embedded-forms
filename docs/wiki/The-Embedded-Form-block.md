Written against v0.2.0.

What the **Embedded Form** block does with a form's address, heading and frame. [Using the block (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#using-the-block) gives the steps for adding one.

## Allowed origins

The allowed list holds one origin per line, such as `https://forms.example.org`. Only https is accepted. On a multisite network the list is edited under Network Admin > Settings > Embedded Forms; on a single site, under Settings > Embedded Forms. A form from any other origin does not render, and the editor says why.

## The heading

The heading level runs from H2 to H6. **Hide the Module Heading?** hides it on screen while screen readers and search engines still read it. The heading is needed for the page's hierarchy even when hidden, and a visible heading is the better choice in most cases.

## The fallback link

Since v0.2.0. With **Show the "Trouble with the form? Open it in a new tab." link** checked, that link prints under the form and opens the form's own address in a new tab. It is unchecked by default, and blocks saved under v0.1.0 take the default, so they no longer show the link.

## The frame's title

The frame's `title` starts as the heading (or "Embedded form" without one). iframe-resizer 5.5.9 then replaces it with the form page's own `<title>` once the form loads, even though the frame already has one, so the form page's title is what screen readers announce for the frame.

## The form's address

The plugin adds `embedded` to the form's address and keeps the rest of its query string (tracking tags and the like) and its fragment. An address that already carries `embedded` is left alone.
