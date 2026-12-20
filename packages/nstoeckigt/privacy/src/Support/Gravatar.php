<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of nstoeckigt/froxlor-privacy, an unofficial extension package for
 * froxlor maintained in the fork https://github.com/nstoeckigt/froxlor (not by the froxlor Team).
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

namespace Nstoeckigt\Privacy\Support;

use Froxlor\Core\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gravatar only after a user's own opt-in. froxlor/core's User::avatar() always returns a
 * gravatar.com URL (no setting, no public hook), so the package removes such URLs from the
 * responses of the panel (see StripGravatarUrls) unless the viewing user opted in and the URL is
 * the avatar of that user. Without a URL the navbar shows the initials (its own fallback), so
 * the browser never contacts gravatar.com.
 */
final class Gravatar
{
    public const TABLE = 'nstoeckigt_privacy_preferences';

    /**
     * Avatar URLs of gravatar.com, also with JSON-escaped slashes (Livewire updates) and
     * protocol-relative; group 1 is the hash (MD5 or SHA-256 of the e-mail address).
     */
    private const PATTERN = '~(?:https?:)?(?:\\\\?/){2}(?:[a-z0-9-]+\.)*gravatar\.com(?:\\\\?/)+avatar(?:\\\\?/)+([0-9a-f]{32,64})[^"\'\s<>()\\\\]*~i';

    public static function enabledFor(?User $user): bool
    {
        return $user !== null && self::consentedAt($user) !== null;
    }

    /**
     * When the user agreed to Gravatar, null while it is off.
     */
    public static function consentedAt(User $user): ?Carbon
    {
        $row = DB::table(self::TABLE)->where('user_id', $user->getKey())->where('gravatar', true)->first();

        return $row ? Carbon::parse($row->gravatar_consented_at) : null;
    }

    public static function enable(User $user): void
    {
        DB::table(self::TABLE)->updateOrInsert(
            ['user_id' => $user->getKey()],
            ['gravatar' => true, 'gravatar_consented_at' => now(), 'updated_at' => now(), 'created_at' => now()],
        );
    }

    /**
     * Revokes the consent; nothing about it is kept.
     */
    public static function disable(User $user): void
    {
        DB::table(self::TABLE)->where('user_id', $user->getKey())->delete();
    }

    /**
     * Gravatar hashes of the user's e-mail address (MD5 as froxlor/core uses it, SHA-256).
     *
     * @return array<int, string>
     */
    public static function hashes(User $user): array
    {
        $email = strtolower(trim((string) $user->email));

        return [md5($email), hash('sha256', $email)];
    }

    /**
     * Removes every gravatar.com avatar URL from the content, except the own avatar of a viewer
     * who opted in. Other users' avatars are always removed: loading them would send the
     * viewer's data to gravatar.com, and their owners did not agree either.
     */
    public static function strip(string $content, ?User $viewer): string
    {
        if (stripos($content, 'gravatar.com') === false) {
            return $content;
        }

        $allowed = self::enabledFor($viewer) ? self::hashes($viewer) : [];

        return (string) preg_replace_callback(self::PATTERN,
            fn (array $match) => in_array(strtolower($match[1]), $allowed, true) ? $match[0] : '',
            $content);
    }
}
