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
- Remaining gap: a host-native panel endpoint (panel reachable on the node through its own
  web server instance and own ports), in both directions. Implemented as the fork's
  extension package **`nstoeckigt/froxlor-panel-proxy`** in `packages/nstoeckigt/panel-proxy/`
  (see its `README.md`), using only the public extension API.

#### Package `nstoeckigt/froxlor-panel-proxy` (status 2026-12-20: implemented, unit/feature tested, **not tested on a real node**)

- Wiring: Composer `path` repository `packages/nstoeckigt/*` (symlinked) plus
  `"require": {"nstoeckigt/froxlor-panel-proxy": "*"}` in the app's `composer.json`; the tests
  run as testsuite "Fork Packages" in `phpunit.xml`. Why not the package management's
  `composer.local.json`: [verified] `froxlor/packages` `LocalComposerFile` keeps
  `composer.local.json` (git-ignored) as "skeleton `composer.json` + what the package management
  added", and `PackageService::addLocalRepository()` adds `path` repositories there for "locally
  mounted development packages". That is the intended way for a package an administrator adds
  to *one* installation; this branch *is* the fork's skeleton and every fork installation should
  carry the package, so it belongs into the skeleton `composer.json` (which
  `LocalComposerFile::merge()` carries into `composer.local.json` anyway).
