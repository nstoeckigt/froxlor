<!--
SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
-->

<!-- fork: nstoeckigt -->
# Security policy of the fork's `v3` branch

This branch belongs to the unofficial fork
[nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor), not to upstream
froxlor. The froxlor Team is not responsible for this fork.

## Upstream's statement on v3

Upstream froxlor's `main` branch (froxlor v3), which this branch follows, is in
a **very early stage of development** and is **not meant to be used in
production**. Upstream explicitly does **not accept security reports,
advisories or issues about security topics** for `main`/v3 (see the caution
box in upstream's part of [README.md](README.md)). Please respect that and do
not send reports about v3 code to the froxlor Team.

The same applies to this branch: it is not for production, and there are no
supported releases of it.

## Reporting a vulnerability in fork-specific files

Security problems in files that only exist in, or were changed by, this fork
(the parts marked `<!-- fork: nstoeckigt -->` and the fork's own files such as
`docs/fork-v3-porting.md` or future fork extension packages) can be reported
privately via the fork's
[GitHub Security Advisories](https://github.com/nstoeckigt/froxlor/security/advisories/new).
Please do not open public issues for security problems.

## Stable line

For anything that runs on a real server, use the fork's branch
[`main`](https://github.com/nstoeckigt/froxlor/tree/main) (Froxlor 2.x fork,
releases `<upstream>+ss-<n>`) and its [SECURITY.md](https://github.com/nstoeckigt/froxlor/blob/main/SECURITY.md),
or upstream's stable [`v2`](https://github.com/froxlor/froxlor/tree/v2) branch.
<!-- /fork -->
