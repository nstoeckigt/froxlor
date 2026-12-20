<!-- fork: nstoeckigt -->
<!-- SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de> -->
> [!IMPORTANT]
> **This is an unofficial fork of the Froxlor v3 application shell:
> [nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor), branch `v3`,
> maintained by Nico Stöckigt.** It follows upstream
> [froxlor/froxlor](https://github.com/froxlor/froxlor) branch `main` (the v3
> development line by the froxlor Team) and only adds fork notes and plans on
> top, see [`docs/fork-v3-porting.md`](docs/fork-v3-porting.md).
>
> **The froxlor Team is not responsible for this fork's changes and does not
> support it.** Please do not report problems with this fork to upstream
> froxlor (GitHub, forum, Discord). Instead:
>
> - Issues: https://github.com/nstoeckigt/froxlor/issues
> - Security reports: see [SECURITY.md](SECURITY.md)
>
> **Not for production.** Upstream v3 is in very early (pre-alpha)
> development, and so is this branch. The fork's stable line is branch
> [`main`](https://github.com/nstoeckigt/froxlor/tree/main): a fork of
> Froxlor 2.x with service separation, released as Debian packages with
> version `<upstream>+ss-<n>` (e.g. `2.3.19+ss-1`) on the fork's
> [GitHub releases](https://github.com/nstoeckigt/froxlor/releases).
>
> Everything below is **upstream froxlor's** README; "this repository" there
> means upstream froxlor/froxlor, and its links refer to upstream.
<!-- /fork -->

<p align="center">
    <a href="https://froxlor.org" target="_blank">
        <img src="https://froxlor.org/img/brand/logo_gradient_text_white.png" height="60" alt="froxlor logo">
    </a>
</p>

# froxlor

> [!CAUTION]
> ## Very early development — no security reports, please
>
> The `main` branch of `froxlor/froxlor` is in a **very early stage of development**. It is incomplete, changes
> constantly and is **not meant to be used in production**.
>
> **Please do NOT open security reports, advisories or issues about security topics for this branch.** They will not
> be accepted or processed. Known gaps are expected at this stage and are being worked on.

> [!IMPORTANT]
> ## Looking for the stable version?
>
> The current stable release, **froxlor 2.3**, lives in the [`v2` branch](https://github.com/froxlor/froxlor/tree/v2)
> of this repository. If you want to run froxlor on a real server, use that branch or one of its releases — **not** `main`.
>
> - Releases: [github.com/froxlor/froxlor/releases](https://github.com/froxlor/froxlor/releases) or on the
>   [froxlor website](https://froxlor.org)
> - Documentation: [docs.froxlor.org](https://docs.froxlor.org/)

froxlor is a hosting control panel for managing servers, customers and their hosting resources (domains, mail, FTP,
databases, ...). This repository is the next generation of froxlor, built on [Laravel](https://laravel.com).

## How it fits together

This repository is the **application shell**: a Laravel application that wires the froxlor packages together. The
actual functionality lives in Composer packages, which are pulled in via `composer.json`.

```text
froxlor/froxlor            Laravel application (this repository)
└── froxlor/framework      Metapackage, requires the packages below
    ├── froxlor/core       Tenants, users, environments, nodes, roles/permissions,
    │                      plans/resources, settings, audit logging, shared services
    ├── froxlor/packages   Package management
    └── froxlor/ui         UI components (tables, forms, widgets, ...)
```

Feature modules (e.g. domains, mail, FTP, databases, web) are separate packages that build on `froxlor/core`.

### Concepts in a nutshell

- **Tenant**: a customer or managed hosting entity. There is one root tenant, all others are its descendants.
  The tenant is the primary authorization boundary.
- **User**: a person logging into froxlor, assigned to tenants and/or environments with individual roles and plans.
- **Environment**: an execution/deployment context (e.g. a jail on a node) in which resources such as domains,
  mailboxes or FTP accounts live.
- **Node**: a machine (local or remote) that hosts environments. Communication with a node happens through adapters.
- **Plan / Resource**: a plan is a reusable set of resource limits, resources describe what can be limited.

Infrastructure changes follow this flow: Controller → Service → Domain Action → Job/Event → Adapter → Infrastructure.

## Related repositories

| Repository                                                    | Purpose                                            |
|---------------------------------------------------------------|----------------------------------------------------|
| [froxlor/framework](https://github.com/froxlor/framework)     | Metapackage, requires `core`, `packages` and `ui`  |
| [froxlor/core](https://github.com/froxlor/core)               | Core                                               |
| [froxlor/ui](https://github.com/froxlor/ui)                   | UI toolkit                                         |
| [froxlor/packages](https://github.com/froxlor/packages)       | Package management                                 |
| [froxlor/container](https://github.com/froxlor/container)     | Docker image and development setup                 |

## Getting started

The easiest way to try froxlor or to set up a development environment is the
[froxlor container](https://github.com/froxlor/container) (see its `README.md` and `DEVELOPERS.md`).

## License

froxlor is licensed under the **GNU Lesser General Public License, version 3 or (at your option) any later version**,
with the **froxlor Extension Package Exception** (SPDX: `LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception`).

- [COPYING.LESSER](COPYING.LESSER): GNU Lesser General Public License, version 3
- [COPYING](COPYING): GNU General Public License, version 3 (incorporated by the LGPL)
- [LICENSE-EXCEPTION](LICENSE-EXCEPTION): froxlor Extension Package Exception
- [AUTHORS](AUTHORS): the copyright holders

The skeleton is based on the [Laravel application skeleton](https://github.com/laravel/laravel) (MIT license); the files
taken from it keep the MIT license, see [REUSE.toml](REUSE.toml) and [LICENSES/](LICENSES).