- Design (v2 settings → v3):
  - `system.enable_service_ports` → node role **`panel-proxy`** ("Panel reverse proxy",
    `NodeRoles::register()`, service role `panel-proxy`) chosen per node in the node service
    wizard.
  - `system.panel_webserver` → the provider of the service role: `nstoeckigt/froxlor-panel-proxy:nginx`
    or `:apache` (both `PackagedServiceProvider`, registered in `registerNodeServices()`).
  - `system.panel_http_port` / `panel_https_port` → provider settings `http_port` (8080, redirects
    to HTTPS unless `http_redirect` is off) and `https_port` (8043); further settings `hostname`
    (default: node host name via `ProvidesNodeDefaults`), `upstream` (`http://127.0.0.1:8000`),
    `certificate_file` / `certificate_key_file` (node certificate). Typed `SettingDefinition`s per
    node, not global `SettingRegistry` settings: they differ per node and the wizard validates them.
  - Node side: packages `nginx`/`apache2` + `ssl-cert`; files directly in `/etc`
    (`/etc/froxlor-panel-proxy-<server>.conf`, `…-prepare.sh`) and an own unit
    `/etc/systemd/system/froxlor-panel-proxy-<server>.service`; validation `systemctl daemon-reload`,
    prepare script, `nginx -t -c …` / `apache2 -t -f …`; then only that unit is enabled/started or
    reloaded. The instance loads nothing from `/etc/nginx` (except `mime.types`) or `/etc/apache2`.
  - Separation is enforced: the plan (and with it the wizard's "apply") is refused when the
    ports are equal, are 80/443 on a web node or an IP/port of `froxlor/web` on the node, the
    upstream points back to the proxy, or any file/directory of the instance lies in or contains a
    directory of the customer webserver (`web.config_dir`, `web.htpasswd_dir`, `web.ssl_dir`,
    `web.log_dir`, `web.acme_challenge_dir`, `/etc/nginx`, `/etc/apache2`, `/etc/froxlor-nginx`,
    `/etc/froxlor-apache`). An integrity check (`IntegrityChecks`) reports overlaps that arise later
    from `froxlor/web` settings, and a node certificate that is switched off.
  - On a web node `nginx.service` is never touched. `apache2.service` (and, on non-web nodes,
    `nginx.service`) is disabled for boot only if it is not running, so a freshly installed
    distribution web server cannot take 80/443 from the customer nginx after a reboot.
  - TLS: `NodeCertificate::addNames()` adds the panel host name to the node certificate; the
    prepare script links it (or the snakeoil certificate until it exists) into
    `/run/froxlor-panel-proxy-<server>/`; `NodeCertificateRenewed` reloads only the panel unit.
  - `NodePorts` offers both ports to `froxlor/firewall`; `ManagedFiles::replace()` (part
    `panel-proxy`, on `NodeSetupSucceeded`) puts the three files under the drift check;
    `NodeUninstall::run()` removes them with purge and stops the units.
- `ApacheProvider` caveat [verified in code]: `froxlor/web` writes
  `/etc/systemd/system/apache2.service` (`ConditionPathExists=/nonexistent`, `ExecStart=/bin/true`)
  and runs `systemctl disable --now apache2.service` on every web node with Apache; nginx is
  always the front webserver (80/443). Only the unit name `apache2.service` is affected, so a
  Debian instance `apache2@panel` would survive — but it needs `/etc/apache2-panel/`, and the node
  setup can only write into existing directories (gap below). Hence the own unit
  `froxlor-panel-proxy-apache.service` with one self-contained configuration file.
- How to enable: install/enable the package (it is in the fork's skeleton), enable the node
  certificate of the node (`node.certificate`), node → services → add role "Panel reverse proxy",
  pick nginx or Apache, adjust ports/host name/upstream, apply. Set `TRUSTED_PROXIES`
  (`FROXLOR_TRUSTED_PROXIES` in the container) to the address the proxy connects from (127.0.0.1
  or the Docker bridge gateway), otherwise the panel builds `http://…:8000` URLs.
- Verified locally: 15 package tests (plan contents, refusals through `Nodes::applyServices()`,
  ports, certificate names, reload on renewal, drift tracking, uninstall), the rendered nginx
  configuration with `nginx -t` (nginx 1.28 from the Ubuntu 26.04 package, extracted, not
  installed), the Apache configuration with `apache2 -t` (2.4.66), both units with
  `systemd-analyze verify`; `PublicApiTest` (packages use each other only through the public API)
  passes with the package installed.
- **Untested** [assumption]: a real node setup (Debian 13 / Ubuntu 26.04) with the node setup
  script, start/reload of the units, the prepare script as root, `make-ssl-cert`, HTTP-01 for the
  panel host name (web node: challenge directory of `froxlor/web`; other nodes: acme.sh standalone
  on port 80), WebSockets/Livewire through both proxies, `X-Forwarded-*` handling by the panel's
  Caddy, the firewall proposal, uninstall on a node.
- Status: **implemented, needs a test on a spare VM** (plan step 4/5).

### 2. Extra distribution codenames

v2 fork: configs for Debian forky and Ubuntu plucky, questing, stonking (resolute was added
upstream too).

- [verified] Support is decided in two places, both without a public extension point:
  - `froxlor/core` `src/Services/Node/Platform/PlatformResolver.php:30-48`: `@internal`,
    `private const SUPPORTED` = Debian `13` (trixie), Ubuntu `24.04` (noble), `26.04`
    (resolute). No config key, env variable, registry or binding hook; `NodePlatform`
    (`supported` flag, key `<id>@<version_id>`) is `@internal` too.
  - every node service provider's `platforms()` list (interface `NodeServiceProvider` is
    `#[PublicApi]`): `PackagedServiceProvider::PLATFORMS = ['debian@13', 'ubuntu@26.04']`
    (`src/Services/Node/Setup/Providers/PackagedServiceProvider.php:41`),
    `BaseSystemProvider::platforms()` = debian@12, debian@13, ubuntu@24.04, ubuntu@26.04
    (`BaseSystemProvider.php:59-61`), `froxlor/web` `PhpFpmProvider::VERSIONS` = debian@13,
    ubuntu@26.04 (`src/NodeServices/PhpFpmProvider.php:40`).
  - A service is offered only if the resolver says `supported` **and** the provider lists the
    key (`NodeServiceRegistry.php:91`, `NodeServiceContext.php:45`,
    `NodeServicePlanner.php:43`). A fork provider could list `debian@14` in its own
    `platforms()`, but the node still counts as unsupported and upstream's providers (base
    system, PHP-FPM, …) would not run there. Rebinding `PlatformResolver` in the container
    would work technically but uses `@internal` code → not allowed for fork packages.
- Recommendation: Ubuntu plucky (25.04, EOL 2026-01) and questing (25.10, EOL 2026-07) are
  already end of life → **drop them**. stonking (26.10) is a 9-month interim release → nice to
  have only. **forky (Debian 14)** matters most: next Debian stable; note that Debian testing
  has no `VERSION_ID` in `/etc/os-release` (key would be `debian@`), so upstream has to decide
  how to treat testing. bookworm/jammy/focal/bullseye (2.x fork) are not targeted by v3 at all
  (resolver lacks debian@12 although `BaseSystemProvider` lists it).
