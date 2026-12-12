UAMS Embedded Forms adds two blocks that show a form from an allowed site, in a frame that iframe-resizer sizes to the form: **UAMS Embedded Form (Inline)**, the form alone, and **UAMS Embedded Form (Block)**, a landing page module with a heading, a description and a background color.

This wiki holds the long-form documentation: the task guides, the reference and troubleshooting. The [README](https://github.com/UAMS-Web/uamswp-embedded-forms#readme) keeps the overview, requirements, installation, using the blocks and the development commands.

## Getting started

- [Using the blocks (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#using-the-blocks): the steps for adding a form, and what the form's site provides.

## Guides

- [Adding a runtime folder](Adding-a-runtime-folder.md): put a new folder in the download and keep the keep-list check passing.
- [Cutting a release](Cutting-a-release.md): raise the version, publish a release, and get the upload ZIP.
- [Making a plugin private](Making-a-plugin-private.md): what to change if the repository is made private.
- [Running the integration suite](Running-the-integration-suite.md): set up a database it can drop, and run it.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per message or behavior, with its cause and fix.

## Reference

- [The Embedded Form block](The-Embedded-Form-block.md): the two blocks, the allowed origins, the frame's title and the form's address.
- [File layout](File-layout.md): where each part of the plugin lives.
- [Continuous integration](Continuous-integration.md): the jobs in `ci.yml` and the shared chain it calls, and the `CI` check.

## Project

- [Project](Project.md): where the plugin is developed, the decision log, and how to report a problem.
