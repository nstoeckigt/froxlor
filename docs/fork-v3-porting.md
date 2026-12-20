<!--
SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
-->

# Fork v3 porting map

How the features of the fork's 2.x line (branch `main`, releases `<upstream>+ss-<n>`)
map onto froxlor v3 (upstream `main`, this branch `v3`). Status as of 2026-12-20,
upstream `main` @ `52b4e82f`.

This is a fork document. The froxlor Team is not responsible for it.

**Legend**
- **[verified]**: checked in the sources of this repository or of the v3 packages
  (`froxlor/core`, `froxlor/web`, … as served by packages.froxlor.org, `dev-main`)
  during the fork's analysis in December 2026. The packages move fast (`dev-main`, no
  releases), so re-check before relying on details.
- **[assumption]**: inferred, not tested. Needs to be confirmed, usually by the test setup (plan step 4).

## Background

- [verified] The v3 repository is only the Laravel application shell; all functionality
  lives in LGPL-3.0-or-later Composer packages (`froxlor/framework` → `core`, `ui`,
  `packages`; feature packages `web`, `mail`, `access`, `database`, `domain`, `dns`),
  developed in a private upstream monorepo and distributed via packages.froxlor.org.
- [verified] License `LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception`:
  extension packages that use only the public extension API (`froxlor/core`
  `docs/extension-package-api.md`, classes/methods marked `#[PublicApi]`) are covered by
  the exception. That is the way for fork features: **own extension packages on the public
  API, no patches to upstream packages.**
- [verified] Upstream README: very early development, not for production, no security
  reports accepted for `main`.

## Mapping

### 1. Service separation (panel on its own webserver/ports)

v2 fork: panel on nginx:8043/8080, customer vhosts on apache:80/443 (implemented); the
reverse direction (panel apache, customers nginx) was deferred to v3.

- [verified] v3's design already separates them: the panel runs in a container with
  Caddy on 8000/8443; customer sites are served by nginx on the node (80/443), and
  per-environment Apache runs inside jails behind that nginx. `froxlor/web` models
  webservers per node.
- So the core goal of service separation (a panel webserver independent of the customer
  webservers, on its own ports) needs **no port** as long as the container setup is used.
- Possible gap [assumption]: a host-native panel endpoint, e.g. the panel reachable on the
  node's own webserver/hostname or on fixed ports through a reverse proxy, in both
  directions (panel behind nginx while customers use apache, and vice versa).
  If needed: own extension package (working name `nstoeckigt/froxlor-panel-proxy`)
  using only `#[PublicApi]`: `NodeServiceRegistry` / `PackagedServiceProvider` (register a
  panel-proxy service on a node), `NodePorts` (reserve the panel ports), `NodeCertificate`
  (TLS for the panel hostname), `SettingRegistry` (settings like panel hostname/ports/target
  webserver), `IpPorts` (bind addresses).
- Caveat [verified in code, effect not tested]: `ApacheProvider` in `froxlor/web`
  neutralizes (stops/masks) the system `apache2.service` when `web.server=apache`, because
  it runs its own Apache instances. A panel vhost on the system Apache would be switched
  off. Needs a test; a separate instance (e.g. `apache2@panel` via Debian's multi-instance
  units) is the likely way around it [assumption].
- Status: **no work needed now**; decide after plan step 4.

### 2. Extra distribution codenames

v2 fork: configs for Debian forky and Ubuntu plucky, questing, stonking (resolute was added
upstream too).

- [verified] v3 detects distributions in `froxlor/core`'s `PlatformResolver` (supported:
  trixie, noble, resolute). It is `@internal`, not public extension API, so a fork package
  must not extend it.
- Approach: report missing codenames upstream once v3 accepts contributions / issues, or
  wait. Short-lived interim releases (plucky, questing) are probably not worth it;
  forky (next Debian stable) and stonking matter more [assumption].
- Status: **waiting for upstream**.

### 3. Debian package (`<upstream>+ss-<n>`, apt pin against upstream packages)

- [verified] v3 is container-first (`froxlor/container`); upstream publishes no bare-metal
  installation path or Debian package for v3 yet.
- Options once needed:
  1. own container image (fork image based on `froxlor/container` with fork extension
     packages pre-installed) — closest to upstream, least effort [assumption];
  2. deb wrapper that installs/updates the container or the app + packages on the host —
     only if a bare-metal path exists upstream.
- Version scheme can stay `<upstream>+ss-<n>`; upstream v3 has no releases yet, so there is
  nothing to base it on.
- Status: **postponed** until upstream publishes a bare-metal path or v3 releases.

### 4. Fork attribution and outbound connections

| Mechanism | v3 state | Fork status |
| --- | --- | --- |
| README / SECURITY.md | upstream texts | [done] fork notice in README (`<!-- fork -->` block), fork `SECURITY.md` |
| composer.json `support`/`homepage`/`authors` | upstream URLs | [done] issues/source/security → fork, fork maintainer as author; upstream authors and license kept |
| `.github/` | only `workflows/licenses.yml` (REUSE lint on GitHub-hosted runner) | [verified] no upstream infrastructure, no issue templates → kept unchanged |
| Error reports | [verified] off by default; target = setting `errors.report_url` | keep off; if ever enabled, point to the fork |
| Version check | [verified] `version.froxlor.org/api/v3` exists in code but is not called yet | watch (plan step 7); when it is wired up, make sure fork builds do not report as upstream |
| Package manager / marketplace | [verified] packages.froxlor.org, overridable via env `FROXLOR_PACKAGES_REPOSITORY`, `_MARKETPLACE`, `_WEBSITE`, `_SUBMIT` | fine to use upstream's repository for upstream packages; fork packages via own Composer repository or VCS entry [assumption] |

### 5. Let's Encrypt

- v2 fork: HTTP-01 only, wildcards would need DNS-01.
- [verified] v3 upstream already has DNS-01 support. Nothing to port; test it in plan step 4.

## Plan

| # | Step | Size | Status |
| --- | --- | --- | --- |
| 1 | Track upstream `main` on branch `v3` (`git fetch upstream main && git merge upstream/main`) regularly | S | ongoing |
| 2 | Fork attribution on the shell (README, SECURITY.md, composer.json, AGENTS.md) | S | done (this change) |
| 3 | This porting map | S | done |
| 4 | Test setup of the froxlor container on a **spare VM** (not srv31 without explicit approval): panel, one node, nginx + Apache-in-jail, LE HTTP-01/DNS-01, check `ApacheProvider` caveat and outbound connections | M | open |
| 5 | Only if step 4 shows a gap: skeleton of extension package `nstoeckigt/froxlor-panel-proxy` on `#[PublicApi]` only (both directions) | L | open, conditional |
| 6 | Packaging (own container image or deb wrapper), see section 3 | L | postponed |
| 7 | Watch upstream API changes (`docs/extension-package-api.md`, `#[PublicApi]`, `PlatformResolver`, version check, bare-metal installer) on each upstream merge | S | ongoing |
