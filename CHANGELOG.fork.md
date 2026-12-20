<!--
SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
-->

# Changelog of the fork (branch `v3`)

Changes of the unofficial fork [nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor),
branch `v3`, on top of upstream froxlor v3 (`main`). Maintained by Nico Stöckigt.

**The froxlor Team is not responsible for any change listed here and does not support
them.** Report problems with fork changes to <https://github.com/nstoeckigt/froxlor/issues>,
not to upstream. Upstream changes merged from `upstream/main` are not listed; see upstream's
history for those.

Newest first.

## 2026-12-20

- Privacy: new fork extension package `nstoeckigt/froxlor-privacy` (`packages/nstoeckigt/privacy`).
  Gravatar avatars are off for every user by default; the navbar shows the initials and the
  browser requests nothing from gravatar.com. Every user (administrators and customers) can
  switch Gravatar on for themselves on the new page "Avatar & privacy" in the user menu
  (`/profile/avatar`) after confirming a privacy notice (English and German: IP address, browser
  data and the MD5 hash of the e-mail address go to Automattic Inc., USA; voluntary, revocable at
  any time), and switch it off again on the same page. Consent and revocation are written to the
  audit log; revoking deletes the stored consent.
- Privacy: as froxlor/core has no setting or public hook for the avatar source, the package
  removes gravatar.com avatar URLs from the panel's HTML and Livewire responses (middleware in
  the `web` group) unless the viewing user opted in and the URL is the viewer's own avatar. No
  froxlor class or view is patched or overridden; public extension API only. The upstream
  request in `docs/fork-v3-porting.md` now asks for a configurable / opt-in avatar source.
- Service separation: new fork extension package `nstoeckigt/froxlor-panel-proxy`
  (`packages/nstoeckigt/panel-proxy`, node role "Panel reverse proxy"). It serves the froxlor
  v3 panel through its own nginx or Apache instance (own systemd unit and config file) on its
  own ports (default 8080 redirecting to 8043), separate from the customer webserver, and
  uses only froxlor's public extension API.
- Panel proxy: refuses ports and directories that the customer webserver uses (froxlor/web's
  IPs/ports, `web.config_dir` and related directories); an integrity check reports later
  overlaps. The panel host name is added to the node certificate (self-signed until issued);
  a renewal reloads only the panel instance.
- Panel proxy: gaps in froxlor's public extension API found while porting are documented in
  `docs/fork-v3-porting.md` ("Gaps in the public API") with a proposed upstream issue.
- Version check: the application shell answers every HTTP client request to upstream's
  version server (`version.froxlor.org`) locally, so fork builds never contact it
  (`app/Providers/ForkServiceProvider.php`, `app/Fork/VersionCheckInterceptor.php`,
  `config/fork.php`; no upstream package patched). `FORK_VERSION_CHECK=off` (default) answers
  "up to date" with a pointer to the fork's GitHub releases; `FORK_VERSION_CHECK=github`
  compares with the fork's GitHub releases (tag prefix `v3.`). Tests in `tests/Fork`
  (testsuite "Fork App"), env keys in `.env.example`.
- Distribution codenames: verified that supported platforms cannot be extended through the
  public extension API (`PlatformResolver` is `@internal`, provider platform lists are
  fixed). Debian 14 "forky" and Ubuntu 26.10 are blocked on upstream; a ready-to-file
  upstream request is in `docs/fork-v3-porting.md` ("Upstream requests"). Ubuntu 25.04 and
  25.10 (EOL) are not carried over from the 2.x line.
- Outbound connections: verified error reports, version check, package repository /
  marketplace, Gravatar and documentation links in the v3 packages (file references in
  `docs/fork-v3-porting.md`, section 4). `.env.example` documents the fork-safe state in a
  `# fork:` block: error reports stay off (`errors.report_url` empty), the version check is
  not called, the package repository and marketplace remain upstream's servers
  (packages.froxlor.org). Upstream requests for a configurable version check and a Gravatar
  opt-out added.
- `CHANGELOG.fork.md` (this file) added: every fork change is recorded here.
- Porting plan `docs/fork-v3-porting.md`: maps the 2.x fork features (service separation,
  distribution configs, Debian package, attribution, Let's Encrypt) to v3's package
  architecture.
- Fork attribution: README fork notice (unofficial fork, froxlor Team not responsible),
  fork `SECURITY.md`, `composer.json` `support`/`homepage`/`authors` point to the fork
  (upstream authors and license kept).
