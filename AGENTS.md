# AGENTS.md

Guidance for OpenCode sessions in this repo. Acme Demo Setup is a small
onboarding plugin: on activation it sets a one-time redirect option
(`__acme_demo_setup_do_redirect`, deleted on uninstall) to the Advanced
Import welcome screen, and its getting-started AJAX handler installs
Advanced Import. It stores no other settings or tables.

## Build & verify

- No JS build step. PHP plugin; floors: `Requires at least: 6.5`,
  `Requires PHP: 7.2` (do not raise floors in a patch).
- Tests: `php tests/run.php` (dependency-free stub runner; notices are
  promoted to failures). CI also lints on PHP 7.2 and 8.6.
- Text domain is the plugin slug `acme-demo-setup`. Plugin Check:
  shipped-code errors must be 0; findings in `tests/`/`.github/` are not
  shipped (excluded from distribution staging).

## Releasing a version

Bump in: `acme-demo-setup.php` (`Version:` header +
`ACME_DEMO_SETUP_VERSION`), `readme.txt` (`Stable tag:` + top
`== Changelog ==` entry), `tests/run.php` version assertions, and the POT
`Project-Id-Version`. `Tested up to` is readme-only; raise only after
verification. Keep security changelog entries vague.

Release flow: branch `fix/X.Y.Z-hotfix` → PR → merge to `main` first, then
tag `vX.Y.Z` on a `main` commit (deploy guard enforces ancestry). Deploy is
release-triggered: publish a non-prerelease GitHub Release
(`wordpress-org` environment + `v*` tag policy; `SVN_USERNAME`/`SVN_PASSWORD`
repo secrets). Dry-runs (`workflow_dispatch`, `ref=<tag>`, `dry_run=true`)
never commit to SVN. **Attach the built ZIP + `.sha256` to the Release** —
the deploy job downloads the asset from the Release.