- Status: **blocked on upstream**, issue text below in "Upstream requests".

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
| Error reports | [verified] `froxlor/core` `src/Support/ErrorReports.php:109-121` (`@internal`): `send()` POSTs only if DB setting `errors.report_url` starts with `https://`; default `''` and `errors.allow_report_admin/_customer` default `false` (`database/migrations/2026_10_23_000002_create_error_reports_table.php:38-40`); send button gated the same way (`Http/Controllers/Api/ErrorReportController.php:48`, `Resources/System/SystemResource.php:218`). Recording (local DB only) in `Providers/FroxlorCoreServiceProvider.php:302`. **No env/config key.** The setting labels say "to the froxlor team". | [done] documented in `.env.example` (`# fork:` block). Keep `errors.report_url` empty; if ever enabled, point it to a fork endpoint, never upstream. |
| Version check | [verified] `froxlor/core` `src/Services/Support/VersionCheck.php:33-45` (`@internal`): hard-coded `const UPDATE_URI = 'https://version.froxlor.org/froxlor/api/v3/'`, `GET <uri><release>/testing` with User-Agent `Froxlor/<release>` (`Support/FroxlorVersion.php:76-79`, `@internal`, release = Composer version of `froxlor/framework`). **No caller** of `checkVersion()` in any package; event `Events/System/FroxlorUpdateFound.php` is never dispatched and is not `#[PublicApi]` (not in `docs/extension-package-api.md`). No env/config key, no public binding/listener point. | [done] The fork's app shell answers every Laravel HTTP client request to `version.froxlor.org` locally (`app/Providers/ForkServiceProvider.php` registers `Http::globalMiddleware()` with `app/Fork/VersionCheckInterceptor.php`, which returns a fulfilled Guzzle promise in upstream's JSON format), so nothing reaches upstream's version server even once `VersionCheck` gets a caller; no upstream package patched, no `@internal` API used at runtime. `FORK_VERSION_CHECK=off` (default) answers "up to date" with a pointer to the fork's GitHub releases; `FORK_VERSION_CHECK=github` compares with the fork's GitHub releases (generic User-Agent, 3 s timeout). Limitation: only requests through Laravel's `Http` facade are covered; check on each upstream merge (plan step 7). The upstream request below is no longer needed. |
| Package manager / marketplace | [verified] `froxlor/packages` `config/packages.php:27-37`: env `FROXLOR_PACKAGES_REPOSITORY`, `_TOKEN`, `_DIRECTORY`, `_MARKETPLACE`, `_WEBSITE`, `_SUBMIT`, defaults packages.froxlor.org. Calls: `Services/PackageService.php:1325-1335` (GET `<repository>/packages.json`), `Support/MarketplaceIndex.php:100-111` (GET marketplace JSON; empty env value → local `marketplace.json`), `Support/MarketplaceCredentials.php:100-103` (token check), all with User-Agent `Froxlor/<release>`; Composer itself fetches from the repository. `PackageService.php:76-82,1542`: "reset to default repository" always re-adds hard-coded `https://packages.froxlor.org`. | [done] stays upstream (needed for froxlor packages), documented in `.env.example` as upstream's servers. Fork packages via own Composer repository or VCS entry [assumption]. |
| Gravatar avatars | [verified] `froxlor/core` `src/Models/User.php:176-178`: avatar URL `https://www.gravatar.com/avatar/<md5(email)>?d=identicon&s=64`, loaded by the browser in `froxlor/ui` `resources/views/navigations/navbar.blade.php:90-93` (only use; an empty URL shows the initials fallback). Third party (Automattic Inc., USA), not configurable, no public hook; the profile form (`Resources/Profile/Schemas/ProfileForm.php`) has no extension point and users have no per-user settings store. | [done] fork extension package `nstoeckigt/froxlor-privacy` (`packages/nstoeckigt/privacy`), public API only: Gravatar **off by default** for every user; each user opts in for themselves on "Avatar & privacy" in the user menu (`UserDropdownLink`, own route `/profile/avatar`, own table `nstoeckigt_privacy_preferences`) after a privacy notice (en/de) with consent checkbox, revocable there at any time; audit log entries. Middleware `StripGravatarUrls` in the `web` group removes gravatar.com avatar URLs from HTML/JSON responses (pages and Livewire updates) unless the viewer opted in and it is the viewer's own avatar. Gaps: `User::avatar()` itself still returns the gravatar URL (anything reading it outside the `web` responses is not covered); disabling the package restores upstream's default; German texts show only once core ships `de`. No CSP: `img-src` is allow-list only, so blocking just gravatar.com would mean listing every other image source of the panel and its packages (risk of breaking images); the response filter already prevents the request. Upstream request below ("configurable / opt-in"). |
| Links to upstream community/docs | [verified] `core/resources/views/init/index.blade.php:96,100` (docs.froxlor.org, discord.froxlor.org, setup page), settings `panel.docs_admin_url` / `panel.docs_user_url` default docs.froxlor.org (`database/migrations/2026_10_24_000000_add_listing_and_docs_settings.php:37-38`, empty = no link). Plain links, no background requests. | acceptable (upstream docs are still the right docs); adjust the two settings per installation if wanted. |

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
| 5 | Extension package `nstoeckigt/froxlor-panel-proxy` on the public API only (both directions), section 1 | L | implemented, untested on a node (test in step 4) |
| 6 | Packaging (own container image or deb wrapper), see section 3 | L | postponed |
| 7 | Watch upstream API changes (`docs/extension-package-api.md`, `#[PublicApi]`, `PlatformResolver`, version check, bare-metal installer) on each upstream merge | S | ongoing |
| 8 | Outbound connections: verify per mechanism, document fork-safe settings in `.env.example` (section 4) | S | done |
| 9 | Distro codenames (forky, stonking): file the upstream request below, then add them once there is a public extension point or upstream adds them | S | blocked on upstream |
| 10 | Gravatar opt-in (off by default, privacy notice, per user) as extension package `nstoeckigt/froxlor-privacy`, section 4; file the upstream request "configurable / opt-in" below | S | done (package); upstream request open |

