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

namespace Nstoeckigt\Privacy\Http\Middleware;

use Closure;
use Froxlor\Core\Models\User;
use Illuminate\Http\Request;
use Nstoeckigt\Privacy\Support\Gravatar;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Part of the "web" middleware group (pages and Livewire updates): removes gravatar.com avatar
 * URLs from HTML and JSON responses unless the user opted in (see Gravatar::strip()).
 */
class StripGravatarUrls
{
    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (! $response instanceof Response || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        $type = (string) $response->headers->get('Content-Type', '');
        if ($type !== '' && ! preg_match('~text/|json|javascript~i', $type)) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || stripos($content, 'gravatar.com') === false) {
            return $response;
        }

        $user = $request->user();
        $filtered = Gravatar::strip($content, $user instanceof User ? $user : null);
        if ($filtered !== $content) {
            $response->setContent($filtered);
        }

        return $response;
    }
}
