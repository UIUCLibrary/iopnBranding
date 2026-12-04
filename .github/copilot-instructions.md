# iopnBranding: contributor notes

Generic plugin for OJS 3.5 and OMP 3.5. Follows PKP's plugin versioning convention:

- **Version:** `<release>` in `version.xml` is `3.5.0.N` (application line + plugin build number). Bump `N` for each release.
- **Tags:** each release is tagged `v3_5_0-N` (for example `v3_5_0-0` for `3.5.0.0`).
- **Branches:** develop on `main`. Once work for OJS/OMP 3.6 starts, branch `stable-3_5_0` from the last 3.5 release and keep 3.5 fixes there.
- **One tag covers both apps:** the same release is used for OJS and OMP on the same 3.x line.
- **Release notes:** state the exact OJS/OMP patch release it was tested against (for example `3.5.0-6`).
- **Packaging:** pushing a `v3_5_0-*` tag runs `.github/workflows/release.yml`, which builds `iopnBranding-<tag>.tar.gz` (single `iopnBranding/` directory, via `tools/package.sh` and `git archive`) and attaches it plus a `.sha256` to the GitHub release. Non-runtime paths are excluded with `export-ignore` in `.gitattributes`; add new dev-only files there.
- **Deployment:** pin the release tarball URL and sha256 in the PKP plugin manifest in `UIUCLibrary/ansible-nix`; don't deploy from a branch.

Tests: `php tests/run.php` (PHP 8.2+, no dependencies).
