Written against the unreleased `main` branch.

This repository is private. Private repositories pay for Actions minutes, so its checks run on a developer's machine and not in GitHub Actions.

## What is switched off, and what still runs

| Workflow | State |
| --- | --- |
| `ci.yml` | The file is in the repository, and the workflow is disabled in the Actions settings. It starts no run. |
| `pr-body-checks.yml`, `assign-author.yml` | Skipped, because the organization variable `RUN_REMOTE_CI` is `false` for private repositories. |
| `release.yml`, `publish-wiki.yml` | Enabled. A published release or a manual run uses Actions minutes. |
| Dependabot updates | Enabled. |

No ruleset requires a check on `main`.

## Run the checks

Run the commands under [Develop (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#develop) before merging. The shared local CI runner (the `local-ci` skill) runs them as one chain once the shared sync delivers it.

## Turn remote CI back on

```bash
gh api -X PUT repos/UAMS-Web/uamswp-embedded-forms/actions/workflows/ci.yml/enable
```

## Reference

- [Continuous integration](Continuous-integration.md): the jobs `ci.yml` defines.
- [Cutting a release](Cutting-a-release.md): what `release.yml` does.
