Written against the unreleased `main` branch.

A GitHub release is published for each version of the plugin, and the release carries an upload ZIP for a site that installs by hand.

## Steps

1. Raise `Version` in the plugin header, and `Stable tag` and the changelog in `readme.txt`. The main file reads `UAMSWP_EMBEDDED_FORMS_VERSION` from the header with `get_file_data()`, so the header is the one place the number is written.
2. In the same change, set the "Written against" line to `Written against v1.2.3.` in `docs/wiki/_Footer.md` and on each page the release leaves accurate. A page whose subject the release changed is rewritten first.
3. Merge to `main`, then publish a GitHub release whose tag is the version (`v1.2.3`).
4. `release.yml` runs the download-archive check, builds `uamswp-embedded-forms-1.2.3.zip` from the tag with the download keep-list, and attaches it to the release. `publish-wiki.yml` checks the pages against the release and publishes them to the wiki.

To build the ZIP locally, run `composer build`. It lands in `build/`, which is ignored.

**Note:** sites deploy a branch through WP Pusher, so nothing is built at deploy time and no `dist/` directory is committed. Runtime libraries the plugin needs are committed.

## Reference

- [Adding a runtime folder](Adding-a-runtime-folder.md): the keep-list the ZIP is built from.
- [Troubleshooting](Troubleshooting.md#no-version-header-in-uamswp-embedded-formsphp): what `composer build` prints when it cannot read the version.