## Gaps in the public API

Found while building `nstoeckigt/froxlor-panel-proxy` (section 1) against `froxlor/core`
`docs/extension-package-api.md` as of 2026-12-20. The package does not use any of these
internals; it works around them as described (marked `TODO(public-api)` in the code where a
workaround is a hard-coded value).

| # | Needed | Public API today | Workaround in the package |
| --- | --- | --- | --- |
| 1 | Location / state of the node certificate | `NodeCertificate`: only `addNames()`, `useWebroot()` are `#[PublicApi]`; `paths()`, `enabled()`, `DIR` are not, although `NodeCertificateRenewed` documents "the node got a new certificate (`NodeCertificate::paths()`)" and `froxlor/mail`, `froxlor/access`, `froxlor/web` call `paths()`/`enabled()` | Defaults `/etc/ssl/froxlor-node/fullchain.pem` / `privkey.pem` as provider settings (changeable), the prepare script falls back to snakeoil; the integrity check reads the setting `node.certificate` through `Node::getSetting()` |
| 2 | Create a directory in a node service plan | `ServicePlan::config()` only writes into existing root-owned directories (`NodeSetupScript` `assert_directory`); no `directory()` operation | Files directly in `/etc` and `/etc/systemd/system`; own unit instead of Debian's `apache2@panel` (needs `/etc/apache2-panel/`); runtime/state directories created by the prepare script |
| 3 | Validate node service settings against node state with a proper message | Only the `SettingDefinition` pattern/range per value; cross-checks are possible only by throwing `InvalidArgumentException` from `plan()`/`configure()`, which the wizard shows as "services not plannable: <reason>" | Throws from `configure()` with a translated reason; integrity check for later changes |
| 4 | Which files another package manages on a node | `ManagedFiles`: only `replace()`, `forget()` public; `list()` is not | Reads `froxlor/web`'s node settings (`web.config_dir`, …) plus the fixed distribution directories |
| 5 | Which provider serves a service role on a node | No public accessor; `Node::$setup_selection` (attribute, readable) holds it, the wizard is `@internal`; `NodeServiceRegistry` has only `register()` public (`has()`/`get()` are not) | Reads `setup_selection[<role>]` and maps the key to its own provider classes |

