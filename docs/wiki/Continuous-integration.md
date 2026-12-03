Written against the unreleased `main` branch.

`.github/workflows/ci.yml` defines the plugin's remote checks. It runs on every pull request, on every push to `main`, and by hand. [Making a plugin private](Making-a-plugin-private.md) covers what would change if the repository stopped being public.

## The jobs

| Job | What it runs | Notes |
| --- | --- | --- |
| `checks` | The shared chain in `UAMS-Web/uams-ci-workflows`, pinned to the tag `v0.23.2` | Linux, Windows and macOS legs (from `linux-only: false`; without it the chain runs every job on `ubuntu-latest` only) and mutation testing (the chain's default), plus the plugin jobs: floor lint on PHP 8.2, the download-archive check and phpcs. The unit suite runs as `composer test:unit`. Its checks report as `checks / <job name> (<operating system>)`. |
| `legs` | The chain's `runner-legs.yml`, at the same tag | Fails when a job of the `checks` call did not run on the runners its classification names. |
| `integration` | `composer test:integration`, single site and multisite | A plain job beside the call, because its MySQL service and WordPress download are not in the chain. It downloads WordPress 7.0.8, the version most sites run. |
| `spell` | `npm ci`, then `npm run spell` | cspell over the repository with `cspell.json` and `project-words.txt`, as the shared `spell-check` skill sets it up. It refuses a run that checked fewer than 30 files. A flagged word is reworded first; a dictionary entry needs a stated reason. |
| `CI` | Reads the results of `checks`, `legs`, `integration` and `spell` | The one check `main` requires from this workflow. It runs `if: always()` and fails unless every needed job reports `success`; a `skipped` or `cancelled` job fails it. |

The setup action (`.github/actions/setup/action.yml`) installs the integration suite's Composer dependencies by default, because the chain's PHPStan job needs them.

## Adding a job, or moving the pin

- **A job added beside the call goes in the `needs:` list of `CI`.** The chain's `aggregate-needs` job fails the pull request when one is missing. Do not rename `CI`, and do not rename `checks` without changing that list.
- **The two pins move together.** `checks` and `legs` name the same tag, because `legs` reads the classification of the chain that ran. To take a newer chain, move both pins to the next tag.

## Required checks

The organization rules on `main` require a pull request, block deletion and force pushes, and require three checks to pass: `CI`, `Attribution footer` and `Closing keywords`. The repository's `required_checks` custom property (`ci-aggregate`, `pr-body`) is what applies them. Because only `CI` names this workflow, adding or renaming a job needs no ruleset edit. A required check that no workflow reports leaves every pull request waiting.

## Background

The [decision log](https://github.com/UAMS-Web/uamswp-embedded-forms/blob/main/docs/DECISIONS.md) records why the chain is shared, why `integration` stays beside it, and why one aggregate check is required instead of each job.
