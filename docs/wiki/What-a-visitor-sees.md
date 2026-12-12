What a visitor sees depends on the form's site as much as on this plugin. Four things decide it: whether the form's site lets this site frame it, whether the form's page loads iframe-resizer's child script, whether it carries the `responsive-embedded-sizing` meta tag, and which browser the visitor uses.

## Framing comes first

If the form's site does not let this site frame it (an `X-Frame-Options` header, or a `Content-Security-Policy: frame-ancestors` that leaves this site out), the browser refuses to show the page in the frame. The page never loads, so neither the child script nor the meta tag runs, and every row below gives the same result: an empty frame and, after about ten seconds, the **Trouble with the form? Open it in a new tab.** link.

Measured in Chrome. A real form that refused framing showed an empty frame and iframe-resizer's console warning that the frame had not responded, and a stand-in form that refused it got the link.

## Once framing is allowed

| Browser | Meta tag | Child script | What the visitor sees | How this is known |
| --- | --- | --- | --- | --- |
| Chrome or Edge 154 and later | No | No | A frame one screen tall that scrolls, and the link after about ten seconds | Measured in Chrome with a stand-in form; Edge not tried |
| Chrome or Edge 154 and later | Yes | No | The same as the row above: the plugin does not set `frame-sizing`, so the meta tag does nothing | From the plugin's code and the browser documentation |
| Chrome or Edge 154 and later | No | Yes | A frame sized to the form by iframe-resizer | Measured in Chrome with a stand-in form; Edge not tried |
| Chrome or Edge 154 and later | Yes | Yes | A frame sized by iframe-resizer; the meta tag does nothing | From the plugin's code and the browser documentation |
| Other browsers | No | No | A frame one screen tall that scrolls, and the link after about ten seconds | Not tried |
| Other browsers | Yes | No | The meta tag is ignored; the same as the row above | The ignored tag is from the browser documentation; not tried |
| Other browsers | No | Yes | A frame sized to the form by iframe-resizer | From iframe-resizer's documentation |
| Other browsers | Yes | Yes | A frame sized by iframe-resizer | From iframe-resizer's documentation |

Only the child script gives a sized frame in every browser. Wherever this page says one screen tall, a block's [starting height](The-Embedded-Form-block.md#the-starting-height) replaces that height.

Three things change the rows above:

- **The block's fallback link checkbox.** Checked, the link shows from the start in every row and stays. Unchecked, a form that takes more than about ten seconds to answer shows the link until it does.
- **A form address that redirects to another origin.** The answer is ignored even with the child script, so the frame is not sized and the link shows. Paste the address the form ends up at.
- **A page where the plugin's scripts do not run** (JavaScript off or blocked). The frame stays one screen tall and no hidden link appears.

## Native frame sizing

Chrome and Edge 154 and later can size a frame without a script. Firefox and Safari cannot. **The plugin does not use this.** These points are from the documentation and were not tried:

- The embedding page sets the CSS property `frame-sizing` on the frame.
- The form's page opts in with `<meta name="responsive-embedded-sizing">` in its `<head>`. The tag cannot be added after the page has loaded.
- The browser does not watch the form for changes. After load, the form's page asks for a new size with `window.requestResize()`.
- It works across origins, and the meta tag's `allow-origins` value limits which sites get the size.
- A form page that has not opted in keeps a fixed size and scrolls. No published figure for that size was found.
- The specification, CSS Box Sizing Level 4, is an exploratory working draft.

Chrome presents it as a replacement for scripts that send the size with `postMessage`, and says existing sizing code can stay as a fallback for other browsers. Nothing read says what happens when both act on one frame. That is not measured, and a plugin that adds native sizing should apply only one of the two in each browser.

Sources: MDN on [`Window.requestResize()`](https://developer.mozilla.org/en-US/docs/Web/API/Window/requestResize) and [responsive iframe sizing](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/iframe#responsive_iframe_sizing), Chrome on [responsive iframes](https://developer.chrome.com/blog/responsive-iframes) and [Chrome 154](https://developer.chrome.com/blog/new-in-chrome-154), and the [CSS Box Sizing Level 4 draft](https://drafts.csswg.org/css-sizing-4/).

## A form on a hosted service

A form can live on a hosted form service whose pages nobody who uses this plugin controls. For such a form neither the child script nor the meta tag may be possible to add, the service alone sets the framing policy, and there may be nobody to ask.

For these forms the rows with no child script are the lasting behavior, not a fault to fix: a frame one screen tall that scrolls, and the fallback link after about ten seconds without an answer. Check the block's fallback link checkbox to show the link from the start. Whether a given service allows framing at all has to be checked against that service; this page cannot say.

## What a form's page must provide

Whoever controls the form's page (the same organization, another team or an outside vendor, and it can change over time) has to do this, in this order:

1. Let this site frame the form. Nothing else has any effect until this is done.
2. Load iframe-resizer's child script (`@iframe-resizer/child`, version 5) on the form's pages. It works in every browser.
3. The meta tag is a lighter alternative to the script. It covers only Chrome and Edge 154 and later, and the plugin does not use it today, so on its own it changes nothing.