Proposed upstream issue (file only with the maintainer's OK, once upstream accepts v3 issues):

> **Title:** v3: small additions to the public extension API for node services (node certificate paths, directories in service plans)
>
> Hi froxlor Team,
>
> while writing an extension package that runs an additional web server instance on a node
> (only through the public extension API), we ran into a few things that froxlor's own packages
> already use but that are not `#[PublicApi]`:
>
> 1. `NodeCertificate::paths()` and `NodeCertificate::enabled()`: `froxlor/mail`, `froxlor/access`
>    and `froxlor/web` use them, and `NodeCertificateRenewed` refers to `paths()`. Could they be
>    marked `#[PublicApi]`, so extension packages can use the node certificate without hard-coding
>    `/etc/ssl/froxlor-node`?
> 2. A `ServicePlan` operation to create a root-owned directory (e.g.
>    `directory(string $path, string $mode = '0755')`), or letting `config()` create the missing
>    last path component. Today a provider can only write into existing directories, which rules out
>    e.g. Debian's multi-instance units (`apache2@<name>` needs `/etc/apache2-<name>/`).
> 3. Optionally: a public way to validate provider settings against the node (e.g. a
>    `validate(Node $node, array $values): array` hook on providers whose messages the wizard shows
>    per field), and read access to which provider serves a service role on a node
>    (`NodeServiceRegistry::has()/get()` or a helper on `Node`), and `ManagedFiles::list()` so a
>    package can make sure it never writes into files another package manages.
>
> Happy to provide a pull request or test on Debian 13 / Ubuntu 26.04 if that helps. Thanks for
> v3 and the clearly documented extension API!

## Upstream requests

Ready-to-file texts for issues at upstream (`https://github.com/Froxlor/Froxlor`). File them
only once upstream accepts issues for v3 / `main`, and only with the maintainer's OK.

### Supported platforms: public extension point, Debian 14 "forky" and Ubuntu 26.10

> **Title:** v3: public extension point for supported platforms (or add Debian 14 / Ubuntu 26.10)
>
> Hi froxlor Team,
>
> thank you for the work on v3. While looking at node support I noticed that the list of
> supported platforms is fixed in `PlatformResolver::SUPPORTED` (`froxlor/core`, marked
> `@internal`) and additionally in each provider's `platforms()` (e.g.
> `PackagedServiceProvider::PLATFORMS`, `PhpFpmProvider::VERSIONS`). Extension packages
> therefore cannot declare support for another distribution release, even when they ship
> their own node service providers.
>
> Would you consider one of these?
>
> 1. A public extension point (e.g. a `#[PublicApi]` registry or config key) through which
>    packages can register additional platforms (`id`, `version_id`, codename, family), or
> 2. adding Debian 14 "forky" (`debian@14`) and Ubuntu 26.10 (`ubuntu@26.10`) upstream.
>
> Two small observations, in case they are helpful: Debian testing has no `VERSION_ID` in
> `/etc/os-release`, so forky would resolve to `debian@` until its release; and
> `BaseSystemProvider::platforms()` lists `debian@12`, which `PlatformResolver` does not
> mark as supported.
>
> Happy to help with testing on these releases. Thanks!

### Version check and update notifications: configurable target

> **Title:** v3: make the version check URL configurable (or allow disabling it)
>
> Hi froxlor Team,
>
> `VersionCheck::UPDATE_URI` (`froxlor/core`, `@internal`) is a hard-coded constant and the
> `FroxlorUpdateFound` event is not part of the public extension API. For self-built or
> downstream distributions of the panel it would help to have a config/env key for the
> version check URL (empty = no check), similar to `FROXLOR_PACKAGES_REPOSITORY` in
> `froxlor/packages`, so such builds do not report to or get update notices from
> version.froxlor.org for a version they do not ship. Making `FroxlorUpdateFound`
> `#[PublicApi]` would also allow packages to react to updates.
>
> Thanks for considering!

### Gravatar avatars: configurable source / opt-in

> **Title:** v3: make the avatar source configurable (Gravatar opt-in)
>
> Hi froxlor Team,
>
> `User::avatar()` (`froxlor/core`) always points to `www.gravatar.com` with the MD5 of the
> user's e-mail address, and the navbar loads it on every page view. That sends the user's IP
> address, browser data and a (often reversible) e-mail hash to a third party in the USA,
> which needs consent in GDPR-sensitive installations. Could the avatar source become
> configurable, for example:
>
> - a setting for the default (`none` = initials fallback the navbar already has, `gravatar`),
> - an optional per-user opt-in (a field on the profile, or a public extension point for
>   profile sections / per-user preferences), and
> - a public hook (e.g. a resolver registry `Avatars::register()`) so packages can provide
>   local avatars?
>
> With "none" as default no external request would be made until a user agrees.
>
> Thank you!
