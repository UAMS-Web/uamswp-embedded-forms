Written against the unreleased `main` branch.

This repository is public, where GitHub Actions minutes are free. A private repository pays for them, so if this one is made private, its checks move to a developer's machine.

## Steps

1. Make the repository private.
2. Disable the `CI` workflow: `gh api -X PUT repos/UAMS-Web/uamswp-embedded-forms/actions/workflows/ci.yml/disable`.
3. Run the commands under [Develop (README)](https://github.com/UAMS-Web/uamswp-embedded-forms#develop) before merging, or the shared local CI runner (the `local-ci` skill) once the shared sync delivers it.
4. Remember that `release.yml` and `publish-wiki.yml` still use Actions minutes when they run.

## Reference

- [Continuous integration](Continuous-integration.md): the jobs `ci.yml` defines.
- [Cutting a release](Cutting-a-release.md): what `release.yml` does.
