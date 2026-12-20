<!--
SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
-->

# nstoeckigt/froxlor-privacy

**Unofficial extension package for froxlor v3**, maintained in the fork
[nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor) (branch `v3`) by Nico Stöckigt.
It is **not** made, reviewed or supported by the froxlor Team; report issues to
<https://github.com/nstoeckigt/froxlor/issues>, not to froxlor.

## Gravatar only after opt-in

froxlor v3 shows every user's avatar from gravatar.com (`froxlor/core` `User::avatar()`), so the
browser sends the user's IP address, browser data and an MD5 hash of the e-mail address to
Automattic Inc. (USA) on every page view. With this package:

- **Gravatar is off for everybody by default.** The navbar shows the user's initials (froxlor's
  own fallback); nothing is requested from gravatar.com.
- Every user (administrators and customers) can switch it on **for themselves** on the page
  **"Avatar & privacy"** in the user menu (`/profile/avatar`). The page shows a privacy notice
  (English and German) and needs an explicit consent checkbox; it can be switched off (consent
  revoked) at any time on the same page. The consent time is stored; revoking deletes the row.
- Enabling and disabling is written to the audit log.

### How it works

`User::avatar()` always returns a gravatar.com URL and froxlor has no setting or public hook
for the avatar source. The package therefore adds the middleware `StripGravatarUrls` to the
`web` middleware group (pages and Livewire updates): it removes every gravatar.com avatar URL
from HTML and JSON responses, except the viewer's own avatar when the viewer opted in. Avatars
of other users are always removed (loading them would send the viewer's data to gravatar.com,
and their owners did not agree either). No froxlor class or view is copied, patched or
overridden.

Limits:

- `User::avatar()` itself still returns the gravatar.com URL (for code that reads it, e.g. a
  future API field); only what reaches the browser through the `web` routes is filtered.
- Disabling the package in the package management restores froxlor's default (Gravatar for
  everybody).
- froxlor/core ships only English so far; the German texts show once the panel offers German.

Proposed upstream change: make the avatar source configurable / opt-in (text in the fork's
`docs/fork-v3-porting.md`, "Upstream requests").

Public API used: `PackageServiceProvider`, `EnsureIsInstalled`, `Http\Controllers\Controller`,
`Support\Audit`, `Models\User` (reading, `deleted` event), `froxlor/ui` `Support\UI::push('user')`
with `Pushable\UserDropdownLink`, and the `<x-ui::…>` Blade components. Own table
`nstoeckigt_privacy_preferences` (own migration).

## Installation (fork branch `v3`)

The fork's application `composer.json` has a `path` repository for `packages/nstoeckigt/*` and
requires this package; `php artisan migrate` creates its table. Elsewhere add the directory as a
local (path) repository in the package management of froxlor and install
`nstoeckigt/froxlor-privacy` there.

## Tests

From the application root (needs the test database of the application):

```bash
vendor/bin/phpunit --testsuite "Fork Packages"
```

## License

`LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception`, like froxlor. The package
uses only the public extension API of froxlor (`froxlor/core` `docs/extension-package-api.md`).
