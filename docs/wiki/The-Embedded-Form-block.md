Written against the unreleased `main` branch.

What the **Embedded Form** block does with a form's address, heading and frame. [Using the block (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#using-the-block) gives the steps for adding one.

## Allowed origins

The allowed list holds one origin per line, such as `https://forms.example.org`. Only https is accepted. On a multisite network the list is edited under Network Admin > Settings > Embedded Forms; on a single site, under Settings > Embedded Forms. A form from any other origin does not render, and the editor says why.

## The heading

The heading level runs from H2 to H6. **Hide the heading** hides it on screen while screen readers still read it.

## The frame's title

The frame's `title` starts as the heading (or "Embedded form" without one). iframe-resizer 5.5.9 then replaces it with the form page's own `<title>` once the form loads, even though the frame already has one, so the form page's title is what screen readers announce for the frame.

## The form's address

The plugin adds `embedded` to the form's address and keeps the rest of its query string (tracking tags and the like) and its fragment. An address that already carries `embedded` is left alone.
