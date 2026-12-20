<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of the unofficial froxlor fork https://github.com/nstoeckigt/froxlor
 * (not maintained by the froxlor Team).
 *
 * This library is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version, with the froxlor
 * Extension Package Exception (see LICENSE-EXCEPTION).
 *
 * This library is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library. If not, see
 * <https://www.gnu.org/licenses/>.
 */

return [

    /*
    | Version check. Requests to upstream's version server (version.froxlor.org) are always
    | answered locally by App\Fork\VersionCheckInterceptor; nothing is sent there.
    |
    | mode: "off"    - always answer "up to date" with a note where fork releases are published.
    |       "github" - compare the current version with the fork's GitHub releases.
    */
    'version_check' => [
        'mode' => env('FORK_VERSION_CHECK', 'off'),

        // GitHub releases API of the fork (only used in mode "github").
        'releases_api' => env('FORK_RELEASES_API', 'https://api.github.com/repos/nstoeckigt/froxlor/releases'),

        // Only releases whose tag starts with this prefix count; the prefix is stripped before comparing.
        'tag_prefix' => env('FORK_RELEASE_TAG_PREFIX', 'v3.'),

        // Also consider GitHub releases marked as pre-release.
        'include_prereleases' => (bool) env('FORK_RELEASE_INCLUDE_PRERELEASES', false),

        // Version of this installation. Empty: the Composer version of the application (root package).
        'current_version' => env('FORK_CURRENT_VERSION'),

        // Timeout in seconds for the GitHub request.
        'timeout' => 3,

        'releases_url' => 'https://github.com/nstoeckigt/froxlor/releases',
    ],

];
